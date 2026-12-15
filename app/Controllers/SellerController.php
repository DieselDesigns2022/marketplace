<?php

namespace App\Controllers;
use App\Core\Database as DB;
use App\Core\Helpers as H;
use App\Services\LicenseService;
use App\Services\WatermarkService;
use App\Services\StripeService;
use App\Services\ProductIpRiskWorkflow;
use App\Services\IpRiskScanner;
use App\Repositories\IpRiskRepository;
use App\Services\NotificationService;
use App\Services\SellerReceiptService;
use App\Services\ProductBatchService;
use App\Services\ProductSubmissionService;
use App\Services\ProductPublicationTransitionService;
use App\Services\CsvProductImportService;
use App\Services\RemoteProductImageService;
use App\Services\ProductImportReviewService;
use Throwable;
class SellerController
{
    private function d()
    {
        return DB::row('select * from designers where user_id=?', [H::user()['id']]);

    }
    private function latestApplication()
    {
        return DB::row( 'select * from designer_applications where user_id=? order by created_at desc, id desc limit 1', [H::user()['id']] );

    }
    private function slugTaken(string $slug, ?int $ignoreApplicationId = null): bool
    {
        $designer = DB::row('select id from designers where store_slug=? limit 1', [$slug]);
        if ($designer)
        {
            return true;

        }
        $params = [$slug];
        $sql = 'select id from designer_applications where desired_slug=? and status in ("pending","approved")';
        if ($ignoreApplicationId)
        {
            $sql .= ' and id<>?';
            $params[] = $ignoreApplicationId;

        }
        return (bool) DB::row($sql . ' limit 1', $params);

    }
    private function storeSlugTaken(string $slug, int $designerId): bool
    {
        return (bool) DB::row( 'select id from designers where store_slug=? and id<>? limit 1', [$slug, $designerId] );

    }
    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url !== '' && !preg_match('#^https?://#i', $url))
        {
            $url = 'https://' . $url;

        }
        return $url;

    }

    private function normalizeSocialUrl(string $url, string $label, array &$errors): string
    {
        $url = $this->normalizeUrl($url);
        if ($url === '') return '';
        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?: ''), ['http','https'], true)) {
            $errors[] = $label . ' URL must be a valid http or https link.';
            return '';
        }
        return $url;
    }
    private function socialValues(array &$errors): array
    {
        $labels = ['facebook_url'=>'Facebook','instagram_url'=>'Instagram','tiktok_url'=>'TikTok','pinterest_url'=>'Pinterest','etsy_url'=>'Etsy','shopify_url'=>'Shopify'];
        $values = [];
        foreach ($labels as $field => $label) $values[$field] = $this->normalizeSocialUrl($_POST[$field] ?? '', $label, $errors);
        return $values;
    }
    private function uploadPublicImage(string $field, string $folder, array &$errors): ?string
    {
        if (empty($_FILES[$field]['tmp_name']))
        {
            return null;

        }
        if (($_FILES[$field]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK)
        {
            $errors[] = ucfirst($field) . ' upload failed.';
            return null;

        }
        if (($_FILES[$field]['size'] ?? 0) > 25 * 1024 * 1024)
        {
            $errors[] = ucfirst($field) . ' must be 25MB or smaller.';
            return null;

        }
        $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true))
        {
            $errors[] = ucfirst($field) . ' must be a JPG, PNG, or WEBP image.';
            return null;

        }
        if (!@getimagesize($_FILES[$field]['tmp_name']))
        {
            $errors[] = ucfirst($field) . ' must be a valid image file.';
            return null;

        }
        $dir = public_path('uploads/' . $folder);
        if (!is_dir($dir))
        {
            mkdir($dir, 0755, true);

        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . '/' . $name))
        {
            $errors[] = ucfirst($field) . ' could not be saved.';
            return null;

        }
        return '/uploads/' . $folder . '/' . $name;

    }

    private function uploadStoreBanner(array &$errors): ?string
    {
        if (empty($_FILES['banner']['tmp_name'])) return null;
        $file=$_FILES['banner'];
        if (($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK) { $errors[]='Banner upload failed.'; return null; }
        if (($file['size']??0)>25*1024*1024) { $errors[]='Banner must be 25MB or smaller.'; return null; }
        if (!is_uploaded_file($file['tmp_name'])) { $errors[]='Banner must be a genuine uploaded file.'; return null; }
        if (!extension_loaded('gd')||!function_exists('imagecreatefromstring')) { $errors[]='Banner processing is unavailable because GD is not installed.'; return null; }
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $encoders=['image/jpeg'=>['jpg','imagejpeg'],'image/png'=>['png','imagepng'],'image/webp'=>['webp','imagewebp']];
        if (!isset($encoders[$mime])||!function_exists($encoders[$mime][1])) { $errors[]='Banner must be a valid JPG, PNG, or WEBP image.'; return null; }
        $info=@getimagesize($file['tmp_name']);
        if (!$info||($info['mime']??'')!==$mime||$info[0]<1||$info[1]<1||$info[0]*$info[1]>40000000) { $errors[]='Banner must be a valid image file.'; return null; }
        $bytes=@file_get_contents($file['tmp_name']); $source=$bytes===false?false:@imagecreatefromstring($bytes);
        if (!$source) { $errors[]='Banner could not be decoded.'; return null; }
        $canvas=imagecreatetruecolor(2400,800);
        if (!$canvas) { imagedestroy($source); $errors[]='Banner could not be processed.'; return null; }
        if (in_array($mime,['image/png','image/webp'],true)) { imagealphablending($canvas,false); imagesavealpha($canvas,true); $transparent=imagecolorallocatealpha($canvas,0,0,0,127); imagefilledrectangle($canvas,0,0,2399,799,$transparent); }
        $scale=max(2400/$info[0],800/$info[1]);
        $srcW=2400/$scale; $srcH=800/$scale; $srcX=($info[0]-$srcW)/2; $srcY=($info[1]-$srcH)/2;
        $ok=imagecopyresampled($canvas,$source,0,0,(int)floor($srcX),(int)floor($srcY),2400,800,(int)ceil($srcW),(int)ceil($srcH));
        imagedestroy($source);
        $dir=public_path('uploads/store_banners');
        if (!$ok||(!is_dir($dir)&&!mkdir($dir,0755,true))) { imagedestroy($canvas); $errors[]='Banner could not be processed.'; return null; }
        [$ext,$encoder]=$encoders[$mime]; $name=bin2hex(random_bytes(16)).'.'.$ext; $absolute=$dir.'/'.$name;
        $saved=$mime==='image/jpeg'?$encoder($canvas,$absolute,90):$encoder($canvas,$absolute);
        imagedestroy($canvas);
        if (!$saved) { @unlink($absolute); $errors[]='Banner could not be saved.'; return null; }
        return '/uploads/store_banners/'.$name;
    }

    public static function isSafeStoreBannerPath(string $path): bool
    {
        return (bool)preg_match('#^/uploads/store_banners/[a-f0-9]{24,64}\.(?:jpe?g|png|webp)$#',$path);
    }

    private function removeStoreBanner(?string $path): void
    {
        if (!$path||!self::isSafeStoreBannerPath($path)) return;
        $base=realpath(public_path('uploads/store_banners')); $file=realpath(public_path(ltrim($path,'/')));
        if ($base&&$file&&str_starts_with($file,$base.DIRECTORY_SEPARATOR)&&is_file($file)) @unlink($file);
    }
    private function applicationValues(): array
    {
        return [ 'display_name' => trim($_POST['display_name'] ?? ''), 'desired_slug' => trim($_POST['desired_slug'] ?? ''), 'country' => trim($_POST['country'] ?? ''), 'region' => trim($_POST['region'] ?? ''), 'bio' => trim($_POST['bio'] ?? ''), 'portfolio_url' => $this->normalizeUrl((string)($_POST['portfolio_url'] ?? '')), 'social_links' => trim($_POST['social_links'] ?? ''), 'design_types' => trim($_POST['design_types'] ?? ''), 'uses_ai' => trim($_POST['uses_ai'] ?? ''), 'agreement' => isset($_POST['agreement']), ];

    }
    private function validateApplication(array $v, ?int $ignoreApplicationId = null): array
    {
        $errors = [];
        if ($v['display_name'] === '')
        {
            $errors[] = 'Display name is required.';

        }
        if ($v['desired_slug'] === '')
        {
            $errors[] = 'Store URL name is required.';

        }
        elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $v['desired_slug']))
        {
            $errors[] = 'Store URL name can only contain lowercase letters, numbers, and hyphens.';

        }
        elseif ($this->slugTaken($v['desired_slug'], $ignoreApplicationId))
        {
            $errors[] = 'That store URL is already taken. Please choose another.';

        }
        if ($v['country'] === '')
        {
            $errors[] = 'Country is required.';
        }
        elseif (mb_strlen($v['country']) > 120)
        {
            $errors[] = 'Country must be 120 characters or fewer.';
        }
        if (mb_strlen($v['region']) > 120)
        {
            $errors[] = 'State, province, or region must be 120 characters or fewer.';
        }
        if (mb_strlen($v['bio']) < 25)
        {
            $errors[] = 'Bio must be at least 25 characters.';

        }
        if ($v['portfolio_url'] !== '' && (!filter_var($v['portfolio_url'], FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($v['portfolio_url'], PHP_URL_SCHEME) ?: ''), ['http','https'], true)))
        {
            $errors[] = 'Portfolio URL must be a valid website or social media link.';

        }
        if ($v['design_types'] === '')
        {
            $errors[] = 'Please tell us what type of designs you sell.';

        }
        if (!in_array($v['uses_ai'], ['No', 'Yes, AI assisted', 'Yes, AI generated', 'Sometimes'], true))
        {
            $errors[] = 'Please select how you use AI in your design process.';

        }
        if (!$v['agreement'])
        {
            $errors[] = 'You must agree to the original work and product approval requirements.';

        }
        return $errors;

    }

    private function approvedDesigner(): array
    {
        H::requireSeller();
        $d = $this->d();
        if (!$d || $d['status'] !== 'approved') {
            H::flash('warning', 'You need an approved designer account before accessing seller onboarding.');
            H::redirect('/apply');
        }
        return $d;
    }

    private function readiness(array $d): array
    {
        $products = (int)(DB::row('select count(*) c from products where designer_id=? and status in ("draft","pending_review","scheduled","approved")', [$d['id']])['c'] ?? 0);
        return [
            'profile' => trim((string)($d['display_name'] ?? '')) !== '' && trim((string)($d['bio'] ?? '')) !== '',
            'stripe' => !empty($d['stripe_connect_account_id']) && !empty($d['stripe_details_submitted']) && !empty($d['stripe_payouts_enabled']),
            'stripe_started' => !empty($d['stripe_connect_account_id']),
            'store' => trim((string)($d['store_slug'] ?? '')) !== '',
            'payout' => !empty($d['stripe_connect_account_id']) && !empty($d['stripe_details_submitted']) && !empty($d['stripe_payouts_enabled']),
            'products' => $products > 0,
            'product_count' => $products,
            'complete' => trim((string)($d['display_name'] ?? '')) !== ''
                && trim((string)($d['bio'] ?? '')) !== ''
                && trim((string)($d['store_slug'] ?? '')) !== ''
                && !empty($d['stripe_connect_account_id'])
                && !empty($d['stripe_details_submitted'])
                && !empty($d['stripe_payouts_enabled']),
        ];
    }


    private function requireOnboardingComplete(?array $d = null): array
    {
        $d ??= $this->approvedDesigner();
        $readiness = $this->readiness($d);
        if (empty($readiness['complete'])) {
            H::flash('warning', 'Complete seller onboarding before using seller dashboard tools or adding products.');
            H::redirect('/seller/onboarding');
        }
        return $d;
    }


    private function productCategoryRows(): array
    {
        return DB::rows('select * from categories where is_active=1 and slug not in (?, ?) and not (lower(name) in (?, ?) and slug<>?) order by sort_order,name', ['sublimation','png','png','png files','png-files']);
    }

    private function shopSectionRows(int $designerId): array
    {
        return DB::rows(
            'select s.*,
                    (select count(*) from products p where p.store_section_id=s.id and p.status<>"deleted") product_count
             from store_sections s
             where s.designer_id=?
             order by s.sort_order,s.name,s.id',
            [$designerId]
        );
    }

    private function uniqueShopSectionSlug(int $designerId,string $name): string
    {
        $base=H::slug($name) ?: 'section';
        $base=mb_substr($base,0,90);
        $slug=$base;
        $i=2;

        while(DB::row(
            'select id from store_sections where designer_id=? and slug=? limit 1',
            [$designerId,$slug]
        )){
            $suffix='-'.$i++;
            $slug=mb_substr($base,0,100-mb_strlen($suffix)).$suffix;
        }

        return $slug;
    }

    private function renderProductForm(?array $p, array $errors, array $d, ?array $ipRiskOverride = null): void
    {
        $productId = $p['id'] ?? 0;
        H::view('seller/edit_product', [
            'p' => $p,
            'd' => $d,
            'errors' => $errors,
            'cats' => $this->productCategoryRows(),
            'shopSections' => $this->shopSectionRows((int)$d['id']),
            'images' => $productId ? DB::rows('select * from product_images where product_id=? order by sort_order,id', [$productId]) : [],
            'files' => $productId ? DB::rows('select * from product_files where product_id=? order by created_at desc', [$productId]) : [],
            'tagText' => $productId ? $this->tagText((int)$productId) : '',
            'licenseTypes' => LicenseService::platformTypes(),
            'productLicenses' => $p ? LicenseService::productLicenses($p) : LicenseService::presetLicensesForProductForm((int)$d['id']),
            'importReviewErrors' => $productId ? (new ProductImportReviewService())->errors((int)$productId) : [],
            'importReviewKeys' => $productId ? (new ProductImportReviewService())->openKeys((int)$productId) : [],
            'importReviewContext' => $productId ? (new ProductImportReviewService())->context((int)$productId) : [],
            'ipRisk' => $ipRiskOverride ?: ($productId ? (new ProductIpRiskWorkflow())->currentReview((int)$productId, (int)H::user()['id']) : ['matches'=>[], 'requires_confirmation'=>false, 'state'=>null]),
        ]);
    }

    public function onboarding(): void
    {
        $d = $this->approvedDesigner();
        H::view('seller/onboarding', ['d' => $d, 'readiness' => $this->readiness($d), 'commissionPercent' => (int)round(StripeService::commissionRate() * 100)]);
    }

    public function stripe(): void
    {
        $d = $this->approvedDesigner();
        H::view('seller/stripe', ['d' => $d, 'readiness' => $this->readiness($d), 'commissionPercent' => (int)round(StripeService::commissionRate() * 100)]);
    }

    public function stripeDashboard(): void
    {
        H::verifyCsrf();
        $d = $this->approvedDesigner();
        $accountId = (string)($d['stripe_connect_account_id'] ?? '');

        if ($accountId === '') {
            H::flash('warning', 'Connect your Stripe account first.');
            H::redirect('/seller/stripe');
            return;
        }

        try {
            $link = StripeService::createExpressLoginLink($accountId);
            $url = (string)($link['url'] ?? '');
            $parts = parse_url($url);
            $host = strtolower((string)($parts['host'] ?? ''));

            if (
                ($parts['scheme'] ?? '') !== 'https' ||
                !($host === 'stripe.com' || str_ends_with($host, '.stripe.com')) ||
                isset($parts['user']) ||
                isset($parts['pass']) ||
                isset($parts['port'])
            ) {
                throw new \RuntimeException('Stripe returned an invalid login URL.');
            }

            header('Location: ' . $url, true, 303);
            exit;
        } catch (Throwable $e) {
            error_log(
                'Stripe dashboard link failed for designer ' .
                (int)$d['id'] . ': ' . $e->getMessage()
            );
            H::flash('error', 'Unable to open Stripe account management right now.');
            H::redirect('/seller/stripe');
        }
    }

    public function stripeConnect(): void
    {
        $d = $this->approvedDesigner();
        try {
            $accountId = $d['stripe_connect_account_id'] ?? '';

            if ($accountId === '') {
                $submittedCountry = StripeService::normalizeCountryCode(
                    (string)($_POST['country_code'] ?? '')
                );

                $country = $submittedCountry !== ''
                    ? $submittedCountry
                    : StripeService::normalizeCountryCode(
                        (string)($d['country_code'] ?? '')
                    );

                if ($country === '') {
                    throw new \InvalidArgumentException(
                        'Select your seller country before starting Stripe setup.'
                    );
                }

                if (($d['country_code'] ?? '') !== $country) {
                    DB::exec(
                        'update designers set country_code=?,updated_at=now() where id=?',
                        [$country,(int)$d['id']]
                    );

                    $d['country_code'] = $country;
                }

                $account = StripeService::createConnectedAccount(
                    $d,
                    H::user()
                );
                $accountId = (string)($account['id'] ?? '');
                StripeService::syncConnectedAccountStatus((int)$d['id'], $account);
            }
            $base = StripeService::appUrl();
            $link = StripeService::createAccountLink($accountId, $base . '/seller/stripe/refresh', $base . '/seller/stripe/return');
            header('Location: ' . $link['url'], true, 303); exit;
        } catch (Throwable $e) {
            error_log(
                'Stripe Connect onboarding failed for designer '.
                (int)$d['id'].': '.$e->getMessage()
            );

            $stripeMessage = 'Stripe could not start your payout setup. Please contact Creative Moth support if this continues.';

            if (
                str_contains(
                    strtolower($e->getMessage()),
                    'cross-border'
                ) ||
                str_contains(
                    strtolower($e->getMessage()),
                    'not supported'
                ) ||
                str_contains(
                    strtolower($e->getMessage()),
                    'service agreement'
                )
            ) {
                $stripeMessage = 'Stripe cannot complete payout setup for this country or account configuration yet. Creative Moth is reviewing international payout availability. Please contact support.';
            }

            H::flash('error', $stripeMessage);
            H::redirect('/seller/stripe');
        }
    }

    public function stripeReturn(): void
    {
        $d = $this->approvedDesigner();
        if (!empty($d['stripe_connect_account_id'])) {
            try {
                StripeService::syncConnectedAccountStatus((int)$d['id'], StripeService::retrieveConnectedAccount($d['stripe_connect_account_id']));
                $this->refreshPendingPayouts((int)$d['id']);
                H::flash('success', 'Stripe payout setup status was refreshed.');
            } catch (Throwable $e) { H::flash('warning', 'Stripe returned you to Creative Moth, but status refresh failed: ' . $e->getMessage()); }
        }
        H::redirect('/seller/stripe');
    }

    public function stripeRefresh(): void
    {
        $this->stripeConnect();
    }

    private function refreshPendingPayouts(int $designerId): void
    {
        $d = DB::row('select * from designers where id=?', [$designerId]);
        $ready = $d && !empty($d['stripe_connect_account_id']) && !empty($d['stripe_details_submitted']) && !empty($d['stripe_payouts_enabled']);
        if ($ready) {
            StripeService::attemptPendingTransfersForDesigner($designerId);
        }
    }

    public function apply()
    {
        if (array_key_exists('seller_ref', $_GET)) {
            $sellerReferral = \App\Services\ReferralService::normalize((string)$_GET['seller_ref']);
            if ($sellerReferral !== '' && (new \App\Services\ReferralService)->referrer($sellerReferral)) {
                $_SESSION['seller_referral_intent'] = $sellerReferral;
            } else {
                unset($_SESSION['seller_referral_intent']);
                if ($sellerReferral !== '') H::flash('warning', 'That seller referral code is invalid. You may still apply.');
            }
        }
        if (!H::user()) {
            $_SESSION['after_login_redirect'] = '/apply';
            $_SESSION['seller_intent'] = true;
            H::flash('warning', 'Create or log in to an account first. That is Step 1; you will return here to complete the seller application.');
            H::redirect('/register');
        }
        H::requireLogin();
        if (!empty($_SESSION['seller_referral_intent'])) {
            try {
                DB::begin();
                (new \App\Services\ReferralService)->attach((int)H::user()['id'], $_SESSION['seller_referral_intent'], 'seller');
                DB::commit();
                unset($_SESSION['seller_referral_intent']);
            } catch (Throwable $error) {
                if (DB::pdo()->inTransaction()) DB::rollBack();
                error_log('Seller referral attachment failed: ' . $error->getMessage());
                unset($_SESSION['seller_referral_intent']);
                H::flash('warning', 'The seller referral could not be attached. Your application can still continue.');
            }
        }
        $designer = $this->d();
        if ($designer && $designer['status'] === 'approved')
        {
            if (empty($this->readiness($designer)['complete'])) {
                H::flash('success', 'Your seller application is approved. Complete onboarding to unlock seller tools.');
                H::redirect('/seller/onboarding');
            }
            H::flash('success', 'Your seller application is approved. You can now access your seller dashboard.');
            H::redirect('/seller');

        }
        $application = $this->latestApplication();
        $errors = [];
        $values = $application ?: [ 'display_name' => '', 'desired_slug' => '', 'country' => '', 'region' => '', 'bio' => '', 'portfolio_url' => '', 'social_links' => '', 'design_types' => '', 'uses_ai' => '', 'agreement' => false, ];
        if ($_POST)
        {
            if ($application && $application['status'] === 'pending')
           {
                H::flash('warning', 'Your application is currently waiting for review.');
                H::redirect('/apply');

           }
            $values = $this->applicationValues();
            $errors = $this->validateApplication( $values, $application && $application['status'] === 'denied' ? (int) $application['id'] : null );
            if (!$errors)
           {
                DB::begin();
                try {
                    DB::exec( 'insert into designer_applications (user_id,display_name,desired_slug,country,region,bio,portfolio_url,social_links,design_types,uses_ai,agreement,status) values (?,?,?,?,?,?,?,?,?,?,?,"pending")', [ H::user()['id'], $values['display_name'], $values['desired_slug'], $values['country'], $values['region'], $values['bio'], $values['portfolio_url'], $values['social_links'], $values['design_types'], $values['uses_ai'], 1, ] );
                    $applicationId = DB::id();

                    (new \App\Services\ReferralService())->markSellerIntent(
                        (int)H::user()['id']
                    );

                    DB::commit();
                } catch (Throwable $error) {
                    if (DB::pdo()->inTransaction()) {
                        DB::rollBack();
                    }

                    throw $error;
                }
                DB::exec( 'insert into admin_logs (admin_user_id,action,entity_type,entity_id,metadata) values (?,?,?,?,?)', [ null, 'submitted_designer_application', 'designer_application', $applicationId, json_encode(['user_id' => H::user()['id']]), ] );
                try { NotificationService::admins('seller_application','New seller application','A new seller application is ready for review.',"seller-application:$applicationId",'/admin/applications/'.$applicationId); } catch(Throwable $e) { NotificationService::reportFailure('seller_application',$e); }
                H::flash('success', 'Your designer application has been submitted and is waiting for review.');
                H::redirect('/apply');

           }

        }
        H::view('seller/apply', [ 'application' => $application, 'errors' => $errors, 'values' => $values, 'meta' => ['title' => 'Apply to Sell | Creative Moth', 'description' => 'Apply for a reviewed designer storefront on Creative Moth.', 'canonical' => H::canonical('/apply'), 'robots' => 'noindex,follow'] ]);

    }
    private function refundSummary(int $designerId): array
    {
        $summary=['gross_refund_cents'=>0,'seller_refund_cents'=>0,'by_order'=>[],'original_by_order'=>[]];
        foreach(DB::rows('select sp.order_id,sp.original_seller_payout_amount,sp.seller_payout_amount,coalesce(sum(a.merchandise_refund_cents),0) refunded_cents from seller_payouts sp left join order_items oi on oi.order_id=sp.order_id and oi.designer_id=sp.designer_id left join marketplace_refund_allocations a on a.order_item_id=oi.id where sp.designer_id=? group by sp.order_id,sp.original_seller_payout_amount,sp.seller_payout_amount',[$designerId]) as $row){$orderId=(int)$row['order_id'];$original=StripeService::cents($row['original_seller_payout_amount']??0);$current=StripeService::cents($row['seller_payout_amount']??0);$sellerRefund=max(0,$original-$current);$summary['gross_refund_cents']+=(int)$row['refunded_cents'];$summary['seller_refund_cents']+=$sellerRefund;$summary['by_order'][$orderId]=$sellerRefund;$summary['original_by_order'][$orderId]=$original;}
        return $summary;
    }

    public function home()
    {
        H::requireSeller();
        $d = $this->d();
        if (!$d || $d['status'] !== 'approved')
        {
            H::flash('warning', 'You need an approved designer account before accessing the seller dashboard.');
            H::redirect('/apply');

        }
        $readiness = $this->readiness($d);
        if (empty($readiness['complete'])) {
            H::view('seller/onboarding', ['d' => $d, 'readiness' => $readiness, 'commissionPercent' => (int)round(StripeService::commissionRate() * 100), 'dashboardGate' => true]);
            return;
        }
        $id=(int)$d['id']; $userId=(int)H::user()['id'];
        $stats=DB::row('select count(*) total_products,sum(status="draft") draft_products,sum(status="pending_review") pending_products,sum(status="scheduled") scheduled_products,sum(status in ("approved","published")) published_products,sum(status="rejected") rejected_products,sum(status="archived") archived_products from products where designer_id=? and status<>"deleted"',[$id]);
        $stats=array_merge($stats??[],DB::row('select count(distinct se.order_id) sales_count,coalesce(sum(se.gross_sale),0) gross_sales,coalesce(sum(se.seller_earning),0) seller_earnings from seller_earnings se join orders o on o.id=se.order_id where se.designer_id=? and o.payment_status in ("paid","partially_refunded","refunded") and o.paid_at is not null',[$id])??[],DB::row('select sum(review_status in ("pending_review","published_flagged")) flagged_products from product_ip_risk_states s join products p on p.id=s.product_id where p.designer_id=?',[$id])??[]);
        $refunds=$this->refundSummary($id);$stats['gross_sales']=max(0,(float)$stats['gross_sales']-$refunds['gross_refund_cents']/100);$stats['seller_earnings']=max(0,(float)$stats['seller_earnings']-$refunds['seller_refund_cents']/100);$stats['refund_adjustments']=$refunds['seller_refund_cents']/100;
        $stats['pending_payouts']=0.0;$stats['transferred_payouts']=0.0;$stats['legacy_transfer_amounts_unavailable']=0;$stats['payout_issues']=0;
        foreach(DB::rows('select order_id,seller_payout_amount,transfer_amount_after_recovery,payout_status,stripe_transfer_error from seller_payouts where designer_id=?',[$id]) as $payout){$orderId=(int)$payout['order_id'];$amount=(float)$payout['seller_payout_amount'];if(in_array($payout['payout_status'],['pending_payment','pending_transfer','pending_stripe_onboarding','platform_credit_hold'],true))$stats['pending_payouts']+=isset($refunds['original_by_order'][$orderId])?max(0,($refunds['original_by_order'][$orderId]-($refunds['by_order'][$orderId]??0))/100):$amount;if(in_array($payout['payout_status'],['transferred','recovery_applied'],true)){if($payout['transfer_amount_after_recovery']!==null)$stats['transferred_payouts']+=(float)$payout['transfer_amount_after_recovery'];else $stats['legacy_transfer_amounts_unavailable']++;}if($payout['payout_status']==='transfer_failed'||!empty($payout['stripe_transfer_error']))$stats['payout_issues']++;}
        $accountStatus=(string)($d['stripe_account_status']??'');
        if (empty($d['stripe_connect_account_id'])) $stripeState='not_connected';
        elseif (in_array($accountStatus,['restricted','disabled','error'],true)) $stripeState='payout_issue';
        elseif ($accountStatus==='information_required') $stripeState='information_required';
        elseif (!empty($d['stripe_payouts_enabled']) && !empty($readiness['payout'])) $stripeState='payout_ready';
        elseif ($accountStatus==='details_submitted'||!empty($d['stripe_details_submitted'])) $stripeState='connected';
        else $stripeState='onboarding_started';
        H::view('seller/home',['d'=>$d,'stats'=>$stats,'readiness'=>$readiness,'stripeState'=>$stripeState,'recentOrders'=>DB::rows('select oi.id,oi.order_id,oi.product_title,oi.total_price,oi.seller_payout_amount,oi.seller_payout_status,o.payment_status,o.created_at from order_items oi join orders o on o.id=oi.order_id where oi.designer_id=? and o.payment_status in ("paid","partially_refunded") order by o.created_at desc,oi.id desc limit 5',[$id]),'notifications'=>DB::rows('select * from notifications where user_id=? order by created_at desc limit 5',[$userId]),'unreadCount'=>(int)(DB::row('select count(*) c from notifications where user_id=? and read_at is null',[$userId])['c']??0)]);

    }
    public function receiptSettings(): void
    {
        $d=$this->requireOnboardingComplete();
        $errors=[]; $note=$d['receipt_note'] ?? '';
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            H::verifyCsrf(); $service=new SellerReceiptService(); $action=$_POST['action'] ?? 'save';
            $newImage=null;
            try {
                if (!in_array($action,['save','remove_image','remove_note','restore'],true)) throw new \RuntimeException('Unknown receipt settings action.');
                $note=in_array($action,['remove_note','restore'],true) ? null : SellerReceiptService::normalizeNote($_POST['receipt_note'] ?? '');
                $image=$d['receipt_image_path'] ?? null;
                if (in_array($action,['remove_image','restore'],true)) $image=null;
                if ($action==='save' && !empty($_FILES['receipt_image']['tmp_name'])) $image=$newImage=$service->storeUpload($_FILES['receipt_image']);
                if (!DB::exec('update designers set receipt_note=?,receipt_image_path=? where id=? and user_id=?',[$note,$image,$d['id'],H::user()['id']])) throw new \RuntimeException('Receipt settings could not be saved.');
                if (($d['receipt_image_path'] ?? null)!==$image) $service->removeIfUnreferenced($d['receipt_image_path'] ?? null);
                H::flash('success',$action==='restore'?'Standard receipt restored.':'Receipt customization saved for future purchases.');
                H::redirect('/seller/receipt-settings');
            } catch (Throwable $e) { if ($newImage) $service->removeStoredFile($newImage); $errors[]=$e instanceof \RuntimeException?$e->getMessage():'Receipt settings could not be saved. Please try again.'; }
        }
        $preview=$d; $preview['receipt_note']=$note;
        H::view('seller/receipt_settings',['d'=>$preview,'errors'=>$errors]);
    }



    private function assistantBrandingUploadValid(
        string $field,
        array &$errors
    ): bool {
        if (!isset($_FILES[$field])) return true;

        $file=$_FILES[$field];
        $label=$field==='avatar'?'Shop logo':'Shop banner';

        if (!is_array($file)) {
            $errors[]=$label.' upload is invalid.';
            return false;
        }

        foreach (['name','tmp_name','error','size'] as $key) {
            if (!isset($file[$key]) ||
                !is_scalar($file[$key])) {
                $errors[]=$label.' upload is invalid.';
                return false;
            }
        }

        $error=(int)$file['error'];

        if ($error===UPLOAD_ERR_NO_FILE) return true;

        if ($error!==UPLOAD_ERR_OK) {
            $errors[]=$label.' upload failed. '.match($error) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE=>'The file is too large.',
                UPLOAD_ERR_PARTIAL=>'The upload was interrupted. Try again.',
                UPLOAD_ERR_NO_TMP_DIR=>'Temporary storage is unavailable.',
                UPLOAD_ERR_CANT_WRITE=>'The server could not save the upload.',
                UPLOAD_ERR_EXTENSION=>'The upload was blocked.',
                default=>'Please select the file again.'
            };
            return false;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $errors[]=$label.' must be an uploaded image.';
            return false;
        }

        if ((int)$file['size']>25*1024*1024) {
            $errors[]=$label.' must be 25MB or smaller.';
            return false;
        }

        $info=@getimagesize($file['tmp_name']);

        if (!$info ||
            !in_array(
                $info['mime']??'',
                ['image/jpeg','image/png','image/webp'],
                true
            ) ||
            $info[0]<1 ||
            $info[1]<1 ||
            $info[0]*$info[1]>40000000) {
            $errors[]=$label.' must be a valid JPG, PNG or WebP image within the supported image dimensions.';
            return false;
        }

        $bytes=@file_get_contents($file['tmp_name']);
        $image=$bytes===false
            ?false:@imagecreatefromstring($bytes);

        if (!$image) {
            $errors[]=$label.' could not be decoded.';
            return false;
        }

        imagedestroy($image);

        return true;
    }

    private function cleanupAssistantAvatar(
        ?string $path
    ): void {
        if (!$path || !preg_match(
            '#^/uploads/store_avatars/[a-f0-9]{24}\.(?:jpe?g|png|webp)$#D',
            $path
        )) return;

        $base=realpath(public_path('uploads/store_avatars'));
        $file=realpath(public_path(ltrim($path,'/')));

        if ($base && $file && is_file($file) &&
            str_starts_with($file,$base.DIRECTORY_SEPARATOR)) {
            @unlink($file);
        }
    }

    public function assistantStore($shopId): void
    {
        if (!ShopAssistantController::ENABLED) H::abort(404);

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        H::requireLogin();

        if (!ctype_digit((string)$shopId) ||
            (int)$shopId<1) H::abort(404);

        $designerId=(int)$shopId;
        $actorId=(int)H::user()['id'];

        $security=new \App\Services\ShopAssistantService();

        $allowed=[];

        foreach (['store.info','store.branding','store.sections'] as $key) {
            $allowed[$key]=$security->can(
                $actorId,$designerId,$key
            );
        }

        if (!in_array(true,$allowed,true)) H::abort(403);

        $base='/dashboard/shop-assistant/'.$designerId;
        $errors=[];

        $fields=[
            'display_name','bio','website_url',
            'facebook_url','instagram_url','tiktok_url',
            'pinterest_url','etsy_url','shopify_url',
            'announcement','seo_title','seo_description'
        ];

        $shop=DB::row(
            'SELECT id,store_slug,avatar_path,banner_path,'.
            implode(',',$fields).
            ' FROM designers WHERE id=? AND status="approved"',
            [$designerId]
        ) ?? H::abort(404);

        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            H::verifyCsrf();

            $operation=$_POST['operation']??'';

            $permissions=[
                'info'=>'store.info',
                'branding'=>'store.branding',
                'section_create'=>'store.sections',
                'section_rename'=>'store.sections',
                'section_delete'=>'store.sections',
                'section_assign'=>'store.sections'
            ];

            if (!is_string($operation) ||
                !isset($permissions[$operation])) H::abort(422);

            $permission=$permissions[$operation];

            if (!$allowed[$permission]) H::abort(403);

            $policy=new \App\Services\ShopAssistantProductPolicy();

            $avatar=null;
            $banner=null;
            $oldBanner=null;
            $entityId=$designerId;
            $entityType='shop';
            $metadata=[];

            try {
                $extraFields=match($operation) {
                    'info'=>$fields,
                    'branding'=>[],
                    'section_create'=>['section_name'],
                    'section_rename'=>['section_id','section_name'],
                    'section_delete'=>['section_id'],
                    'section_assign'=>['section_id','product_id']
                };

                $policy->validateFields(
                    $_POST,
                    array_merge(['_csrf','operation'],$extraFields)
                );

                if ($operation==='branding') {
                    $policy->validateFields($_FILES,['avatar','banner']);

                    foreach (['avatar','banner'] as $field) {
                        $this->assistantBrandingUploadValid(
                            $field,$errors
                        );
                    }

                    if ($errors) {
                        throw new \DomainException(
                            implode(' ',$errors)
                        );
                    }
                } elseif ($_FILES) {
                    throw new \DomainException('Unexpected file upload.');
                }

                $read=static function(string $key): string {
                    $value=$_POST[$key]??'';

                    if (!is_string($value)) {
                        throw new \DomainException('Invalid form value.');
                    }

                    return trim($value);
                };

                DB::begin();

                $locked=DB::row(
                    'SELECT id,status,avatar_path,banner_path
                     FROM designers WHERE id=? FOR UPDATE',
                    [$designerId]
                );

                if (!$locked || $locked['status']!=='approved' ||
                    !$security->can(
                        $actorId,$designerId,$permission
                    )) {
                    throw new \DomainException('Access is no longer available.');
                }

                if ($operation==='info') {

                    $values=[];

                    $limits=[
                        'display_name'=>120,
                        'bio'=>1200,
                        'announcement'=>10000,
                        'seo_title'=>70,
                        'seo_description'=>170
                    ];

                    foreach ($fields as $field) {
                        $value=$read($field);

                        if (str_ends_with($field,'_url')) {
                            $value=$this->normalizeSocialUrl(
                                $value,$field,$errors
                            );

                            if (mb_strlen((string)$value)>255) {
                                $errors[]='A website URL is too long.';
                            }

                        } elseif (
                            mb_strlen($value)>($limits[$field]??1200)
                        ) {
                            $errors[]='One or more fields are too long.';
                        }

                        $values[$field]=$value;
                    }

                    if ($values['display_name']==='' ||
                        $values['bio']==='') {
                        $errors[]='Store name and bio are required.';
                    }

                    if ($errors) {
                        throw new \DomainException(implode(' ',$errors));
                    }

                    $set=implode(',',array_map(
                        static fn($field)=>$field.'=?',
                        $fields
                    ));

                    DB::exec(
                        'UPDATE designers SET '.$set.',
                         updated_at=NOW() WHERE id=?',
                        array_merge(array_values($values),[$designerId])
                    );

                    $metadata=['fields'=>$fields];

                } elseif ($operation==='branding') {

                    $avatar=$this->uploadPublicImage(
                        'avatar','store_avatars',$errors
                    );

                    $banner=$this->uploadStoreBanner($errors);

                    if ($errors) {
                        throw new \DomainException(implode(' ',$errors));
                    }

                    if (!$avatar && !$banner) {
                        throw new \DomainException(
                            'Select a logo or banner to upload.'
                        );
                    }

                    $oldBanner=$locked['banner_path'];

                    DB::exec(
                        'UPDATE designers SET
                         avatar_path=COALESCE(?,avatar_path),
                         banner_path=COALESCE(?,banner_path),
                         updated_at=NOW() WHERE id=?',
                        [$avatar,$banner,$designerId]
                    );

                    $metadata=[
                        'avatar_updated'=>(bool)$avatar,
                        'banner_updated'=>(bool)$banner
                    ];

                } else {

                    $entityType='store_section';
                    $sectionId=null;
                    $name=$read('section_name');

                    if ($operation!=='section_create') {
                        $raw=$read('section_id');

                        if ($raw!=='' &&
                            (!ctype_digit($raw) || (int)$raw<1)) {
                            throw new \DomainException('Invalid section.');
                        }

                        $sectionId=$raw===''?null:(int)$raw;

                        if ($sectionId!==null && !DB::row(
                            'SELECT id FROM store_sections
                             WHERE id=? AND designer_id=? FOR UPDATE',
                            [$sectionId,$designerId]
                        )) {
                            throw new \DomainException('Section unavailable.');
                        }

                        if ($sectionId===null &&
                            $operation!=='section_assign') {
                            throw new \DomainException('Choose a section.');
                        }
                    }

                    if (in_array(
                        $operation,
                        ['section_create','section_rename'],true
                    )) {
                        if ($name==='' || mb_strlen($name)>80) {
                            throw new \DomainException(
                                'Enter a section name of 1–80 characters.'
                            );
                        }

                        if (DB::row(
                            'SELECT id FROM store_sections
                             WHERE designer_id=? AND name=?
                             AND id<>? LIMIT 1',
                            [$designerId,$name,$sectionId??0]
                        )) {
                            throw new \DomainException(
                                'A section with that name already exists.'
                            );
                        }
                    }

                    if ($operation==='section_create') {

                        $count=(int)(DB::row(
                            'SELECT COUNT(*) c FROM store_sections
                             WHERE designer_id=?',
                            [$designerId]
                        )['c']??0);

                        if ($count>=30) {
                            throw new \DomainException(
                                'Stores may have up to 30 sections.'
                            );
                        }

                        DB::exec(
                            'INSERT INTO store_sections
                             (designer_id,name,slug,sort_order)
                             VALUES (?,?,?,?)',
                            [
                                $designerId,$name,
                                $this->uniqueShopSectionSlug(
                                    $designerId,$name
                                ),
                                $count+1
                            ]
                        );

                        $sectionId=(int)DB::id();

                    } elseif ($operation==='section_rename') {

                        DB::exec(
                            'UPDATE store_sections SET
                             name=?,updated_at=NOW()
                             WHERE id=? AND designer_id=?',
                            [$name,$sectionId,$designerId]
                        );

                    } elseif ($operation==='section_delete') {

                        DB::exec(
                            'UPDATE products SET store_section_id=NULL
                             WHERE store_section_id=? AND designer_id=?',
                            [$sectionId,$designerId]
                        );

                        DB::exec(
                            'DELETE FROM store_sections
                             WHERE id=? AND designer_id=?',
                            [$sectionId,$designerId]
                        );

                    } else {

                        $policy->requireOperation(
                            $actorId,$designerId,'section'
                        );

                        $raw=$read('product_id');

                        if (!ctype_digit($raw) || (int)$raw<1) {
                            throw new \DomainException('Invalid product.');
                        }

                        $productId=(int)$raw;

                        if (!DB::row(
                            'SELECT id FROM products
                             WHERE id=? AND designer_id=?
                             AND status NOT IN ("deleted","disabled")
                             FOR UPDATE',
                            [$productId,$designerId]
                        )) {
                            throw new \DomainException('Product unavailable.');
                        }

                        DB::exec(
                            'UPDATE products SET store_section_id=?
                             WHERE id=? AND designer_id=?',
                            [$sectionId,$productId,$designerId]
                        );

                        $entityType='product';
                        $entityId=$productId;
                    }

                    if ($entityType==='store_section') {
                        $entityId=$sectionId;
                    }

                    $metadata=[
                        'section_id'=>$sectionId,
                        'name'=>$name
                    ];
                }

                DB::exec(
                    'INSERT INTO shop_assistant_activity_logs
                     (designer_id,actor_user_id,action,
                      entity_type,entity_id,metadata)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $designerId,$actorId,'store_'.$operation,
                        $entityType,$entityId,
                        json_encode($metadata,JSON_THROW_ON_ERROR)
                    ]
                );

                DB::commit();

            } catch (Throwable $error) {

                if (DB::pdo()->inTransaction()) DB::rollBack();

                if ($banner) {
                    $this->removeStoreBanner($banner);
                }

                if ($avatar) {
                    $this->cleanupAssistantAvatar($avatar);
                }

                error_log(
                    'Assistant store operation failed: '.
                    $error->getMessage()
                );

                $message=$error instanceof \DomainException
                    ?$error->getMessage()
                    :'Shop changes could not be saved safely.';

                if (!in_array($message,$errors,true) &&
                    $message!==implode(' ',$errors)) {
                    $errors[]=$message;
                }
            }

            if (!$errors) {

                if ($banner && $oldBanner &&
                    $oldBanner!==$banner) {
                    $this->removeStoreBanner($oldBanner);
                }

                H::flash('success','Shop settings updated.');
                H::redirect($base.'/store');
            }
        }

        $sections=$allowed['store.sections']
            ?DB::rows(
                'SELECT id,name FROM store_sections
                 WHERE designer_id=? ORDER BY sort_order,name',
                [$designerId]
            ):[];

        $canAssign=$allowed['store.sections'] &&
            $security->can($actorId,$designerId,'products.edit');

        $assignableProducts=$canAssign
            ?DB::rows(
                'SELECT id,title,store_section_id
                 FROM products WHERE designer_id=?
                 AND status NOT IN ("deleted","disabled")
                 ORDER BY title,id',
                [$designerId]
            ):[];

        $meta=[
            'title'=>'Assistant Shop Settings',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_store',compact(
            'shop','allowed','sections','canAssign',
            'errors','base','fields','meta',
            'assignableProducts'
        ));
    }

    public function storeSettings()
    {
        H::requireSeller();
        $d = $this->d();
        if (!$d || $d['status'] !== 'approved')
        {
            H::flash('warning', 'You need an approved designer account before accessing the seller dashboard.');
            H::redirect('/apply');

        }
        $errors = [];
        if ($_POST)
        {
            if (($_POST['settings_section'] ?? 'store') === 'shop_sections') {
                H::verifyCsrf();

                $action=(string)($_POST['section_action']??'');
                $sectionId=(int)($_POST['section_id']??0);
                $name=trim((string)($_POST['section_name']??''));

                if($action==='create'){
                    if($name===''){
                        $errors[]='Section name is required.';
                    } elseif(mb_strlen($name)>80){
                        $errors[]='Section names must be 80 characters or fewer.';
                    } elseif(DB::row(
                        'select id from store_sections where designer_id=? and name=? limit 1',
                        [(int)$d['id'],$name]
                    )){
                        $errors[]='You already have a section with that name.';
                    } else {
                        $count=(int)(DB::row(
                            'select count(*) c from store_sections where designer_id=?',
                            [(int)$d['id']]
                        )['c']??0);

                        if($count>=30){
                            $errors[]='Stores may have up to 30 shop sections.';
                        } else {
                            DB::exec(
                                'insert into store_sections (designer_id,name,slug,sort_order) values (?,?,?,?)',
                                [
                                    (int)$d['id'],
                                    $name,
                                    $this->uniqueShopSectionSlug((int)$d['id'],$name),
                                    $count+1
                                ]
                            );

                            H::flash('success','Shop section created.');
                            H::redirect('/seller/store#shop-sections');
                        }
                    }
                } elseif($action==='rename'){
                    $section=DB::row(
                        'select id from store_sections where id=? and designer_id=?',
                        [$sectionId,(int)$d['id']]
                    );

                    if(!$section){
                        H::abort(404);
                    }

                    if($name===''){
                        $errors[]='Section name is required.';
                    } elseif(mb_strlen($name)>80){
                        $errors[]='Section names must be 80 characters or fewer.';
                    } elseif(DB::row(
                        'select id from store_sections where designer_id=? and name=? and id<>? limit 1',
                        [(int)$d['id'],$name,$sectionId]
                    )){
                        $errors[]='You already have a section with that name.';
                    } else {
                        DB::exec(
                            'update store_sections set name=?,updated_at=now() where id=? and designer_id=?',
                            [$name,$sectionId,(int)$d['id']]
                        );

                        H::flash('success','Shop section renamed.');
                        H::redirect('/seller/store#shop-sections');
                    }
                } elseif($action==='delete'){
                    $section=DB::row(
                        'select id from store_sections where id=? and designer_id=?',
                        [$sectionId,(int)$d['id']]
                    );

                    if(!$section){
                        H::abort(404);
                    }

                    DB::begin();

                    try{
                        DB::exec(
                            'update products set store_section_id=null where store_section_id=? and designer_id=?',
                            [$sectionId,(int)$d['id']]
                        );

                        DB::exec(
                            'delete from store_sections where id=? and designer_id=?',
                            [$sectionId,(int)$d['id']]
                        );

                        DB::commit();
                    } catch(Throwable $e){
                        if(DB::pdo()->inTransaction())DB::rollBack();
                        throw $e;
                    }

                    H::flash('success','Shop section deleted. Its products now appear under All Listings.');
                    H::redirect('/seller/store#shop-sections');
                } else {
                    H::abort(400);
                }

                H::view('seller/store',[
                    'd'=>$this->d(),
                    'errors'=>$errors,
                    'shopSections'=>$this->shopSectionRows((int)$d['id']),
                    'licenseTypes'=>LicenseService::platformTypes(),
                    'licensePresets'=>LicenseService::sellerPresets((int)$d['id']),
                ]);
                return;
            }
            if (($_POST['settings_section'] ?? 'store') === 'prize_wheel') {
                $optIn=isset($_POST['prize_wheel_opt_in']) ? 1 : 0;

                DB::exec(
                    'update designers
                     set prize_wheel_opt_in=?,
                         updated_at=now()
                     where id=?
                       and user_id=?',
                    [
                        $optIn,
                        (int)$d['id'],
                        (int)H::user()['id'],
                    ]
                );

                H::flash(
                    'success',
                    $optIn
                        ? 'Your store is opted into the Prize Wheel.'
                        : 'Your store is no longer opted into the Prize Wheel.'
                );

                H::redirect('/seller/store');
            }

            if (($_POST['settings_section'] ?? 'store') === 'prize_credit') {
                $mode=trim(
                    (string)($_POST['prize_credit_mode']??'none')
                );

                if(
                    !array_key_exists(
                        $mode,
                        \App\Services\PrizeCreditService::SELLER_MODES
                    )
                ){
                    $errors[]='Choose a valid Prize Credit participation option.';
                }

                if(!$errors){
                    DB::exec(
                        'update designers
                         set prize_credit_mode=?,
                             updated_at=now()
                         where id=?
                           and user_id=?',
                        [
                            $mode,
                            (int)$d['id'],
                            (int)H::user()['id'],
                        ]
                    );

                    H::flash(
                        'success',
                        'Prize Credit participation updated.'
                    );

                    H::redirect('/seller/store');
                }

                H::view(
                    'seller/store',
                    [
                        'd'=>$this->d(),
                        'errors'=>$errors,
                        'licenseTypes'=>LicenseService::platformTypes(),
                        'licensePresets'=>LicenseService::sellerPresets(
                            (int)$d['id']
                        ),
                        'shopSections'=>$this->shopSectionRows((int)$d['id']),
                    ]
                );

                return;
            }

            if (($_POST['settings_section'] ?? 'store') === 'licenses') {
                $errors = LicenseService::syncSellerPresets((int)$d['id'], $_POST);
                if (!$errors) { H::flash('success', 'License presets updated.'); H::redirect('/seller/store'); }
                H::view('seller/store', [ 'd' => $this->d(), 'errors' => $errors, 'licenseTypes' => LicenseService::platformTypes(), 'licensePresets' => LicenseService::sellerPresets((int)$d['id']), 'shopSections'=>$this->shopSectionRows((int)$d['id']), ]);
                return;
            }
            $display = trim($_POST['display_name'] ?? '');
            $slug = trim($_POST['store_slug'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            $website = $this->normalizeSocialUrl($_POST['website_url'] ?? '', 'Website', $errors);
            $social = trim($_POST['social_links'] ?? '');
            $socialFields = $this->socialValues($errors);
            $announcement = trim($_POST['announcement'] ?? '');
            $seoTitle = trim($_POST['seo_title'] ?? '');
            $seoDescription = trim($_POST['seo_description'] ?? '');
            if ($display === '')
           {
                $errors[] = 'Store display name is required.';

           }
            if ($slug === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug))
           {
                $errors[] = 'Store URL name must use lowercase letters, numbers, and hyphens only.';

           }
            elseif ($this->storeSlugTaken($slug, (int) $d['id']))
           {
                $errors[] = 'That store URL is already taken. Please choose another.';

           }
            if (mb_strlen($bio) > 1200)
           {
                $errors[] = 'Bio must be 1,200 characters or fewer.';

           }
            if (mb_strlen($seoTitle) > 70)
           {
                $errors[] = 'SEO title must be 70 characters or fewer.';

           }
            if (mb_strlen($seoDescription) > 170)
           {
                $errors[] = 'SEO description must be 170 characters or fewer.';

           }

            $avatar = $this->uploadPublicImage('avatar', 'store_avatars', $errors);
            $banner = $this->uploadStoreBanner($errors);
            if (!$errors)
           {
                try {
                    if (!DB::exec( 'update designers set display_name=?,store_slug=?,bio=?,website_url=?,social_links=?,facebook_url=?,instagram_url=?,tiktok_url=?,pinterest_url=?,etsy_url=?,shopify_url=?,announcement=?,seo_title=?,seo_description=?,avatar_path=coalesce(?,avatar_path),banner_path=coalesce(?,banner_path),updated_at=now() where id=? and user_id=?', [ $display, $slug, $bio, $website, $social, $socialFields['facebook_url'], $socialFields['instagram_url'], $socialFields['tiktok_url'], $socialFields['pinterest_url'], $socialFields['etsy_url'], $socialFields['shopify_url'], $announcement, $seoTitle, $seoDescription, $avatar, $banner, $d['id'], H::user()['id'], ] )) throw new \RuntimeException('Store update failed.');
                } catch (Throwable $e) {
                    $this->removeStoreBanner($banner);
                    $errors[]='Store settings could not be saved.';
                }
                if ($errors) { H::view('seller/store', [ 'd'=>$this->d(), 'errors'=>$errors, 'licenseTypes'=>LicenseService::platformTypes(), 'licensePresets'=>LicenseService::sellerPresets((int)$d['id']), 'shopSections'=>$this->shopSectionRows((int)$d['id']) ]); return; }
                if ($banner) $this->removeStoreBanner($d['banner_path']??null);
                H::flash('success', 'Store settings updated.');
                H::redirect('/seller/store');

           }

        }
        H::view('seller/store', [ 'd' => $this->d(), 'errors' => $errors, 'licenseTypes' => LicenseService::platformTypes(), 'licensePresets' => LicenseService::sellerPresets((int)$d['id']), 'shopSections'=>$this->shopSectionRows((int)$d['id']), ]);

    }
    private function productValues(array $existing = []): array
    {
        $price = array_key_exists('price', $_POST) ? $_POST['price'] : (array_key_exists('price', $existing) ? $existing['price'] : '0.00');
        $commercialEnabled = isset($_POST['license_enabled']['commercial']);
        $commercialLicensePrice = $_POST['license_price']['commercial'] ?? ($existing['commercial_license_price'] ?? '0.00');
        return [ 'title' => trim($_POST['title'] ?? $existing['title'] ?? ''), 'slug' => trim((string)($existing['slug'] ?? '')), 'short_description' => trim($_POST['short_description'] ?? $existing['short_description'] ?? ''), 'description' => trim($_POST['description'] ?? $existing['description'] ?? ''), 'price' => $price, 'fulfillment_type' => in_array(($_POST['fulfillment_type'] ?? ($existing['fulfillment_type'] ?? 'downloadable')), ['downloadable','google_drive'], true) ? ($_POST['fulfillment_type'] ?? ($existing['fulfillment_type'] ?? 'downloadable')) : 'downloadable', 'manual_delivery_instructions' => trim($_POST['manual_delivery_instructions'] ?? ($existing['manual_delivery_instructions'] ?? '')), 'category_id' => ($_POST['category_id'] ?? ($existing['category_id'] ?? '')) ?: null, 'store_section_id' => ($_POST['store_section_id'] ?? ($existing['store_section_id'] ?? '')) ?: null, 'tags' => trim($_POST['tags'] ?? ''), 'file_types' => [], 'commercial_license_enabled' => $commercialEnabled ? 1 : 0, 'commercial_license_price' => $commercialLicensePrice, 'pod_allowed' => isset($_POST['pod_allowed']) || isset($_POST['license_enabled']['pod']) ? 1 : 0, 'ai_disclosure' => trim($_POST['ai_disclosure'] ?? $existing['ai_disclosure'] ?? ''), 'is_hand_drawn' => isset($_POST['is_hand_drawn']) ? 1 : 0, 'extra_protection_watermark' => isset($_POST['extra_protection_watermark']) ? 1 : 0, 'seo_title' => trim($_POST['seo_title'] ?? $existing['seo_title'] ?? ''), 'seo_description' => trim($_POST['seo_description'] ?? $existing['seo_description'] ?? ''), ];

    }

    private function explicitImportReviewKeys(array $values): array
    {
        $keys=[];
        if(array_key_exists('ai_disclosure',$_POST)&&in_array($values['ai_disclosure'],['No AI Used','AI Assisted','AI Generated'],true))$keys[]='ai';
        if(array_key_exists('price',$_POST)&&$_POST['price']!==''&&is_numeric($_POST['price'])&&(float)$_POST['price']>=0)$keys[]='price';
        if(!empty($_POST['confirm_import_licenses']))$keys[]='licenses';
        if(!empty($_POST['confirm_import_fulfillment']))$keys[]='fulfillment';
        if(!empty($_POST['confirm_import_source_type']))$keys[]='source_type';
        return $keys;
    }

    private function uniqueProductSlug(string $title, ?int $ignoreId = null): string
    {
        $base = H::slug($title) ?: 'product';
        $slug = mb_substr($base, 0, 190);
        $i = 2;
        while (true) {
            $params = [$slug];
            $sql = 'select id from products where slug=?';
            if ($ignoreId) { $sql .= ' and id<>?'; $params[] = $ignoreId; }
            if (
                !DB::row($sql . ' limit 1', $params) &&
                !DB::row(
                    'select old_slug from product_slug_redirects where old_slug=?',
                    [$slug]
                )
            ) return $slug;
            $suffix = '-' . $i++;
            $slug = mb_substr($base, 0, 190 - mb_strlen($suffix)) . $suffix;
        }
    }

    private function uploadedPreviewFilesValid(array &$errors): bool
    {
        if (empty($_FILES['preview_images']['name'][0])) return true;
        $before = count($errors);
        foreach ($_FILES['preview_images']['name'] as $idx => $original) {
            $err = $_FILES['preview_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) continue;
            if ($err !== UPLOAD_ERR_OK) { $errors[] = 'Preview image upload failed.'; continue; }
            if (($_FILES['preview_images']['size'][$idx] ?? 0) > 25 * 1024 * 1024) { $errors[] = 'Preview images must be 25MB or smaller.'; continue; }
            $tmp = $_FILES['preview_images']['tmp_name'][$idx] ?? '';
            $ext = strtolower(pathinfo((string)$original, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','webp'], true) || !@getimagesize($tmp)) $errors[] = 'Preview images must be valid JPG, PNG, or WEBP files.';
        }
        return count($errors) === $before;
    }
    private function validateProduct(array $v, ?int $ignoreId = null): array
    {
        $errors = [];
        if ($v['title'] === '')
        {
            $errors[] = 'Product Title is required.';

        }
        if (mb_strlen($v['title']) > 190)
        {
            $errors[] = 'Product Title must be 190 characters or fewer.';

        }
        if ($v['description'] === '')
        {
            $errors[] = 'Full Description is required.';

        }
        if (!is_numeric($v['price']) || (float) $v['price'] < 0)
        {
            $errors[] = 'Base Price must be a valid amount.';

        }
        $manualDeliveryInstructions = trim((string)($v['manual_delivery_instructions'] ?? ''));
        if (($v['fulfillment_type'] ?? 'downloadable') === 'google_drive' && mb_strlen($manualDeliveryInstructions) < 5)
        {
            $errors[] = 'Manual delivery instructions are required for Google Drive delivery products.';
        }
        if (!in_array($v['ai_disclosure'], ['No AI Used', 'AI Assisted', 'AI Generated'], true))
        {
            $errors[] = 'AI Disclosure is required.';

        }
        if ($v['seo_title'] !== '' && mb_strlen($v['seo_title']) > 70)
        {
            $errors[] = 'SEO title must be 70 characters or fewer.';

        }
        if ($v['seo_description'] !== '' && mb_strlen($v['seo_description']) > 170)
        {
            $errors[] = 'SEO description must be 170 characters or fewer.';

        }
        return $errors;

    }
    private function deletePreviewPaths(?string $imagePath, ?string $originalImagePath): void
    {
        if ($imagePath) {
            $path = public_path(ltrim($imagePath, '/'));
            $base = realpath(public_path('uploads/product_previews'));
            $real = realpath($path);
            if ($base && $real && is_file($real) && ($real === $base || str_starts_with($real, $base . DIRECTORY_SEPARATOR))) @unlink($real);
        }
        if ($originalImagePath) {
            $originalPath = app_path('storage/app/private/' . ltrim($originalImagePath, '/'));
            $originalBase = realpath(app_path('storage/app/private/product_previews'));
            $originalReal = realpath($originalPath);
            if ($originalBase && $originalReal && is_file($originalReal) && ($originalReal === $originalBase || str_starts_with($originalReal, $originalBase . DIRECTORY_SEPARATOR))) @unlink($originalReal);
        }
    }

    private function savePreviewImages(int $productId, array &$errors): array
    {
        $createdImageIds = [];

        $store = DB::row(
            'select d.store_slug
             from products p
             join designers d on d.id=p.designer_id
             where p.id=?',
            [$productId]
        );

        $storeSlug =
            trim((string)($store['store_slug'] ?? ''));

        $storeUrl = $storeSlug !== ''
            ? 'creativemoth.com/store/'.$storeSlug
            : null;

        if (empty($_FILES['preview_images']['name'][0])) return $createdImageIds;
        foreach ($_FILES['preview_images']['name'] as $idx => $original) {
            if (($_FILES['preview_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file = [
                'name' => $original,
                'tmp_name' => $_FILES['preview_images']['tmp_name'][$idx] ?? '',
                'error' => $_FILES['preview_images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size' => $_FILES['preview_images']['size'][$idx] ?? 0,
                'type' => $_FILES['preview_images']['type'][$idx] ?? '',
            ];
            $saved = WatermarkService::applyUploadedPreview(
                $file,
                'product_previews',
                $errors,
                isset($_POST['extra_protection_watermark']),
                $storeUrl
            );
            if ($saved) {
                $alt = trim($_POST['preview_alt'][$idx] ?? pathinfo((string)$original, PATHINFO_FILENAME));
                $sort = (int) ($_POST['preview_sort'][$idx] ?? $idx);
                try {
                    DB::exec('insert into product_images (product_id,image_path,original_image_path,watermark_status,watermark_error,alt_text,sort_order) values (?,?,?,?,?,?,?)', [$productId, $saved['image_path'], $saved['original_image_path'], $saved['watermark_status'], $saved['watermark_error'], $alt, $sort]);
                    $createdImageIds[] = (int)DB::id();
                } catch (Throwable $e) {
                    $this->deletePreviewPaths($saved['image_path'] ?? null, $saved['original_image_path'] ?? null);
                    $errors[] = 'Preview image could not be attached to the product.';
                }
            }
        }
        return $createdImageIds;
    }

    private function cleanupCreatedPreviewImages(int $productId, array $imageIds): void
    {
        foreach ($imageIds as $imageId) $this->deletePreviewImage((int)$imageId, $productId);
    }

    private function syncTags(int $productId, string $tagsText): void
    {
        DB::exec('delete from product_tags where product_id=?', [$productId]);
        $names = array_values( array_unique( array_filter( array_map('trim', preg_split('/[,\n]+/', $tagsText)) ) ) );
        foreach ($names as $name)
        {
            $slug = H::slug($name);
            if ($slug === '')
           {
                continue;

           }
            DB::exec( 'insert into tags (name,slug) values (?,?) on duplicate key update name=values(name)', [$name, $slug] );
            $tag = DB::row('select id from tags where slug=? limit 1', [$slug]);
            if ($tag)
           {
                DB::exec( 'insert ignore into product_tags (product_id,tag_id) values (?,?)', [$productId, $tag['id']] );

           }

        }

    }
    private function tagText(int $productId): string
    {
        return implode( ', ', array_column( DB::rows( 'select t.name from tags t join product_tags pt on pt.tag_id=t.id where pt.product_id=? order by t.name', [$productId] ), 'name' ) );

    }
    private function deletePreviewImage(int $imageId, int $productId): void
    {
        $img = DB::row('select image_path,original_image_path from product_images where id=? and product_id=?', [$imageId, $productId]);
        if ($img)
        {
            $this->deletePreviewPaths($img['image_path'] ?? null, $img['original_image_path'] ?? null);
            DB::exec('delete from product_images where id=? and product_id=?', [$imageId, $productId]);

        }

    }

    private function regeneratePreviewImage(int $imageId, int $productId): void
    {
        $product = DB::row(
            'select p.extra_protection_watermark,d.store_slug
             from products p
             join designers d on d.id=p.designer_id
             where p.id=?',
            [$productId]
        );

        $img = DB::row(
            'select pi.*,pii.source_url
             from product_images pi
             left join product_import_images pii
               on pii.product_image_id=pi.id
             where pi.id=? and pi.product_id=?',
            [$imageId,$productId]
        );

        if (!$img || !$product) {
            H::flash('error', 'Preview image is unavailable.');
            return;
        }

        $storeUrl = trim((string)($product['store_slug'] ?? '')) !== ''
            ? 'creativemoth.com/store/' . trim((string)$product['store_slug'])
            : null;

        $result = $this->regenerateProductPreviewRow(
            $img,
            !empty($product['extra_protection_watermark']),
            $storeUrl
        );

        DB::exec(
            'update product_images
             set watermark_status=?,
                 watermark_error=?,
                 updated_at=now()
             where id=? and product_id=?',
            [
                $result['ok']
                    ? WatermarkService::STATUS_WATERMARKED
                    : WatermarkService::STATUS_FAILED,
                $result['ok'] ? null : $result['message'],
                $imageId,
                $productId
            ]
        );

        H::flash(
            $result['ok'] ? 'success' : 'error',
            $result['ok']
                ? 'Preview watermark regenerated.'
                : 'Watermark regeneration failed: '.$result['message']
        );
    }

    private function regenerateProductPreviewRow(
        array $img,
        bool $extraProtection,
        ?string $storeUrl = null
    ): array {
        if (!empty($img['original_image_path'])) {
            return WatermarkService::regenerate(
                $img['original_image_path'],
                $img['image_path'],
                $extraProtection,
                $storeUrl
            );
        }

        $sourceUrl = trim((string)($img['source_url'] ?? ''));

        if ($sourceUrl === '') {
            return [
                'ok' => false,
                'message' => 'Clean preview source is unavailable.',
            ];
        }

        $download = null;

        try {
            $download = (new RemoteProductImageService())->fetch(
                $sourceUrl
            );

            return WatermarkService::regenerateImportedRemotePreview(
                $download['path'],
                $img['image_path'],
                $extraProtection,
                $storeUrl
            );

        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Imported preview source could not be retrieved.',
            ];

        } finally {
            if (
                $download &&
                !empty($download['path']) &&
                is_file($download['path'])
            ) {
                @unlink($download['path']);
            }
        }
    }

    private function regenerateProductProtectionPreviews(
        int $productId,
        bool $extraProtection
    ): int {
        $rows = DB::rows(
            'select pi.*,pii.source_url
             from product_images pi
             left join product_import_images pii
               on pii.product_image_id=pi.id
             where pi.product_id=?
             order by pi.id',
            [$productId]
        );

        $store = DB::row(
            'select d.store_slug
             from products p
             join designers d on d.id=p.designer_id
             where p.id=?',
            [$productId]
        );

        $storeUrl = trim((string)($store['store_slug'] ?? '')) !== ''
            ? 'creativemoth.com/store/' . trim((string)$store['store_slug'])
            : null;

        $failures = 0;

        foreach ($rows as $img) {
            $result = $this->regenerateProductPreviewRow(
                $img,
                $extraProtection,
                $storeUrl
            );

            DB::exec(
                'update product_images
                 set watermark_status=?,
                     watermark_error=?,
                     updated_at=now()
                 where id=? and product_id=?',
                [
                    $result['ok']
                        ? WatermarkService::STATUS_WATERMARKED
                        : WatermarkService::STATUS_FAILED,
                    $result['ok'] ? null : $result['message'],
                    $img['id'],
                    $productId
                ]
            );

            if (!$result['ok']) {
                $failures++;
            }
        }

        return $failures;
    }
    private function deleteProductFile(int $fileId, int $productId): bool
    {
        $file = DB::row('select storage_path from product_files where id=? and product_id=?', [$fileId, $productId]);
        if (!$file)
        {
            return false;

        }
        $path = app_path('storage/protected_uploads/' . ltrim($file['storage_path'], '/'));
        $base = realpath(app_path('storage/protected_uploads/products'));
        $real = realpath($path);
        if ($base && $real && is_file($real) && ($real === $base || str_starts_with($real, $base . DIRECTORY_SEPARATOR)))
        {
            @unlink($real);

        }
        DB::exec('delete from product_files where id=? and product_id=?', [$fileId, $productId]);
        return true;

    }

    private function cleanupProductUploadRowsAndFiles(int $productId): void
    {
        foreach (DB::rows('select id from product_images where product_id=?', [$productId]) as $img) $this->deletePreviewImage((int)$img['id'], $productId);
        foreach (DB::rows('select id from product_files where product_id=?', [$productId]) as $file) $this->deleteProductFile((int)$file['id'], $productId);
    }

    private function cleanupNewProductAfterFailedSave(int $productId, int $designerId): void
    {
        (new IpRiskRepository())->cleanupProductRecords($productId);
        $this->cleanupProductUploadRowsAndFiles($productId);
        DB::exec('delete from product_tags where product_id=?', [$productId]);
        DB::exec('delete from product_license_types where product_id=?', [$productId]);
        DB::exec('delete from products where id=? and designer_id=?', [$productId, $designerId]);
    }
    private function saveProductFiles(int $productId, array &$errors): array
    {
        $createdFileIds = [];
        if (empty($_FILES['product_files']['name'][0]))
        {
            return $createdFileIds;

        }
        $dir = app_path('storage/protected_uploads/products');
        if (!is_dir($dir))
        {
            mkdir($dir, 0750, true);

        }
        foreach ($_FILES['product_files']['name'] as $idx => $original)
        {
            $error = $_FILES['product_files']['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK)
           {
                $errors[] = 'Product file upload failed for ' . basename((string)$original) . '.';
                continue;

           }
            $name = bin2hex(random_bytes(12)) . '-' . basename($original);
            $absolutePath = $dir . '/' . $name;
            if (!move_uploaded_file($_FILES['product_files']['tmp_name'][$idx], $absolutePath))
           {
                $errors[] = 'Product file could not be saved: ' . basename((string)$original) . '.';
                continue;

           }
            try {
                DB::exec( 'insert into product_files (product_id,storage_path,original_name,file_size,mime_type) values (?,?,?,?,?)', [ $productId, 'products/' . $name, $original, $_FILES['product_files']['size'][$idx], $_FILES['product_files']['type'][$idx] ?? 'application/octet-stream', ] );
                $createdFileIds[] = (int)DB::id();
            } catch (Throwable $e) {
                @unlink($absolutePath);
                $errors[] = 'Product file could not be attached to the product: ' . basename((string)$original) . '.';
            }

        }
        return $createdFileIds;

    }

    private function cleanupCreatedProductFiles(int $productId, array $fileIds): void
    {
        foreach ($fileIds as $fileId) $this->deleteProductFile((int)$fileId, $productId);
    }

    private function productReviewContentChanged(array $existing, array $values): bool
    {
        return (string) ($existing['title'] ?? '') !== (string) $values['title'] || (string) ($existing['short_description'] ?? '') !== (string) $values['short_description'] || (string) ($existing['description'] ?? '') !== (string) $values['description'];

    }
    private function productStatusForSave(?array $existing, array $values): string
    {
        $submittedForReview = ($_POST['action'] ?? 'draft') === 'review';
        if (!$existing)
        {
            return $submittedForReview ? 'pending_review' : 'draft';

        }
        if (in_array($existing['status'], ['disabled','archived','deleted'], true))
        {
            return $existing['status'];

        }
        if (in_array($existing['status'], ['approved','scheduled'], true))
        {
            if ($this->productReviewContentChanged($existing, $values))
           {
                return 'pending_review';

           }
            return 'approved';

        }
        if ($submittedForReview)
        {
            return 'pending_review';

        }
        return $existing['status'];

    }
    private function flashMessageForProductStatus(string $status): string
    {
        if($status==='scheduled')return 'Product scheduled for publication.';
        if ($status === 'pending_review')
        {
            return 'Product submitted for review.';

        }
        if ($status === 'draft')
        {
            return 'Product draft saved.';

        }
        if ($status === 'approved')
        {
            return 'Product updated successfully.';

        }
        return 'Product updated.';

    }
    public function products()
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $status = $_GET['status'] ?? 'all';
        $allowed = ['draft', 'pending_review', 'scheduled', 'approved', 'published', 'rejected', 'disabled', 'archived'];
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) > 120) $q = mb_substr($q, 0, 120);
        $params = [$d['id']];
        $where = 'where p.designer_id=? and p.status<>"deleted"';

        $shopSections = $this->shopSectionRows((int)$d['id']);
        $section = (string)($_GET['section'] ?? '');
        $validSections = array_map(
            static fn($row) => (string)$row['id'],
            $shopSections
        );

        if ($section === 'unassigned') {
            $where .= ' and p.store_section_id is null';
        } elseif (in_array($section, $validSections, true)) {
            $where .= ' and p.store_section_id=?';
            $params[] = (int)$section;
        } else {
            $section = '';
        }
        if (in_array($status, $allowed, true))
        {
            $where .= ' and p.status=?';
            $params[] = $status;

        }
        if ($q !== '')
        {
            $escaped = addcslashes($q, "\\%_");
            $where .= " and (p.title like ? escape '\\\\' or exists (
                select 1
                from product_tags pts
                join tags ts on ts.id=pts.tag_id
                where pts.product_id=p.id
                  and ts.name like ? escape '\\\\'
            ))";
            $params[] = '%'.$escaped.'%';
            $params[] = '%'.$escaped.'%';

        }
        H::view('seller/products', [ 'status' => $status, 'q' => $q, 'section' => $section, 'shopSections' => $shopSections, 'products' => DB::rows( 'select p.*,c.name category_name,(select count(*) from order_items oi join orders o on o.id=oi.order_id where oi.product_id=p.id and o.payment_status in ("paid","partially_refunded")) completed_order_count,(select image_path from product_images pi where pi.product_id=p.id order by pi.sort_order,pi.id limit 1) thumbnail from products p left join categories c on c.id=p.category_id ' . $where . ' order by p.updated_at desc', $params ), ]);

    }

    public function importProducts(): void
    {
        $d = $this->requireOnboardingComplete();
        $service = new CsvProductImportService();
        $service->cleanupStaleFiles();
        $errors = [];
        if ($_POST) {
            $source = (string)($_POST['source_platform'] ?? '');
            $upload = null;
            try {
                if (!empty($_SESSION['csv_import_mapping']['path'])) $service->removeTemporaryFile($_SESSION['csv_import_mapping']['path']);
                unset($_SESSION['csv_import_mapping']);
                $upload = $service->storeUpload($_FILES['csv_file'] ?? []);
                $parsed = $service->parse($upload['path'], $source);
                if ($parsed['needs_mapping'] || !empty($_POST['review_mapping'])) {
                    $_SESSION['csv_import_mapping'] = ['path'=>$upload['path'],'filename'=>$upload['filename'],'source'=>$source,'headers'=>$parsed['headers']];
                    H::view('seller/product_import_mapping', ['sources'=>CsvProductImportService::SOURCES,'headers'=>$parsed['headers'],'mapping'=>$parsed['mapping'],'errors'=>[]]);
                    return;
                }
                $this->persistImportPreview((int)$d['id'],$source,$upload,$parsed['records']);
            } catch (Throwable $e) {
                if ($upload) $service->removeTemporaryFile($upload['path']);
                $errors[] = $e instanceof \RuntimeException ? $e->getMessage() : 'The CSV could not be processed safely.';
            }
        }
        H::view('seller/product_import', ['sources'=>CsvProductImportService::SOURCES,'errors'=>$errors]);
    }

    public function mapProductImport(): void
    {
        $d=$this->requireOnboardingComplete(); $pending=$_SESSION['csv_import_mapping']??null;
        if(!$pending) H::redirect('/seller/products/import');
        try {
            $parsed=(new CsvProductImportService())->parse($pending['path'],$pending['source'],(array)($_POST['mapping']??[]));
            if($parsed['needs_mapping']) throw new \RuntimeException('Map both Title and at least one stable Product ID, SKU, or Product URL column.');
            unset($_SESSION['csv_import_mapping']);
            $this->persistImportPreview((int)$d['id'],$pending['source'],['path'=>$pending['path'],'filename'=>$pending['filename']],$parsed['records']);
        } catch(Throwable $e) {
            if(!is_file($pending['path'])){unset($_SESSION['csv_import_mapping']);H::view('seller/product_import',['sources'=>CsvProductImportService::SOURCES,'errors'=>['The import preview could not be saved safely. Please upload the CSV again.']]);return;}
            H::view('seller/product_import_mapping',['sources'=>CsvProductImportService::SOURCES,'headers'=>$pending['headers'],'mapping'=>(array)($_POST['mapping']??[]),'errors'=>[$e->getMessage()]]);
        }
    }

    private function persistImportPreview(int $designerId,string $source,array $upload,array $records): void
    {
        $service=new CsvProductImportService();
        try {
            DB::begin();
            DB::exec('insert into product_import_runs (designer_id,source_platform,display_filename,stored_path,total_detected,status) values (?,?,?,?,?,"preview")',[$designerId,$source,$upload['filename'],$upload['path'],count($records)]);
            $runId=(int)DB::id();
            foreach($records as $record) {
                $previous=DB::row('select product_id from product_import_sources where designer_id=? and source_platform=? and source_fingerprint=? limit 1',[$designerId,$source,$record['source_fingerprint']]);
                DB::exec('insert into product_import_items (import_run_id,source_key,source_fingerprint,source_sku,source_title,normalized_data,result_status,duplicate_product_id,warnings,error_message) values (?,?,?,?,?,?,?,?,?,?)',[$runId,$record['source_id'],$record['source_fingerprint'],$record['sku'],$record['source_title_display'],$service->json($record),$record['errors']?'invalid':($previous?'duplicate':'ready'),$previous['product_id']??null,$service->json($record['warnings']),$record['errors']?implode(' ',$record['errors']):null]);
            }
            DB::commit();
        } catch(Throwable $e) {
            if(DB::pdo()->inTransaction())DB::rollBack(); $service->removeTemporaryFile($upload['path']); throw $e;
        }
        H::redirect('/seller/products/import/'.$runId.'/preview');
    }

    public function productImportPreview($id): void
    {
        $d=$this->requireOnboardingComplete(); $run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']])??H::abort(404);
        $page=max(1,(int)($_GET['page']??1)); $per=100;
        $items=DB::rows('select * from product_import_items where import_run_id=? order by id limit '.$per.' offset '.(($page-1)*$per),[(int)$id]);
        H::view('seller/product_import_preview',['run'=>$run,'items'=>$items,'page'=>$page,'pages'=>max(1,(int)ceil($run['total_detected']/$per))]);
    }

    public function confirmProductImport($id): void
    {
        $d=$this->requireOnboardingComplete(); $run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']])??H::abort(404);
        if($run['status']!=='preview') H::redirect('/seller/products/import/'.$id.'/progress');
        $selectAll=isset($_POST['select_all']); $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['item_ids']??[])))));
        DB::begin();
        try {
            $claim=DB::pdo()->prepare('update product_import_runs set status="processing" where id=? and designer_id=? and status="preview"');$claim->execute([(int)$id,(int)$d['id']]);
            if($claim->rowCount()!==1){DB::rollBack();H::redirect('/seller/products/import/'.$id.'/progress');}
            if($selectAll) DB::exec('update product_import_items set result_status="queued" where import_run_id=? and result_status="ready"',[$id]);
            elseif($ids) DB::exec('update product_import_items set result_status="queued" where import_run_id=? and result_status="ready" and id in ('.implode(',',array_fill(0,count($ids),'?')).')',array_merge([(int)$id],$ids));
            DB::exec('update product_import_items set result_status="skipped" where import_run_id=? and result_status="ready"',[$id]);
            $selected=(int)(DB::row('select count(*) c from product_import_items where import_run_id=? and result_status="queued"',[$id])['c']??0);
            $batchId=null;if($selected){DB::exec('insert into product_batches (designer_id,name) values (?,?)',[$d['id'],CsvProductImportService::SOURCES[$run['source_platform']].' CSV import — '.date('Y-m-d H:i')]);$batchId=(int)DB::id();}
            DB::exec('update product_import_runs set selected_count=?,batch_id=? where id=? and designer_id=?',[$selected,$batchId,$id,$d['id']]);DB::commit();
        } catch(Throwable $e){if(DB::pdo()->inTransaction())DB::rollBack();throw $e;}
        if(!$selected)$this->finishProductImport((int)$id,(int)$d['id'],$run);
        H::redirect('/seller/products/import/'.$id.'/progress');
    }

    public function productImportProgress($id): void
    {
        $d=$this->requireOnboardingComplete();$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']])??H::abort(404);
        $this->normalizeLegacyProductImport($run,(int)$d['id']);$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']]);
        if(in_array($run['status'],['completed','partial','failed'],true))H::redirect('/seller/products/import/'.$id.'/summary');
        $counts=$this->productImportCounts((int)$id);$processed=($counts['imported']??0)+($counts['failed']??0);H::view('seller/product_import_progress',['run'=>$run,'processed'=>$processed]);
    }

    public function processProductImportBatch($id): void
    {
        $d=$this->requireOnboardingComplete();$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']])??H::abort(404);
        $this->normalizeLegacyProductImport($run,(int)$d['id']);$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']]);
        header('Content-Type: application/json');
        if($run['status']!=='processing'){echo json_encode(['done'=>true,'redirect'=>'/seller/products/import/'.$id.'/summary']);return;}
        /* Legacy runs never recorded a selection. Ready rows are intentionally not inferred as selected. */
        DB::exec('update product_import_items set result_status="skipped",error_message=? where import_run_id=? and result_status="ready"',['This legacy import had no saved selection and was not resumed automatically.',$id]);
        $this->reconcileInterruptedImportItems((int)$id);
        $current=DB::row('select id from product_import_items where import_run_id=? and result_status="processing" order by id limit 1',[$id]);
        $worked=$current?$this->processNextImportedImage((int)$id,(int)$current['id']):$this->createNextImportedDraft($run,(int)$d['id']);
        $remaining=(int)(DB::row('select count(*) c from product_import_items where import_run_id=? and result_status in ("queued","processing")',[$id])['c']??0);
        if(!$remaining){$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[$id,$d['id']]);$this->finishProductImport((int)$id,(int)$d['id'],$run);$done=true;}else $done=false;
        $counts=$this->productImportCounts((int)$id);$processed=($counts['imported']??0)+($counts['failed']??0);
        $activity=$this->productImportActivity((int)$id);echo json_encode(['done'=>$done,'processed'=>$processed,'selected'=>(int)$run['selected_count'],'imported'=>$counts['imported']??0,'failed'=>$counts['failed']??0,'activity'=>$activity,'retry_ms'=>$worked?150:1500,'redirect'=>'/seller/products/import/'.$id.'/summary']);
    }

    private function normalizeLegacyProductImport(array $run,int $designerId): void
    {
        if($run['status']!=='processing'||(int)$run['selected_count']!==0)return;
        DB::begin();try{$locked=DB::row('select id from product_import_runs where id=? and designer_id=? and status="processing" and selected_count=0 for update',[$run['id'],$designerId]);if(!$locked){DB::rollBack();return;}DB::exec('update product_import_items set result_status="skipped",error_message=? where import_run_id=? and result_status="ready"',['This legacy item was not selected before processing stopped.',$run['id']]);$counts=$this->productImportCounts((int)$run['id']);$attempted=($counts['imported']??0)+($counts['failed']??0);DB::exec('update product_import_runs set selected_count=?,imported_count=?,failed_count=?,skipped_count=? where id=? and designer_id=?',[$attempted,$counts['imported']??0,$counts['failed']??0,$counts['skipped']??0,$run['id'],$designerId]);DB::commit();}catch(Throwable $e){if(DB::pdo()->inTransaction())DB::rollBack();throw $e;}
    }

    private function reconcileInterruptedImportItems(int $runId): void
    {
        foreach(DB::rows('select i.id,i.product_id,i.normalized_data,s.product_id committed_product from product_import_items i left join product_import_sources s on s.import_item_id=i.id where i.import_run_id=? and i.result_status="processing" and not exists(select 1 from product_import_images x where x.import_item_id=i.id)',[$runId]) as $item){
            if($item['committed_product'])DB::exec('update product_import_items set result_status="imported",product_id=?,error_message=null where id=? and import_run_id=? and result_status="processing"',[$item['committed_product'],$item['id'],$runId]);
            elseif(!$item['product_id'])DB::exec('update product_import_items set result_status="queued" where id=? and import_run_id=? and result_status="processing"',[$item['id'],$runId]);
        }
        $terminal=DB::rows('select i.id,i.normalized_data,s.product_id committed_product from product_import_items i join product_import_sources s on s.import_item_id=i.id where i.import_run_id=? and i.result_status="processing" and exists(select 1 from product_import_images x where x.import_item_id=i.id) and not exists(select 1 from product_import_images x where x.import_item_id=i.id and x.status in ("queued","processing"))',[$runId]);$service=new CsvProductImportService();
        foreach($terminal as $item){$record=json_decode($item['normalized_data'],true)?:[];$warnings=array_column(DB::rows('select warning from product_import_images where import_item_id=? and status="failed" and warning is not null order by sort_order,id',[$item['id']]),'warning');DB::exec('update product_import_items set result_status="imported",product_id=?,warnings=?,error_message=null where id=? and import_run_id=? and result_status="processing"',[$item['committed_product'],$service->json(array_merge((array)($record['warnings']??[]),$warnings)),$item['id'],$runId]);}
    }

    /** Claim and create one draft in the same transaction. A disconnect rolls the claim back to queued. */
    private function createNextImportedDraft(array $run,int $designerId): bool
    {
        $service=new CsvProductImportService();$review=new ProductImportReviewService();
        try{DB::begin();DB::row('select id from product_import_runs where id=? for update',[$run['id']]);if(DB::row('select id from product_import_items where import_run_id=? and result_status="processing" limit 1',[$run['id']])){DB::rollBack();return false;}$item=DB::row('select * from product_import_items where import_run_id=? and result_status="queued" order by id limit 1 for update',[$run['id']]);if(!$item){DB::rollBack();return false;}
            DB::exec('update product_import_items set result_status="processing" where id=? and import_run_id=? and result_status="queued"',[$item['id'],$run['id']]);$record=json_decode($item['normalized_data'],true);$category=$service->categoryId((array)$record['categories']);
            DB::exec('insert into products (designer_id,category_id,title,slug,short_description,description,price,fulfillment_type,commercial_license_enabled,commercial_license_price,pod_allowed,digital_resale_prohibited,ai_disclosure,seo_title,seo_description,status) values (?,?,?,?,?,?,?,?,0,0,0,1,NULL,?,? ,"draft")',[$designerId,$category,$record['title'],$service->uniqueSlug($record['title']),$record['short_description'],$record['description'],$record['price'],'downloadable',$record['seo_title'],$record['seo_description']]);
            $productId=(int)DB::id();$this->syncTags($productId,implode(',',(array)$record['tags']));DB::exec('insert into product_import_sources (designer_id,source_platform,source_key,source_fingerprint,product_id,import_item_id) values (?,?,?,?,?,?)',[$designerId,$run['source_platform'],$record['source_id'],$record['source_fingerprint'],$productId,$item['id']]);
            $requirements=['ai','licenses','fulfillment'];if(!empty($record['price_requires_review']))$requirements[]='price';if(!empty($record['source_type_requires_review']))$requirements[]='source_type';$review->add($productId,$requirements);
            DB::exec('insert into product_batch_items (batch_id,product_id,sort_order,validation_errors) values (?,?,(select count(*)+1 from product_import_items where import_run_id=? and product_id is not null),null)',[$run['batch_id'],$productId,$run['id']]);
            foreach(array_values((array)$record['images']) as $sort=>$url)DB::exec('insert into product_import_images (import_item_id,source_url,sort_order,status) values (?,?,?,"queued")',[$item['id'],$url,$sort]);
            DB::exec('update product_import_items set product_id=?,result_status=? where id=? and import_run_id=? and result_status="processing"',[$productId,empty($record['images'])?'imported':'processing',$item['id'],$run['id']]);DB::commit();return true;
        }catch(Throwable $e){if(DB::pdo()->inTransaction())DB::rollBack();$driverCode=$e instanceof \PDOException?(int)($e->errorInfo[1]??0):0;if($e instanceof \PDOException&&($e->getCode()==='40001'||in_array($driverCode,[1205,1213],true)))return true;error_log('CSV draft creation failed: '.$e->getMessage());if(isset($item))DB::exec('update product_import_items set result_status="failed",error_message=? where id=? and import_run_id=? and result_status="queued"',['This draft could not be created. Ask support to check the CSV import migrations and server error log, then retry the upload.',$item['id'],$run['id']]);return true;}
    }

    /** Lease and process at most one remote image. Other requests cannot share an active lease. */
    private function processNextImportedImage(int $runId,int $itemId): bool
    {
        $token=bin2hex(random_bytes(20));DB::begin();
        try{$job=DB::row('select x.*,i.product_id,i.normalized_data from product_import_images x join product_import_items i on i.id=x.import_item_id where i.import_run_id=? and i.id=? and x.status in ("queued","processing") order by x.id limit 1 for update',[$runId,$itemId]);if(!$job||($job['status']==='processing'&&strtotime((string)$job['claimed_at'])>time()-300)){DB::rollBack();return false;}DB::exec('update product_import_images set status="processing",claim_token=?,claimed_at=now() where id=?',[$token,$job['id']]);DB::commit();}
        catch(Throwable $e){if(DB::pdo()->inTransaction())DB::rollBack();throw $e;}
        $record=json_decode($job['normalized_data'],true);$imageResult=(new RemoteProductImageService())->processUrls([$job['source_url']],function(array $download)use($job,$token,$record){$errors=[];$saved=WatermarkService::applyImportedRemotePreview($download['path'],'product_previews',$errors);if(!$saved)throw new \RuntimeException($errors[0]??'Image could not be watermarked or saved.');try{DB::begin();DB::exec('insert into product_images (product_id,image_path,original_image_path,watermark_status,watermark_error,alt_text,sort_order) values (?,?,?,?,?,?,?)',[$job['product_id'],$saved['image_path'],$saved['original_image_path'],$saved['watermark_status'],$saved['watermark_error'],mb_substr($record['title'],0,240),$job['sort_order']]);$claim=DB::pdo()->prepare('update product_import_images set status="imported",product_image_id=?,claim_token=null where id=? and claim_token=? and status="processing"');$claim->execute([DB::id(),$job['id'],$token]);if($claim->rowCount()!==1)throw new \RuntimeException('Image claim expired safely.');DB::commit();}catch(Throwable $e){if(DB::pdo()->inTransaction())DB::rollBack();$this->deletePreviewPaths($saved['image_path'],$saved['original_image_path']);throw new \RuntimeException('Image could not be attached safely.');}});
        if(!$imageResult['succeeded'])DB::exec('update product_import_images set status="failed",warning=?,claim_token=null where id=? and claim_token=? and status="processing"',[$imageResult['warnings'][0]??'Image could not be imported.',$job['id'],$token]);
        $open=(int)(DB::row('select count(*) c from product_import_images where import_item_id=? and status in ("queued","processing")',[$job['import_item_id']])['c']??0);if(!$open){$warnings=array_column(DB::rows('select warning from product_import_images where import_item_id=? and warning is not null order by sort_order',[$job['import_item_id']]),'warning');DB::exec('update product_import_items set result_status="imported",warnings=? where id=? and result_status="processing"',[(new CsvProductImportService())->json(array_merge((array)$record['warnings'],$warnings)),$job['import_item_id']]);}return true;
    }

    private function productImportActivity(int $runId): string
    {
        $item=DB::row('select id,source_title from product_import_items where import_run_id=? and result_status="processing" order by id limit 1',[$runId]);if(!$item)return 'Preparing the next product…';
        $images=DB::row('select count(*) total,sum(status in ("imported","failed")) finished from product_import_images where import_item_id=?',[$item['id']]);$total=(int)($images['total']??0);$finished=(int)($images['finished']??0);
        return $total?$item['source_title'].' — image '.min($total,$finished+1).' of '.$total:$item['source_title'].' — finishing draft…';
    }

    private function productImportCounts(int $id): array{$counts=[];foreach(DB::rows('select result_status,count(*) c from product_import_items where import_run_id=? group by result_status',[$id])as $row)$counts[$row['result_status']]=(int)$row['c'];return $counts;}
    private function finishProductImport(int $id,int $designerId,array $run): void
    {
        $counts=$this->productImportCounts($id);$imported=$counts['imported']??0;$failed=$counts['failed']??0;$batchId=$run['batch_id']??null;
        if($batchId&&!$imported){DB::exec('delete from product_batches where id=? and designer_id=?',[$batchId,$designerId]);$batchId=null;}
        DB::exec('update product_import_runs set imported_count=?,duplicate_count=?,invalid_count=?,skipped_count=?,failed_count=?,batch_id=?,status=?,completed_at=now(),stored_path=NULL where id=? and designer_id=?',[$imported,$counts['duplicate']??0,$counts['invalid']??0,$counts['skipped']??0,$failed,$batchId,$failed?($imported?'partial':'failed'):'completed',$id,$designerId]);
        (new CsvProductImportService())->removeTemporaryFile($run['stored_path']??null);
    }

    public function productImportSummary($id): void
    {
        $d=$this->requireOnboardingComplete(); $run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']])??H::abort(404);$this->normalizeLegacyProductImport($run,(int)$d['id']);$run=DB::row('select * from product_import_runs where id=? and designer_id=?',[(int)$id,$d['id']]);
        H::view('seller/product_import_summary',['run'=>$run,'items'=>DB::rows('select * from product_import_items where import_run_id=? order by id',[(int)$id])]);
    }

    public function productImportHistory(): void
    {
        $d=$this->requireOnboardingComplete();$runs=DB::rows('select * from product_import_runs where designer_id=? order by created_at desc limit 100',[$d['id']]);foreach($runs as $run)$this->normalizeLegacyProductImport($run,(int)$d['id']);H::view('seller/product_import_history',['runs'=>DB::rows('select * from product_import_runs where designer_id=? order by created_at desc limit 100',[$d['id']])]);
    }

    public function payhipImportTemplate(): void
    {
        $this->requireOnboardingComplete(); header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="creative-moth-payhip-products.csv"'); echo "\xEF\xBB\xBFproduct_key,product_url,title,description,price,tags,sku,product_type,image_url\r\n"; exit;
    }

    private function bulkWizardLicenseMap(array $licenses): array
    {
        $map = [];
        foreach ($licenses as $license) {
            $key = trim((string)($license['license_key'] ?? ''));
            if ($key !== '') {
                $map[$key] = $license;
            }
        }
        return $map;
    }

    private function bulkWizardDefaultValues(): array
    {
        return [
            'title' => '',
            'short_description' => '',
            'description' => '',
            'price' => '5.00',
            'fulfillment_type' => 'downloadable',
            'manual_delivery_instructions' => '',
            'category_id' => null,
            'tags' => '',
            'commercial_license_enabled' => 0,
            'commercial_license_price' => '0.00',
            'pod_allowed' => 0,
            'ai_disclosure' => 'No AI Used',
            'is_hand_drawn' => 0,
            'seo_title' => '',
            'seo_description' => '',
        ];
    }

    private function renderBulkWizardForm(
        array $values,
        array $licenses,
        array $errors,
        string $mode,
        int $step = 0,
        int $total = 0
    ): void {
        H::view('seller/bulk_product_form', [
            'values' => $values,
            'configuredLicenses' => $this->bulkWizardLicenseMap($licenses),
            'licenseTypes' => LicenseService::platformTypes(),
            'cats' => DB::rows('select * from categories order by name'),
            'errors' => $errors,
            'bulkMode' => $mode,
            'step' => $step,
            'total' => $total,
        ]);
    }

    public function bulkProductTemplate(): void
    {
        $d = $this->requireOnboardingComplete();
        H::requireSeller();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['reset'])) {
            unset($_SESSION['bulk_product_wizard']);
        }

        $wizard = $_SESSION['bulk_product_wizard'] ?? [];

        if ($_POST) {
            $values = $this->productValues([]);
            $errors = $this->validateProduct($values);

            if (empty($values['category_id'])) {
                $errors[] = 'Category is required.';
            }

            [$licenses, $licenseErrors] = LicenseService::normalizePosted($values, $_POST);
            $errors = array_merge($errors, $licenseErrors);

            if ($errors) {
                $this->renderBulkWizardForm(
                    $values,
                    $licenses ?: LicenseService::presetLicensesForProductForm((int)$d['id']),
                    $errors,
                    'template'
                );
                return;
            }

            $_SESSION['bulk_product_wizard'] = [
                'template' => $values,
                'licenses' => array_values($licenses),
                'count' => 0,
                'batch_id' => 0,
                'product_ids' => [],
            ];

            H::redirect('/seller/product-bulk/count');
        }

        $values = $wizard['template'] ?? $this->bulkWizardDefaultValues();

        $licenses = $wizard['licenses']
            ?? LicenseService::presetLicensesForProductForm((int)$d['id']);

        $this->renderBulkWizardForm(
            $values,
            $licenses,
            [],
            'template'
        );
    }

    public function bulkProductCount(): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();

        $wizard = $_SESSION['bulk_product_wizard'] ?? null;

        if (!$wizard || empty($wizard['template'])) {
            H::redirect('/seller/product-bulk/template?reset=1');
        }

        $errors = [];

        if ($_POST) {
            $raw = trim((string)($_POST['product_count'] ?? ''));

            if (!ctype_digit($raw)) {
                $errors[] = 'Enter how many products you are creating.';
            } else {
                $count = (int)$raw;

                if ($count < 2 || $count > 50) {
                    $errors[] = 'Bulk upload supports between 2 and 50 products at a time.';
                }
            }

            if (!$errors) {
                $wizard['count'] = $count;
                $wizard['batch_id'] = 0;
                $wizard['product_ids'] = [];
                $wizard['batch_name'] =
                    trim((string)($wizard['template']['title'] ?? 'Bulk Products'))
                    . ' — Bulk Batch';

                $_SESSION['bulk_product_wizard'] = $wizard;

                H::redirect('/seller/product-bulk/item/1');
            }
        }

        H::view('seller/bulk_product_count', [
            'errors' => $errors,
            'count' => (int)($wizard['count'] ?: 5),
            'template' => $wizard['template'],
        ]);
    }

    public function bulkProductItem($step): void
    {
        $d = $this->requireOnboardingComplete();
        H::requireSeller();

        $wizard = $_SESSION['bulk_product_wizard'] ?? null;

        if (
            !$wizard
            || empty($wizard['template'])
            || empty($wizard['count'])
        ) {
            H::redirect('/seller/product-bulk/template?reset=1');
        }

        $step = (int)$step;
        $total = (int)$wizard['count'];

        if ($step < 1 || $step > $total) {
            H::abort(404);
        }

        if (!empty($wizard['product_ids'][$step])) {
            if ($step < $total) {
                H::redirect('/seller/product-bulk/item/' . ($step + 1));
            }

            $batchId = (int)($wizard['batch_id'] ?? 0);
            unset($_SESSION['bulk_product_wizard']);

            if ($batchId > 0) {
                H::redirect('/seller/product-batch/' . $batchId);
            }

            H::redirect('/seller/product-batches');
        }

        $template = $wizard['template'];
        $templateLicenses = $wizard['licenses'] ?? [];
        $values = $template;
        $errors = [];

        if ($_POST) {
            $values = $this->productValues($template);
            $errors = $this->validateProduct($values);

            if (empty($values['category_id'])) {
                $errors[] = 'Category is required.';
            }

            [$postedLicenses, $licenseErrors] =
                LicenseService::normalizePosted($values, $_POST);

            $errors = array_merge($errors, $licenseErrors);

            $this->uploadedPreviewFilesValid($errors);

            $previewNames = array_values(array_filter(
                (array)($_FILES['preview_images']['name'] ?? []),
                static fn($name) => trim((string)$name) !== ''
            ));

            if (!$previewNames) {
                $errors[] = 'Upload at least one preview image before continuing.';
            }

            if (($values['fulfillment_type'] ?? 'downloadable') === 'downloadable') {
                $productFileNames = array_values(array_filter(
                    (array)($_FILES['product_files']['name'] ?? []),
                    static fn($name) => trim((string)$name) !== ''
                ));

                if (!$productFileNames) {
                    $errors[] = 'Upload at least one downloadable product file before continuing.';
                }
            }

            if ($errors) {
                $this->renderBulkWizardForm(
                    $values,
                    $postedLicenses ?: $templateLicenses,
                    $errors,
                    'item',
                    $step,
                    $total
                );
                return;
            }

            $productId = 0;
            $createdPreviewIds = [];
            $createdFileIds = [];

            try {
                $values['slug'] = $this->uniqueProductSlug($values['title']);
                $fileTypes = implode(',', $values['file_types']);

                DB::exec(
                    'insert into products (
                        designer_id,
                        category_id,
                        title,
                        slug,
                        short_description,
                        description,
                        price,
                        fulfillment_type,
                        manual_delivery_instructions,
                        tags_text,
                        file_types,
                        commercial_license_enabled,
                        commercial_license_price,
                        pod_allowed,
                        digital_resale_prohibited,
                        ai_disclosure,
                        is_hand_drawn,
                        extra_protection_watermark,
                        seo_title,
                        seo_description,
                        status
                    ) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $d['id'],
                        $values['category_id'],
                        $values['title'],
                        $values['slug'],
                        $values['short_description'],
                        $values['description'],
                        $values['price'],
                        $values['fulfillment_type'],
                        $values['manual_delivery_instructions'],
                        null,
                        $fileTypes,
                        $values['commercial_license_enabled'],
                        $values['commercial_license_price'],
                        $values['pod_allowed'],
                        1,
                        $values['ai_disclosure'],
                        $values['is_hand_drawn'],
                        $values['extra_protection_watermark'],
                        $values['seo_title'],
                        $values['seo_description'],
                        'draft',
                    ]
                );

                $productId = (int)DB::id();

                $this->syncTags($productId, $values['tags']);

                LicenseService::syncProductLicenses(
                    $productId,
                    $postedLicenses
                );

                $createdPreviewIds =
                    $this->savePreviewImages($productId, $errors);

                if ($errors) {
                    $this->cleanupNewProductAfterFailedSave(
                        $productId,
                        (int)$d['id']
                    );

                    $this->renderBulkWizardForm(
                        $values,
                        $postedLicenses,
                        $errors,
                        'item',
                        $step,
                        $total
                    );
                    return;
                }

                $createdFileIds =
                    $this->saveProductFiles($productId, $errors);

                if ($errors) {
                    $this->cleanupNewProductAfterFailedSave(
                        $productId,
                        (int)$d['id']
                    );

                    $this->renderBulkWizardForm(
                        $values,
                        $postedLicenses,
                        $errors,
                        'item',
                        $step,
                        $total
                    );
                    return;
                }

                $batchId = (int)($wizard['batch_id'] ?? 0);

                if ($batchId <= 0) {
                    DB::exec(
                        'insert into product_batches (designer_id,name) values (?,?)',
                        [
                            $d['id'],
                            mb_substr(
                                (string)$wizard['batch_name'],
                                0,
                                190
                            ),
                        ]
                    );

                    $batchId = (int)DB::id();
                }

                DB::exec(
                    'insert into product_batch_items (
                        batch_id,
                        product_id,
                        sort_order
                    ) values (?,?,?)',
                    [
                        $batchId,
                        $productId,
                        $step,
                    ]
                );

                $wizard['batch_id'] = $batchId;
                $wizard['product_ids'][$step] = $productId;

                $_SESSION['bulk_product_wizard'] = $wizard;

            } catch (Throwable $e) {
                if ($productId > 0) {
                    $this->cleanupNewProductAfterFailedSave(
                        $productId,
                        (int)$d['id']
                    );
                }

                error_log(
                    'Bulk wizard product save failed: '
                    . get_class($e)
                    . ': '
                    . $e->getMessage()
                );

                $errors[] =
                    'This product could not be saved safely. Please try again.';

                $this->renderBulkWizardForm(
                    $values,
                    $postedLicenses ?: $templateLicenses,
                    $errors,
                    'item',
                    $step,
                    $total
                );

                return;
            }

            if ($step < $total) {
                H::redirect(
                    '/seller/product-bulk/item/' . ($step + 1)
                );
            }

            $batchId = (int)$wizard['batch_id'];

            unset($_SESSION['bulk_product_wizard']);

            H::redirect('/seller/product-batch/' . $batchId);
        }

        $this->renderBulkWizardForm(
            $values,
            $templateLicenses,
            [],
            'item',
            $step,
            $total
        );
    }

    public function productBatches(): void
    {
        $d = $this->requireOnboardingComplete();
        H::view('seller/product_batches', ['batches' => DB::rows('select b.*,count(i.id) product_count,sum(p.status="draft") draft_count,sum(p.status="pending_review") submitted_count from product_batches b left join product_batch_items i on i.batch_id=b.id left join products p on p.id=i.product_id where b.designer_id=? group by b.id order by b.updated_at desc', [$d['id']])]);
    }

    public function createProductBatch(): void
    {
        $d = $this->requireOnboardingComplete();
        $name = trim($_POST['name'] ?? '') ?: 'Product batch ' . date('Y-m-d H:i');
        DB::begin();
        try {
            DB::exec('insert into product_batches (designer_id,name) values (?,?)', [$d['id'], mb_substr($name, 0, 190)]);
            $batchId = (int)DB::id();
            $this->addBlankBatchProduct($batchId, (int)$d['id'], 1);
            DB::commit();
            H::redirect('/seller/product-batch/' . $batchId);
        } catch (Throwable $e) {
            DB::rollBack(); H::flash('error', 'The product batch could not be created.'); H::redirect('/seller/product-batches');
        }
    }

    private function addBlankBatchProduct(int $batchId, int $designerId, int $sort): int
    {
        $title = 'Untitled product ' . $sort;
        DB::exec('insert into products (designer_id,title,slug,description,price,ai_disclosure,status) values (?,?,?,?,?,? ,"draft")', [$designerId, $title, $this->uniqueProductSlug($title), '', '5.00', 'No AI Used']);
        $id = (int)DB::id();
        DB::exec('insert into product_batch_items (batch_id,product_id,sort_order) values (?,?,?)', [$batchId, $id, $sort]);
        return $id;
    }

    private function storedBatchErrors(array $p): array
    {
        $v = ['title'=>$p['title'],'description'=>$p['description'],'price'=>$p['price'],'fulfillment_type'=>$p['fulfillment_type'] ?? 'downloadable','manual_delivery_instructions'=>$p['manual_delivery_instructions'] ?? '', 'ai_disclosure'=>$p['ai_disclosure'],'seo_title'=>$p['seo_title'] ?? '', 'seo_description'=>$p['seo_description'] ?? ''];
        $errors = $this->validateProduct($v, (int)$p['id']);
        if (empty($p['category_id'])) $errors[] = 'Category is required.';
        if ((int)$p['image_count'] < 1) $errors[] = 'At least one preview image is required.';
        if (($p['fulfillment_type'] ?? 'downloadable') === 'downloadable' && (int)$p['file_count'] < 1) $errors[] = 'At least one protected downloadable file is required.';
        foreach (DB::rows('select price from product_license_types where product_id=? and is_enabled=1', [$p['id']]) as $license) if ((float)$license['price'] < 0) $errors[] = 'License prices cannot be negative.';
        $errors = array_merge($errors, (new ProductImportReviewService())->errors((int)$p['id']));
        return array_values(array_unique($errors));
    }

    public function productBatch($id): void
    {
        $d = $this->requireOnboardingComplete(); $service = new ProductBatchService();
        $batch = $service->batch((int)$id, (int)$d['id']) ?? H::abort(404);
        $products = $service->products((int)$id, (int)$d['id']);
        foreach ($products as &$p) {
            $p['batch_errors'] = $this->storedBatchErrors($p);
            $submitErrors=json_decode((string)($p['submission_errors']??''),true);
            if(is_array($submitErrors))$p['batch_errors']=array_values(array_unique(array_merge($p['batch_errors'],$submitErrors)));
            DB::exec('update product_batch_items set validation_errors=? where batch_id=? and product_id=?', [$this->storedBatchErrors($p) ? json_encode($this->storedBatchErrors($p)) : null,(int)$id,$p['id']]);
        }
        H::view('seller/product_batch', ['batch'=>$batch,'products'=>$products,'copyFields'=>ProductBatchService::COPY_FIELDS]);
    }

    public function mutateProductBatch($id): void
    {
        $d = $this->requireOnboardingComplete(); $service = new ProductBatchService();
        $batch = $service->batch((int)$id, (int)$d['id']) ?? H::abort(404);
        $action = $_POST['action'] ?? '';

        if ($action === 'delete_batch') {
            $products = $service->products((int)$id, (int)$d['id']);

            try {
                DB::begin();

                foreach ($products as $product) {
                    $productId = (int)$product['id'];
                    $status = (string)($product['status'] ?? '');

                    DB::exec(
                        'delete from product_batch_items where batch_id=? and product_id=?',
                        [(int)$id, $productId]
                    );

                    /*
                     * Draft products created only for this bulk batch are
                     * permanently removed when safe.
                     *
                     * Submitted/published products remain normal products;
                     * only their batch membership is removed.
                     */
                    if (
                        $status === 'draft'
                        && !$this->productHasCompletedOrders($productId)
                    ) {
                        $this->permanentlyDeleteProduct($productId);
                    }
                }

                DB::exec(
                    'delete from product_batches where id=? and designer_id=?',
                    [(int)$id, (int)$d['id']]
                );

                DB::commit();

                H::flash(
                    'success',
                    'Bulk batch deleted. Draft products from this batch were removed; submitted or published products were kept.'
                );
            } catch (Throwable $e) {
                if (DB::pdo()->inTransaction()) {
                    DB::rollBack();
                }

                error_log(
                    'Bulk batch delete failed: '
                    . get_class($e)
                    . ': '
                    . $e->getMessage()
                );

                H::flash(
                    'error',
                    'The bulk batch could not be deleted safely. Please try again.'
                );
            }

            H::redirect('/seller/product-batches');
        } elseif ($action === 'add') {
            $this->addBlankBatchProduct((int)$id, (int)$d['id'], count($service->products((int)$id, (int)$d['id'])) + 1);
            H::flash('success', 'A new independent draft product was added.');
        } elseif ($action === 'copy') {
            $products = $service->products((int)$id, (int)$d['id']);
            if (!$products) H::abort(404);

            $sourceId = (int)($_POST['source_product_id'] ?? ($products[0]['id'] ?? 0));
            $copyFields = (array)($_POST['copy_fields'] ?? []);
            $targetIds = array_map(
                'intval',
                (array)($_POST['target_product_ids'] ?? [])
            );

            $source = null;
            foreach ($products as $candidate) {
                if ((int)$candidate['id'] === $sourceId) {
                    $source = $candidate;
                    break;
                }
            }

            if (!$source) {
                H::abort(404);
            }

            if (
                in_array('licenses', $copyFields, true)
                && in_array(
                    'licenses',
                    (new ProductImportReviewService())->openKeys($sourceId),
                    true
                )
            ) {
                H::flash(
                    'error',
                    'Open the source product, review its Creative Moth licenses, and save it first.'
                );
                H::redirect('/seller/product-batch/' . (int)$id);
            }

            $count = $service->copy(
                (int)$id,
                (int)$d['id'],
                $sourceId,
                $copyFields,
                $targetIds
            );

            if (in_array('licenses', $copyFields, true)) {
                H::flash(
                    'success',
                    'License settings were applied to ' .
                    $count .
                    ' other draft product(s).'
                );
            } else {
                H::flash(
                    'success',
                    'Selected template fields were copied into ' .
                    $count .
                    ' draft product(s). Each product can still be edited independently.'
                );
            }
        } elseif ($action === 'remove') {
            $productId = (int)($_POST['product_id'] ?? 0);
            $p = DB::row('select p.* from products p join product_batch_items i on i.product_id=p.id where i.batch_id=? and p.id=? and p.designer_id=?', [(int)$id,$productId,$d['id']]) ?? H::abort(404);
            if ($p['status'] !== 'draft' || $this->productHasCompletedOrders($productId)) H::abort(403);
            DB::exec('delete from product_batch_items where batch_id=? and product_id=?', [(int)$id,$productId]);
            $this->permanentlyDeleteProduct($productId); H::flash('success', 'Draft product removed from the batch.');
        } elseif (in_array($action, ['submit_selected','submit_all'], true)) {
            $selected = array_map('intval', (array)($_POST['products'] ?? [])); $submitted=0; $invalid=0; $published=0; $review=0;
            foreach ($service->products((int)$id, (int)$d['id']) as $p) {
                if ($p['status'] !== 'draft' || ($action === 'submit_selected' && !in_array((int)$p['id'], $selected, true))) continue;
                $errors = $this->storedBatchErrors($p);
                if ($errors) { DB::exec('update product_batch_items set validation_errors=? where batch_id=? and product_id=?', [json_encode($errors),(int)$id,$p['id']]); $invalid++; continue; }
                try {
                    DB::begin();
                    $confirmRights = in_array((int)$p['id'], array_map('intval', (array)($_POST['ip_rights_confirmation'] ?? [])), true);
                    $result = (new ProductSubmissionService())->submit((int)$p['id'], (int)$d['id'], (int)H::user()['id'], $confirmRights);
                    if (!$result['ok']) { DB::rollBack(); DB::exec('update product_batch_items set submission_errors=? where batch_id=? and product_id=?', [json_encode([$result['error']]),(int)$id,$p['id']]); $invalid++; continue; }
                    DB::exec('update product_batch_items set validation_errors=null,submission_errors=null,submitted_at=now() where batch_id=? and product_id=?', [(int)$id,$p['id']]); DB::commit();
                    ProductPublicationTransitionService::dispatchAfterCommit((int)$p['id'],$result['previous_status']??null,$result['status']);
                    $submitted++; $published += (int)($result['status']==='approved'); $review += (int)($result['status']==='pending_review');
                } catch (Throwable $e) { if (DB::pdo()->inTransaction()) DB::rollBack(); $invalid++; DB::exec('update product_batch_items set submission_errors=? where batch_id=? and product_id=?', [json_encode(['Product could not be submitted safely. Please try again.']),(int)$id,$p['id']]); }
            }
            H::flash($submitted ? 'success' : 'warning', "$submitted valid product(s) submitted: $published published and $review sent for IP review. $invalid product(s) remain drafts with errors.");
        } else H::abort(400);
        DB::exec('update product_batches set updated_at=now() where id=? and designer_id=?', [(int)$id,$d['id']]);
        H::redirect('/seller/product-batch/' . (int)$id);
    }


    public function assistantManageFiles($shopId,$productId): void
    {
        $this->assistantProtectedAction(
            $shopId,$productId,false
        );
    }

    public function assistantDeleteProduct($shopId,$productId): void
    {
        $this->assistantProtectedAction(
            $shopId,$productId,true
        );
    }


    private function assistantRemovalPaths(
        int $productId,
        ?int $fileId=null,
        ?string $kind=null
    ): array {
        $paths=[];

        $add=static function(
            ?string $path,string $base
        ) use (&$paths): void {
            if (!$path) return;

            $real=realpath($path);
            $root=realpath($base);

            if (!$real) return;

            if (!$root || !is_file($real) ||
                !str_starts_with(
                    $real,$root.DIRECTORY_SEPARATOR
                )) {
                throw new \DomainException(
                    'A file is outside its permitted storage directory.'
                );
            }

            $paths[]=$real;
        };

        if ($kind===null || $kind==='delete_image') {
            $rows=DB::rows(
                'SELECT image_path,original_image_path
                 FROM product_images WHERE product_id=?'.
                ($fileId!==null?' AND id=?':''),
                $fileId!==null
                    ?[$productId,$fileId]:[$productId]
            );

            foreach ($rows as $row) {
                if ($row['image_path']) {
                    $add(
                        public_path(ltrim($row['image_path'],'/')),
                        public_path('uploads/product_previews')
                    );
                }

                if ($row['original_image_path']) {
                    $add(
                        app_path('storage/app/private/'.
                            ltrim($row['original_image_path'],'/')),
                        app_path('storage/app/private/product_previews')
                    );
                }
            }
        }

        if ($kind===null || $kind==='delete_file') {
            $rows=DB::rows(
                'SELECT storage_path FROM product_files
                 WHERE product_id=?'.
                ($fileId!==null?' AND id=?':''),
                $fileId!==null
                    ?[$productId,$fileId]:[$productId]
            );

            foreach ($rows as $row) {
                if (!$row['storage_path']) continue;

                $add(
                    app_path('storage/protected_uploads/'.
                        ltrim($row['storage_path'],'/')),
                    app_path('storage/protected_uploads/products')
                );
            }
        }

        return array_values(array_unique($paths));
    }

    private function assistantProtectedAction(
        $shopId,$productId,bool $deleteProduct
    ): void {
        if (!ShopAssistantController::ENABLED) H::abort(404);

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');

        H::requireLogin();
        H::verifyCsrf();

        if (!ctype_digit((string)$shopId) ||
            !ctype_digit((string)$productId) ||
            (int)$shopId<1 || (int)$productId<1) {
            H::abort(404);
        }

        $designerId=(int)$shopId;
        $productId=(int)$productId;
        $actorId=(int)H::user()['id'];

        $policy=new \App\Services\ShopAssistantProductPolicy();

        $permission=$deleteProduct?'delete':'upload';

        if (!$policy->allows(
            $actorId,$designerId,$permission
        )) H::abort(403);

        $base='/dashboard/shop-assistant/'.$designerId;
        $removeAfterCommit=[];

        try {
            if ($_FILES) {
                throw new \DomainException('Unexpected file upload.');
            }

            $policy->validateFields(
                $_POST,
                $deleteProduct
                    ?['_csrf','confirmation']
                    :['_csrf','operation','file_id','image_order']
            );

            DB::begin();

            $owner=DB::row(
                'SELECT id,status FROM designers
                 WHERE id=? FOR UPDATE',
                [$designerId]
            );

            if (!$owner || $owner['status']!=='approved' ||
                !$policy->allows(
                    $actorId,$designerId,$permission
                )) {
                throw new \DomainException('Access is no longer available.');
            }

            $product=DB::row(
                'SELECT id,title,status FROM products
                 WHERE id=? AND designer_id=? FOR UPDATE',
                [$productId,$designerId]
            );

            if (!$product) {
                throw new \DomainException('Product unavailable.');
            }

            $metadata=['title'=>$product['title']];

            if ($deleteProduct) {

                if (($_POST['confirmation']??'')!=='DELETE') {
                    throw new \DomainException(
                        'Deletion confirmation is required.'
                    );
                }

                if (!in_array(
                    $product['status'],
                    ['draft','rejected','archived'],true
                )) {
                    throw new \DomainException(
                        'This product is not eligible for permanent deletion.'
                    );
                }

                if (DB::row(
                    'SELECT id FROM order_items
                     WHERE product_id=? LIMIT 1',
                    [$productId]
                )) {
                    throw new \DomainException(
                        'Products referenced by orders cannot be permanently deleted.'
                    );
                }

                $action='product_delete';

                $removeAfterCommit=
                    $this->assistantRemovalPaths($productId);

                (new IpRiskRepository())
                    ->cleanupProductRecords($productId);

                foreach ([
                    'cart_items','wishlists','product_tags',
                    'product_license_types','product_sales',
                    'product_images','product_files'
                ] as $table) {
                    DB::exec(
                        "DELETE FROM $table WHERE product_id=?",
                        [$productId]
                    );
                }

                DB::exec(
                    'DELETE FROM products
                     WHERE id=? AND designer_id=?',
                    [$productId,$designerId]
                );

            } else {

                if ($product['status']!=='draft') {
                    throw new \DomainException(
                        'Files can only be modified on draft listings.'
                    );
                }

                if ((new ProductImportReviewService())
                    ->openKeys($productId)) {
                    throw new \DomainException(
                        'The shop owner must review this imported listing.'
                    );
                }

                $operation=$_POST['operation']??'';

                if (!in_array($operation,[
                    'delete_image','delete_file',
                    'regenerate_image','reorder_images'
                ],true)) {
                    throw new \DomainException('Invalid file action.');
                }

                $action='product_'.$operation;

                if ($operation==='reorder_images') {
                    $raw=$_POST['image_order']??'';

                    if (!is_string($raw) ||
                        !preg_match(
                            '/^[1-9][0-9]*(,[1-9][0-9]*)*$/D',
                            $raw
                        )) {
                        throw new \DomainException(
                            'Invalid preview image order.'
                        );
                    }

                    $ids=array_map('intval',explode(',',$raw));

                    $existing=array_map(
                        'intval',
                        array_column(
                            DB::rows(
                                'SELECT id FROM product_images
                                 WHERE product_id=? FOR UPDATE',
                                [$productId]
                            ),
                            'id'
                        )
                    );

                    $submitted=$ids;

                    sort($submitted,SORT_NUMERIC);
                    sort($existing,SORT_NUMERIC);

                    if ($submitted!==$existing) {
                        throw new \DomainException(
                            'The preview image list has changed.'
                        );
                    }

                    foreach ($ids as $position=>$imageId) {
                        DB::exec(
                            'UPDATE product_images SET sort_order=?
                             WHERE id=? AND product_id=?',
                            [$position,$imageId,$productId]
                        );
                    }

                    $metadata['image_order']=$ids;

                } else {

                    $raw=$_POST['file_id']??'';

                    if (!is_string($raw) ||
                        !ctype_digit($raw) ||
                        (int)$raw<1) {
                        throw new \DomainException('Invalid file.');
                    }

                    $fileId=(int)$raw;

                    $table=$operation==='delete_file'
                        ?'product_files':'product_images';

                    $file=DB::row(
                        "SELECT id FROM $table
                         WHERE id=? AND product_id=? FOR UPDATE",
                        [$fileId,$productId]
                    );

                    if (!$file) {
                        throw new \DomainException(
                            'File unavailable for this product.'
                        );
                    }

                    if ($operation==='delete_file') {
                        if (DB::row(
                            'SELECT id FROM order_items
                             WHERE product_id=? LIMIT 1',
                            [$productId]
                        )) {
                            throw new \DomainException(
                                'The shop owner must manage downloadable files for products with order history.'
                            );
                        }

                        $removeAfterCommit=
                            $this->assistantRemovalPaths(
                                $productId,$fileId,'delete_file'
                            );

                        DB::exec(
                            'DELETE FROM product_files
                             WHERE id=? AND product_id=?',
                            [$fileId,$productId]
                        );

                    } elseif ($operation==='delete_image') {

                        $removeAfterCommit=
                            $this->assistantRemovalPaths(
                                $productId,$fileId,'delete_image'
                            );

                        DB::exec(
                            'DELETE FROM product_images
                             WHERE id=? AND product_id=?',
                            [$fileId,$productId]
                        );

                        if (DB::row(
                            'SELECT id FROM product_images
                             WHERE id=? AND product_id=?',
                            [$fileId,$productId]
                        )) {
                            throw new \DomainException(
                                'Preview could not be removed.'
                            );
                        }

                    } else {
                        throw new \DomainException(
                            'Upload a replacement preview instead. In-place regeneration is reserved for the shop owner.'
                        );
                    }

                    $metadata['file_id']=$fileId;
                }

                DB::exec(
                    'UPDATE products SET updated_at=NOW()
                     WHERE id=? AND designer_id=?',
                    [$productId,$designerId]
                );
            }

            DB::exec(
                'INSERT INTO shop_assistant_activity_logs
                 (designer_id,actor_user_id,action,
                  entity_type,entity_id,metadata)
                 VALUES (?,?,?,?,?,?)',
                [
                    $designerId,$actorId,$action,
                    'product',$productId,
                    json_encode($metadata,JSON_THROW_ON_ERROR)
                ]
            );

            DB::commit();

            foreach ($removeAfterCommit as $path) {
                if (is_file($path) && !@unlink($path)) {
                    error_log(
                        'Assistant file cleanup requires maintenance.'
                    );
                }
            }

            H::flash('success',
                $deleteProduct
                ?'Product permanently deleted.'
                :'Product files updated.'
            );

        } catch (Throwable $error) {

            if (DB::pdo()->inTransaction()) DB::rollBack();

            error_log(
                'Assistant protected product action: '.
                $error->getMessage()
            );

            H::flash(
                'error',
                $error instanceof \DomainException
                ?$error->getMessage()
                :'The requested action could not be completed safely.'
            );
        }

        H::redirect(
            $deleteProduct
                ?$base.'/products'
                :$base.'/product/'.$productId
        );
    }

    public function assistantDraft($shopId, $productId = null): void
    {
        if (!ShopAssistantController::ENABLED) H::abort(404);

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        H::requireLogin();

        if (!ctype_digit((string)$shopId) || (int)$shopId<1) {
            H::abort(404);
        }

        if ($productId!==null &&
            (!ctype_digit((string)$productId) || (int)$productId<1)) {
            H::abort(404);
        }

        $designerId=(int)$shopId;
        $actorId=(int)H::user()['id'];
        $productId=$productId===null?null:(int)$productId;

        $security=new \App\Services\ShopAssistantService();
        $policy=new \App\Services\ShopAssistantProductPolicy();

        $canCreate=$policy->allows($actorId,$designerId,'create');
        $canEdit=$policy->allows($actorId,$designerId,'edit');
        $canUpload=$policy->allows($actorId,$designerId,'upload');

        if ($productId===null ? !$canCreate : (!$canEdit && !$canUpload)) {
            H::abort(403);
        }

        $shop=DB::row(
            'SELECT id,display_name,store_slug FROM designers
             WHERE id=? AND status="approved"',
            [$designerId]
        ) ?? H::abort(403);

        $product=null;

        if ($productId!==null) {
            $product=DB::row(
                'SELECT id,designer_id,title,short_description,
                        description,category_id,ai_disclosure,
                        is_hand_drawn,seo_title,seo_description,
                        extra_protection_watermark,status
                 FROM products WHERE id=? AND designer_id=?
                 AND status="draft"',
                [$productId,$designerId]
            ) ?? H::abort(404);

            if ((new ProductImportReviewService())->openKeys($productId)) {
                H::abort(409);
            }
        }

        $base='/dashboard/shop-assistant/'.$designerId;
        $categories=$this->productCategoryRows();
        $errors=[];

        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            H::verifyCsrf();

            $operation=$_POST['operation']??'';

            if (!is_string($operation)) H::abort(422);

            $expected=$productId===null?'create':'edit';

            if ($operation!==$expected && $operation!=='upload') {
                H::abort(422);
            }

            if ($operation==='upload' && $productId===null) {
                H::abort(422);
            }

            if (!$policy->allows($actorId,$designerId,$operation)) {
                H::abort(403);
            }

            $createdImages=[];
            $createdFiles=[];

            try {
                DB::begin();

                // Coordinate delegated changes with permission revocation.
                $owner=DB::row(
                    'SELECT id,user_id,status,bio,display_name,
                            store_slug,stripe_connect_account_id,
                            stripe_details_submitted,stripe_payouts_enabled
                     FROM designers WHERE id=? FOR UPDATE',
                    [$designerId]
                );

                if (!$owner || $owner['status']!=='approved' ||
                    !$policy->allows($actorId,$designerId,$operation)) {
                    throw new \DomainException('Access is no longer available.');
                }

                if (empty($this->readiness($owner)['complete'])) {
                    throw new \DomainException(
                        'The shop owner must complete seller onboarding first.'
                    );
                }

                if ($productId!==null) {
                    $locked=DB::row(
                        'SELECT id,status,extra_protection_watermark
                         FROM products
                         WHERE id=? AND designer_id=? FOR UPDATE',
                        [$productId,$designerId]
                    );

                    if (!$locked || $locked['status']!=='draft' ||
                        (new ProductImportReviewService())->openKeys($productId)) {
                        throw new \DomainException(
                            'This listing is no longer eligible for assistant draft editing.'
                        );
                    }
                }

                if ($operation==='upload') {
                    $policy->validateFields(
                        $_POST,['_csrf','operation']
                    );

                    $policy->validateFields(
                        $_FILES,['preview_images','product_files']
                    );

                    foreach ($_FILES as $upload) {
                        if (!is_array($upload)) {
                            throw new \DomainException('Invalid upload.');
                        }

                        foreach ([
                            'name','tmp_name','error','size','type'
                        ] as $key) {
                            if (!isset($upload[$key]) ||
                                !is_array($upload[$key])) {
                                throw new \DomainException(
                                    'Invalid upload structure.'
                                );
                            }

                            foreach ($upload[$key] as $value) {
                                if (!is_scalar($value)) {
                                    throw new \DomainException(
                                        'Invalid nested upload.'
                                    );
                                }
                            }
                        }

                        if (count($upload['name'])>20) {
                            throw new \DomainException(
                                'Upload up to 20 files per submission.'
                            );
                        }

                        foreach ($upload['name'] as $index=>$name) {
                            foreach ([
                                'tmp_name','error','size','type'
                            ] as $key) {
                                if (!array_key_exists(
                                    $index,$upload[$key]
                                )) {
                                    throw new \DomainException(
                                        'Incomplete upload metadata.'
                                    );
                                }
                            }
                        }
                    }

                    $this->uploadedPreviewFilesValid($errors);

                    if ($errors) {
                        throw new \DomainException(implode(' ',$errors));
                    }

                    // Preserve the listing's existing watermark preference.
                    if (!empty($locked['extra_protection_watermark'])) {
                        $_POST['extra_protection_watermark']='1';
                    }

                    $createdImages=$this->savePreviewImages(
                        $productId,$errors
                    );

                    if (!$errors) {
                        $createdFiles=$this->saveProductFiles(
                            $productId,$errors
                        );
                    }

                    if ($errors) {
                        throw new \DomainException(implode(' ',$errors));
                    }

                    if (!$createdImages && !$createdFiles) {
                        throw new \DomainException('Select files to upload.');
                    }

                    DB::exec(
                        'UPDATE products SET updated_at=NOW()
                         WHERE id=? AND designer_id=?',
                        [$productId,$designerId]
                    );

                } else {
                    if ($_FILES) {
                        throw new \DomainException(
                            'Unexpected file upload.'
                        );
                    }

                    $policy->validateFields(
                        $_POST,
                        array_merge(
                            ['_csrf','operation'],
                            $policy->editableFields()
                        )
                    );

                    $read=static function(string $key): string {
                        $value=$_POST[$key]??'';

                        if (!is_string($value)) {
                            throw new \DomainException('Invalid form value.');
                        }

                        return trim($value);
                    };

                    $title=$read('title');
                    $short=$read('short_description');
                    $description=$read('description');
                    $seoTitle=$read('seo_title');
                    $seoDescription=$read('seo_description');
                    $ai=$read('ai_disclosure');
                    $tags=$read('tags');
                    $categoryRaw=$read('category_id');

                    if ($title==='' || mb_strlen($title)>190 ||
                        $description==='') {
                        throw new \DomainException(
                            'A valid product title and full description are required.'
                        );
                    }

                    if (mb_strlen($seoTitle)>70 ||
                        mb_strlen($seoDescription)>170 ||
                        mb_strlen($tags)>4000) {
                        throw new \DomainException(
                            'One or more fields exceed the allowed length.'
                        );
                    }

                    if (!in_array($ai,[
                        'No AI Used','AI Assisted','AI Generated'
                    ],true)) {
                        throw new \DomainException(
                            'Select the correct AI disclosure.'
                        );
                    }

                    $categoryId=null;

                    if ($categoryRaw!=='') {
                        if (!ctype_digit($categoryRaw) ||
                            !in_array(
                                (int)$categoryRaw,
                                array_map('intval',array_column($categories,'id')),
                                true
                            )) {
                            throw new \DomainException(
                                'Choose a valid product category.'
                            );
                        }

                        $categoryId=(int)$categoryRaw;
                    }

                    $handDrawn=isset($_POST['is_hand_drawn'])?1:0;

                    if ($operation==='create') {
                        DB::exec(
                            'INSERT INTO products
                             (designer_id,title,slug,short_description,
                              description,category_id,price,status,
                              fulfillment_type,ai_disclosure,is_hand_drawn,
                              seo_title,seo_description,digital_resale_prohibited)
                             VALUES (?,?,?,?,?,?,NULL,"draft",
                                     "downloadable",?,?,?,?,1)',
                            [
                                $designerId,$title,
                                $this->uniqueProductSlug($title),
                                $short,$description,$categoryId,
                                $ai,$handDrawn,$seoTitle,$seoDescription
                            ]
                        );

                        $productId=(int)DB::id();

                        [$licenses,$licenseErrors]=LicenseService::normalizePosted(
                            [],['license_enabled'=>['personal'=>1]]
                        );

                        if ($licenseErrors) {
                            throw new \DomainException(
                                implode(' ',$licenseErrors)
                            );
                        }

                        LicenseService::syncProductLicenses(
                            $productId,$licenses
                        );

                    } else {
                        DB::exec(
                            'UPDATE products SET title=?,
                             short_description=?,description=?,
                             category_id=?,ai_disclosure=?,
                             is_hand_drawn=?,seo_title=?,
                             seo_description=?,updated_at=NOW()
                             WHERE id=? AND designer_id=?
                             AND status="draft"',
                            [
                                $title,$short,$description,$categoryId,
                                $ai,$handDrawn,$seoTitle,$seoDescription,
                                $productId,$designerId
                            ]
                        );
                    }

                    $this->syncTags($productId,$tags);
                }

                // Use the existing owner-scoped scanner without recording
                // a legal confirmation or publishing the listing.
                (new ProductIpRiskWorkflow())->scanProduct(
                    $productId,(int)$owner['user_id'],false
                );

                DB::exec(
                    'INSERT INTO shop_assistant_activity_logs
                     (designer_id,actor_user_id,action,
                      entity_type,entity_id,metadata)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $designerId,$actorId,'product_'.$operation,
                        'product',$productId,
                        json_encode([
                            'preview_uploads'=>count($createdImages),
                            'file_uploads'=>count($createdFiles)
                        ],JSON_THROW_ON_ERROR)
                    ]
                );

                DB::commit();

                H::flash('success',
                    $operation==='upload'
                    ?'Product files uploaded.'
                    :'Product draft saved.'
                );

                if ($policy->allows($actorId,$designerId,'edit') ||
                    $policy->allows($actorId,$designerId,'upload')) {
                    H::redirect($base.'/product/'.$productId);
                }

                H::redirect($base);

            } catch (Throwable $e) {

                if ($productId!==null &&
                    DB::pdo()->inTransaction()) {

                    $this->cleanupCreatedPreviewImages(
                        $productId,$createdImages
                    );

                    $this->cleanupCreatedProductFiles(
                        $productId,$createdFiles
                    );
                }

                if (DB::pdo()->inTransaction()) DB::rollBack();

                error_log('Assistant draft operation failed: '.$e->getMessage());

                $errors[]=$e instanceof \DomainException
                    ?$e->getMessage()
                    :'The product could not be saved safely.';

                $productId=$product['id']??null;
            }
        }

        $tagText=$product
            ?$this->tagText((int)$product['id'])
            :'';

        $images=$product?DB::rows(
            'SELECT id,image_path,alt_text FROM product_images
             WHERE product_id=? ORDER BY sort_order,id',
            [(int)$product['id']]
        ):[];

        $files=$product?DB::rows(
            'SELECT id,original_name,file_size FROM product_files
             WHERE product_id=? ORDER BY id',
            [(int)$product['id']]
        ):[];

        $meta=[
            'title'=>'Assistant Product Draft',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_product_editor',compact(
            'shop','product','categories','errors',
            'canCreate','canEdit','canUpload',
            'tagText','images','files','base','meta'
        ));
    }

    public function editProduct($id = null)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $p = $id ? DB::row('select * from products where id=? and designer_id=?', [$id, $d['id']]) : null;
        $errors = [];
        if ($id && !$p)
        {
            H::abort(404);

        }
        if ($_POST)
        {
            if (isset($_POST['save_image_order'])) {
                H::verifyCsrf();
                if (!$p) H::abort(404);

                $raw=(string)($_POST['image_order']??'');
                $parts=explode(',',$raw);

                if (!$raw || count($parts)!==count(array_unique($parts))) {
                    H::abort(422);
                }

                foreach ($parts as $part) {
                    if (!preg_match('/^[1-9][0-9]*$/D',$part)) {
                        H::abort(422);
                    }
                }

                $ids=array_map('intval',$parts);

                try {
                    DB::begin();

                    $rows=DB::rows(
                        'select id from product_images where product_id=?
                         order by sort_order,id for update',
                        [(int)$p['id']]
                    );

                    $existing=array_map(
                        'intval',
                        array_column($rows,'id')
                    );

                    $submitted=$ids;
                    sort($submitted,SORT_NUMERIC);
                    sort($existing,SORT_NUMERIC);

                    if ($submitted!==$existing) {
                        DB::rollBack();
                        H::flash(
                            'error',
                            'Image list changed. Refresh and try again.'
                        );
                        H::redirect('/seller/product/'.(int)$p['id']);
                    }

                    foreach ($ids as $position=>$imageId) {
                        DB::exec(
                            'update product_images set sort_order=?
                             where id=? and product_id=?',
                            [$position,$imageId,(int)$p['id']]
                        );
                    }

                    DB::commit();
                    H::flash('success','Preview image order saved.');
                } catch (Throwable $e) {
                    if (DB::pdo()->inTransaction()) DB::rollBack();
                    error_log(
                        'Product image ordering failed: '.$e->getMessage()
                    );
                    H::flash('error','Image order could not be saved.');
                }

                H::redirect('/seller/product/'.(int)$p['id']);
            }

            if (($_POST['delete_image'] ?? ''))
           {
                $this->deletePreviewImage((int) $_POST['delete_image'], (int) $p['id']);
                H::redirect('/seller/product/' . $p['id']);

           }
            if (($_POST['regenerate_image'] ?? ''))
           {
                $this->regeneratePreviewImage((int) $_POST['regenerate_image'], (int) $p['id']);
                H::redirect('/seller/product/' . $p['id']);

           }
            if (($_POST['delete_file'] ?? ''))
           {
                $this->deleteProductFile((int) $_POST['delete_file'], (int) $p['id']);
                H::redirect('/seller/product/' . $p['id']);

            }
            $values = $this->productValues($p ?: []);

            $values['store_section_id']=$values['store_section_id']
                ? (int)$values['store_section_id']
                : null;

            if(
                $values['store_section_id']
                && !DB::row(
                    'select id from store_sections where id=? and designer_id=? limit 1',
                    [$values['store_section_id'],(int)$d['id']]
                )
            ){
                $errors[]='Choose a valid shop section.';
                $values['store_section_id']=null;
            }

            $openImportKeys=$p?(new ProductImportReviewService())->openKeys((int)$p['id']):[];
            if(in_array('price',$openImportKeys,true)&&$values['price']==='')$values['price']=null;
            if(in_array('ai',$openImportKeys,true)&&$values['ai_disclosure']==='')$values['ai_disclosure']=null;
            $errors = $this->validateProduct($values, $p ? (int) $p['id'] : null);
            $scheduleAt=$p['scheduled_publish_at']??null;
            $scheduleZone=$p['publication_timezone']??$d['timezone']??null;
            $publishMode=$_POST['publish_mode']??($scheduleAt?'scheduled':'immediate');
            try {
                if(!in_array($publishMode,['immediate','scheduled','cancel'],true))throw new \DomainException('Choose a valid publication option.');
                if($publishMode==='scheduled'){
                    $scheduleZone=trim((string)($_POST['publication_timezone']??$scheduleZone??''));
                    $scheduleAt=\App\Services\ProductScheduleService::toUtc((string)($_POST['scheduled_local']??''),$scheduleZone);
                } else { $scheduleAt=null; }
            } catch (\DomainException $e) { $errors[]=$e->getMessage(); }
            if(in_array('price',$openImportKeys,true)&&$values['price']===null)$errors=array_values(array_diff($errors,['Base Price must be a valid amount.']));
            if(in_array('ai',$openImportKeys,true)&&$values['ai_disclosure']===null)$errors=array_values(array_diff($errors,['AI Disclosure is required.']));
            [$postedLicenses, $licenseErrors] = LicenseService::normalizePosted($values, $_POST);
            $errors = array_merge($errors, $licenseErrors);
            $this->uploadedPreviewFilesValid($errors);
            if (!$errors && $p && in_array($p['status'], ['pending_review','scheduled','approved','published'], true)) {
                $preRisk = $this->submittedIpRiskPreview((int)$p['id'], $values);
                $wantsReview = ($_POST['action'] ?? 'draft') === 'review';
                $publicationSensitive = $wantsReview || in_array($p['status'], ['approved','scheduled','published'], true);
                if ($publicationSensitive && $preRisk['requires_confirmation'] && empty($_POST['ip_rights_confirmation'])) {
                    $errors[] = 'Please confirm your legal right to sell this design before submitting or saving risk-bearing changes.';
                    $this->renderProductForm($p, $errors, $d, $preRisk);
                    return;
                }
            }
            if (!$errors)
           {
                $createdPreviewIds = [];
                $createdFileIds = [];

                if ($p)
               {
                    $productId = (int)$p['id'];
                    $createdPreviewIds = $this->savePreviewImages($productId, $errors);
                    if ($errors) {
                        $this->cleanupCreatedPreviewImages($productId, $createdPreviewIds);
                        $this->renderProductForm($p, $errors, $d);
                        return;
                    }

                    $createdFileIds = $this->saveProductFiles($productId, $errors);
                    if ($errors) {
                        $this->cleanupCreatedPreviewImages($productId, $createdPreviewIds);
                        $this->cleanupCreatedProductFiles($productId, $createdFileIds);
                        $this->renderProductForm($p, $errors, $d);
                        return;
                    }
                }

                $previousStatus = $p['status'] ?? null;
                $status = $this->productStatusForSave($p, $values);
                // Removing a private schedule on a draft save is not a publication request.
                if($previousStatus==='scheduled'&&$publishMode==='immediate'&&($_POST['action']??'draft')!=='review')$status='draft';
                if($publishMode==='cancel'&&!empty($p['scheduled_publish_at'])&&in_array($p['status'],['draft','pending_review','scheduled'],true))$status='draft';
                $values['slug'] = $p ? (string)$p['slug'] : $this->uniqueProductSlug($values['title']);
                $fileTypes = implode(',', $values['file_types']);
                $ipWorkflow = new ProductIpRiskWorkflow();
                $publicationSensitive = $status === 'pending_review' || ($p && in_array($p['status'], ['approved','scheduled','published'], true));
                $protectionChanged =
                    $p &&
                    (int)($p['extra_protection_watermark'] ?? 0)
                    !== (int)$values['extra_protection_watermark'];

                $protectionPreviewFailures = 0;

                if ($p) {
                    $productId = (int)$p['id'];
                    try {
                        DB::begin();
                        DB::exec( 'update products set title=?,slug=?,short_description=?,description=?,price=?,fulfillment_type=?,manual_delivery_instructions=?,category_id=?,tags_text=null,file_types=?,commercial_license_enabled=?,commercial_license_price=?,pod_allowed=?,digital_resale_prohibited=1,ai_disclosure=?,is_hand_drawn=?,extra_protection_watermark=?,seo_title=?,seo_description=?,status=?,rejection_reason=case when ?="pending_review" then null else rejection_reason end,updated_at=now() where id=?', [ $values['title'], $values['slug'], $values['short_description'], $values['description'], $values['price'], $values['fulfillment_type'], $values['manual_delivery_instructions'], $values['category_id'], $fileTypes, $values['commercial_license_enabled'], $values['commercial_license_price'], $values['pod_allowed'], $values['ai_disclosure'], $values['is_hand_drawn'], $values['extra_protection_watermark'], $values['seo_title'], $values['seo_description'], $status, $status, $p['id'], ] );
                        DB::exec(
                            'update products set store_section_id=? where id=? and designer_id=?',
                            [$values['store_section_id'],$productId,(int)$d['id']]
                        );
                        DB::exec('update products set scheduled_publish_at=?,publication_timezone=?,schedule_error=null,schedule_checked_at=null where id=?',[$scheduleAt,$scheduleZone,$productId]);
                        if($scheduleZone)DB::exec('update designers set timezone=? where id=?',[$scheduleZone,$d['id']]);
                        $this->syncTags($productId, $values['tags']);
                        LicenseService::syncProductLicenses($productId, $postedLicenses);
                        (new ProductImportReviewService())->clearAfterExplicitSave($productId,$this->explicitImportReviewKeys($values));
                        DB::exec('update product_batch_items set submission_errors=null where product_id=?',[$productId]);
                        if($status==='pending_review'&&(new ProductImportReviewService())->errors($productId)){$status='draft';DB::exec('update products set status="draft" where id=? and designer_id=?',[$productId,$d['id']]);}
                        $ipRiskResult = $ipWorkflow->scanProduct($productId, (int)H::user()['id']);
                        if ($ipRiskResult['matches'] && ($publicationSensitive || !empty($_POST['ip_rights_confirmation']))) {
                            if (empty($_POST['ip_rights_confirmation'])) {
                                DB::rollBack();
                                $this->cleanupCreatedPreviewImages($productId, $createdPreviewIds);
                                $this->cleanupCreatedProductFiles($productId, $createdFileIds);
                                $errors[] = 'Please confirm your legal right to sell this design before saving or submitting a flagged product.';
                                $this->renderProductForm($p, $errors, $d, $ipRiskResult);
                                return;
                            }
                            $ipWorkflow->recordConfirmationForScan($productId, (int)H::user()['id'], (int)$ipRiskResult['scan_id']);
                        }
                        $requiresIpReview = !empty($ipRiskResult['matches']) && !in_array($ipRiskResult['state']['review_status'] ?? '', ['approved','published_flagged'], true);
                        if(($scheduleAt||$previousStatus==='scheduled')&&$requiresIpReview&&in_array($status,['approved','scheduled'],true)){$status='pending_review';DB::exec('update products set status=? where id=?',[$status,$productId]);}
                        if ($status === 'pending_review' && !$requiresIpReview) {
                            $status = $scheduleAt?'scheduled':'approved';
                            DB::exec('update products set status=?,rejection_reason=null,updated_at=now() where id=? and designer_id=?', [$status,$productId, $d['id']]);
                        }
                        if($status==='approved'&&$scheduleAt){$status='scheduled';DB::exec('update products set status=? where id=?',[$status,$productId]);}
                        if(($scheduleAt||$previousStatus==='scheduled')&&in_array($status,['approved','scheduled'],true)){
                            $scheduleErrors=(new ProductSubmissionService())->validationErrors(DB::row('select * from products where id=?',[$productId]));
                            if($scheduleErrors){$status='draft';DB::exec('update products set status="draft",schedule_error=? where id=?',[mb_substr(implode(' ',$scheduleErrors),0,1000),$productId]);}
                        }

                        DB::commit();
                    } catch (Throwable $e) {
                        if (DB::pdo()->inTransaction()) {
                            DB::rollBack();
                        }
                        error_log(
                            'Seller product save failed for product ' . $productId .
                            ': ' . get_class($e) .
                            ': ' . $e->getMessage() .
                            ' in ' . $e->getFile() .
                            ':' . $e->getLine()
                        );
                        $this->cleanupCreatedPreviewImages($productId, $createdPreviewIds);
                        $this->cleanupCreatedProductFiles($productId, $createdFileIds);
                        $errors[] = 'Product could not be saved safely. Please try again.';
                        $this->renderProductForm($p, $errors, $d);
                        return;
                    }
                } else {
                    $productId = 0;
                    try {
                        DB::exec( 'insert into products (designer_id,category_id,title,slug,short_description,description,price,fulfillment_type,manual_delivery_instructions,tags_text,file_types,commercial_license_enabled,commercial_license_price,pod_allowed,digital_resale_prohibited,ai_disclosure,is_hand_drawn,extra_protection_watermark,seo_title,seo_description,status) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [ $d['id'], $values['category_id'], $values['title'], $values['slug'], $values['short_description'], $values['description'], $values['price'], $values['fulfillment_type'], $values['manual_delivery_instructions'], null, $fileTypes, $values['commercial_license_enabled'], $values['commercial_license_price'], $values['pod_allowed'], 1, $values['ai_disclosure'], $values['is_hand_drawn'], $values['extra_protection_watermark'], $values['seo_title'], $values['seo_description'], $status, ] );
                        $productId = (int)DB::id();
                    DB::exec(
                        'update products set store_section_id=? where id=? and designer_id=?',
                        [$values['store_section_id'],$productId,(int)$d['id']]
                    );
                        DB::exec('update products set scheduled_publish_at=?,publication_timezone=?,schedule_error=null,schedule_checked_at=null where id=?',[$scheduleAt,$scheduleZone,$productId]);
                        if($scheduleZone)DB::exec('update designers set timezone=? where id=?',[$scheduleZone,$d['id']]);
                        $this->syncTags($productId, $values['tags']);
                        LicenseService::syncProductLicenses($productId, $postedLicenses);
                        $createdPreviewIds = $this->savePreviewImages($productId, $errors);
                        if ($errors) {
                            $this->cleanupNewProductAfterFailedSave($productId, (int)$d['id']);
                            $this->renderProductForm(null, $errors, $d);
                            return;
                        }

                        $createdFileIds = $this->saveProductFiles($productId, $errors);
                        if ($errors) {
                            $this->cleanupNewProductAfterFailedSave($productId, (int)$d['id']);
                            $this->renderProductForm(null, $errors, $d);
                            return;
                        }

                        $ipRiskResult = $ipWorkflow->scanProduct($productId, (int)H::user()['id']);
                        if ($ipRiskResult['matches'] && ($publicationSensitive || !empty($_POST['ip_rights_confirmation']))) {
                            if (empty($_POST['ip_rights_confirmation'])) {
                                $safeStatus = $status === 'pending_review' ? 'draft' : $status;
                                DB::exec('update products set status=?,updated_at=now() where id=? and designer_id=?', [$safeStatus, $productId, $d['id']]);
                                $errors[] = 'Please confirm your legal right to sell this design before submitting a flagged product for review.';
                                H::flash('error', 'Please confirm your legal right to sell this design before submitting a flagged product for review.');
                                H::redirect('/seller/product/' . $productId);
                            }
                            $ipWorkflow->recordConfirmationForScan($productId, (int)H::user()['id'], (int)$ipRiskResult['scan_id']);
                        }
                        $requiresIpReview = !empty($ipRiskResult['matches']) && !in_array($ipRiskResult['state']['review_status'] ?? '', ['approved','published_flagged'], true);
                        if(($scheduleAt||$previousStatus==='scheduled')&&$requiresIpReview&&in_array($status,['approved','scheduled'],true)){$status='pending_review';DB::exec('update products set status=? where id=?',[$status,$productId]);}
                        if ($status === 'pending_review' && !$requiresIpReview) {
                            $status = $scheduleAt?'scheduled':'approved';
                            DB::exec('update products set status=?,rejection_reason=null,updated_at=now() where id=? and designer_id=?', [$status,$productId, $d['id']]);
                        }
                        if(($scheduleAt||$previousStatus==='scheduled')&&in_array($status,['approved','scheduled'],true)){
                            $scheduleErrors=(new ProductSubmissionService())->validationErrors(DB::row('select * from products where id=?',[$productId]));
                            if($scheduleErrors){$status='draft';DB::exec('update products set status="draft",schedule_error=? where id=?',[mb_substr(implode(' ',$scheduleErrors),0,1000),$productId]);}
                        }
                    } catch (Throwable $e) {
                        error_log(
                            'New seller product save failed for product ' . $productId .
                            ': ' . get_class($e) .
                            ': ' . $e->getMessage() .
                            ' in ' . $e->getFile() .
                            ':' . $e->getLine()
                        );
                        if ($productId > 0) {
                            $this->cleanupNewProductAfterFailedSave($productId, (int)$d['id']);
                        }
                        $errors[] = 'Product could not be saved safely. Please try again.';
                        $this->renderProductForm(null, $errors, $d);
                        return;
                    }
                }

                ProductPublicationTransitionService::dispatchAfterCommit((int)$productId,$previousStatus,$status);

                if ($p && $protectionChanged) {
                    $protectionPreviewFailures =
                        $this->regenerateProductProtectionPreviews(
                            (int)$productId,
                            !empty($values['extra_protection_watermark'])
                        );
                }

                $message = $this->flashMessageForProductStatus($status);

                if ($protectionPreviewFailures > 0) {
                    $message .= ' Extra protection was saved, but '
                        . $protectionPreviewFailures
                        . ' preview image(s) could not be regenerated.';
                }

                H::flash(
                    $protectionPreviewFailures > 0
                        ? 'warning'
                        : 'success',
                    $message
                );

                H::redirect('/seller/products');

           }

        }
        $this->renderProductForm($p, $errors, $d);

    }

    private function submittedIpRiskPreview(int $productId, array $values): array
    {
        $repo = new IpRiskRepository();
        $scanner = new IpRiskScanner();
        $tags = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string)$values['tags']))));
        $fileNames = array_column(DB::rows('select original_name from product_files where product_id=? order by original_name', [$productId]), 'original_name');
        foreach (($_FILES['product_files']['name'] ?? []) as $name) {
            if (trim((string)$name) !== '') {
                $fileNames[] = (string)$name;
            }
        }
        $matches = $scanner->scan([
            'title' => $values['title'] ?? '',
            'description' => trim(($values['short_description'] ?? '') . ' ' . ($values['description'] ?? '')),
            'tags' => $tags,
            'seo_title' => $values['seo_title'] ?? '',
            'seo_description' => $values['seo_description'] ?? '',
            'file_names' => $fileNames,
        ], $repo->enabledTermsWithAliases());

        return [
            'state' => null,
            'matches' => $matches,
            'requires_confirmation' => count($matches) > 0,
        ];
    }

    private function productHasCompletedOrders(int $productId): bool
    {
        return (bool) DB::row('select oi.id from order_items oi join orders o on o.id=oi.order_id where oi.product_id=? and o.payment_status in ("paid","partially_refunded") limit 1', [$productId]);
    }

    private function permanentlyDeleteProduct(int $productId): void
    {
        (new IpRiskRepository())->cleanupProductRecords($productId);
        DB::exec('delete from cart_items where product_id=?', [$productId]);
        DB::exec('delete from wishlists where product_id=?', [$productId]);
        DB::exec('delete from product_tags where product_id=?', [$productId]);
        DB::exec('delete from product_license_types where product_id=?', [$productId]);
        $this->cleanupProductUploadRowsAndFiles($productId);
        DB::exec('delete from products where id=?', [$productId]);
    }

    private function duplicateProductTitle(string $title): string
    {
        $suffix = ' Copy';
        $base = trim($title) !== '' ? trim($title) : 'Product';
        $maxBaseLength = 190 - mb_strlen($suffix);
        return rtrim(mb_substr($base, 0, $maxBaseLength)) . $suffix;
    }


    public function toggleStoreFeatured($id): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        H::verifyCsrf();

        $d=$this->d();

        $product=DB::row(
            'select id,title,status,store_featured
             from products
             where id=?
               and designer_id=?
               and status<>"deleted"
             limit 1',
            [(int)$id,(int)$d['id']]
        ) ?? H::abort(404);

        if(!in_array($product['status'],['approved','published'],true)){
            H::flash(
                'error',
                'Only published products can be featured on your storefront.'
            );
            H::redirect('/seller/products');
        }

        $makeFeatured=empty($product['store_featured']);

        if($makeFeatured){
            $featuredCount=(int)(
                DB::row(
                    'select count(*) c
                     from products
                     where designer_id=?
                       and store_featured=1
                       and status in ("approved","published")',
                    [(int)$d['id']]
                )['c']??0
            );

            if($featuredCount>=4){
                H::flash(
                    'error',
                    'You can feature up to 4 products on your storefront. Remove one before featuring another.'
                );
                H::redirect('/seller/products');
            }
        }

        DB::exec(
            'update products
             set store_featured=?,
                 updated_at=now()
             where id=?
               and designer_id=?',
            [$makeFeatured?1:0,(int)$product['id'],(int)$d['id']]
        );

        H::flash(
            'success',
            $makeFeatured
                ? 'Product added to your storefront Featured Products.'
                : 'Product removed from your storefront Featured Products.'
        );

        H::redirect('/seller/products');
    }


    public function duplicateProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $source = DB::row('select * from products where id=? and designer_id=? and status<>"deleted"', [(int)$id, $d['id']]) ?? H::abort(404);
        if(in_array('source_type',(new ProductImportReviewService())->openKeys((int)$source['id']),true)){
            H::flash('error','Review and acknowledge the imported source product type before duplicating this draft.');
            H::redirect('/seller/product/'.(int)$source['id']);
        }
        $copyTitle = $this->duplicateProductTitle((string)$source['title']);
        $slug = $this->uniqueProductSlug($copyTitle);
        try {
            DB::begin();
            DB::exec('insert into products (designer_id,category_id,title,slug,short_description,description,price,fulfillment_type,manual_delivery_instructions,tags_text,file_types,commercial_license_enabled,commercial_license_price,pod_allowed,digital_resale_prohibited,ai_disclosure,is_hand_drawn,seo_title,seo_description,status) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"draft")', [
                $d['id'], $source['category_id'], $copyTitle, $slug, $source['short_description'], $source['description'], $source['price'], $source['fulfillment_type'], $source['manual_delivery_instructions'], null, $source['file_types'], $source['commercial_license_enabled'], $source['commercial_license_price'], $source['pod_allowed'], $source['digital_resale_prohibited'], $source['ai_disclosure'], $source['is_hand_drawn'], $source['seo_title'], $source['seo_description'],
            ]);
            $newId = (int)DB::id();

            DB::exec(
                'update products set slug=? where id=?',
                [$this->uniqueProductSlug('listing-'.$newId), $newId]
            );
            DB::exec(
                'update products set store_section_id=? where id=? and designer_id=?',
                [$source['store_section_id']??null,$newId,(int)$d['id']]
            );
            foreach (DB::rows('select tag_id from product_tags where product_id=?', [(int)$source['id']]) as $tag) {
                DB::exec('insert ignore into product_tags (product_id,tag_id) values (?,?)', [$newId, $tag['tag_id']]);
            }
            foreach (DB::rows('select license_type_id,is_enabled,is_default,price,custom_name,description,sort_order from product_license_types where product_id=?', [(int)$source['id']]) as $license) {
                DB::exec('insert into product_license_types (product_id,license_type_id,is_enabled,is_default,price,custom_name,description,sort_order) values (?,?,?,?,?,?,?,?)', [$newId, $license['license_type_id'], $license['is_enabled'], $license['is_default'], $license['price'], $license['custom_name'], $license['description'], $license['sort_order']]);
            }
            (new ProductImportReviewService())->copyOpen((int)$source['id'],$newId);
            DB::commit();
            H::flash('success', 'Product duplicated as a draft. Preview images and downloadable files were not copied; add or upload files before submitting the copy for review.');
            H::redirect('/seller/product/' . $newId);
        } catch (Throwable $e) {
            DB::rollBack();
            H::flash('error', 'Product could not be duplicated. Please try again.');
            H::redirect('/seller/products');
        }
    }

    public function unpublishProduct($id): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        H::verifyCsrf();

        $d=$this->d();
        $productId=(int)$id;

        $p=DB::row(
            'select id,status from products where id=? and designer_id=?',
            [$productId,(int)$d['id']]
        ) ?? H::abort(404);

        if (!in_array(
            $p['status'],
            ['approved','published','scheduled'],
            true
        )) {
            H::flash(
                'error',
                'Only published or scheduled products can be set to draft.'
            );
            H::redirect('/seller/products');
        }

        DB::exec(
            'update products
             set status="draft",
                 scheduled_publish_at=null,
                 schedule_error=null,
                 schedule_checked_at=null,
                 store_featured=0,
                 updated_at=now()
             where id=? and designer_id=?
               and status in ("approved","published","scheduled")',
            [$productId,(int)$d['id']]
        );

        H::flash(
            'success',
            'Product unpublished and saved as a draft. '
            .'Its images, files, and order history are preserved.'
        );

        H::redirect('/seller/products?status=draft');
    }

    public function archiveProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $productId = (int) $id;
        $p = DB::row('select id,status from products where id=? and designer_id=?', [$productId, $d['id']]) ?? H::abort(404);
        if (($p['status'] ?? '') === 'deleted') {
            H::flash('error', 'Deleted products cannot be archived.');
            H::redirect('/seller/products');
        }
        DB::exec('update products set status="archived",updated_at=now() where id=? and designer_id=?', [$productId, $d['id']]);
        H::flash('success', 'Product archived and hidden from public listings. Historical order records remain available.');
        H::redirect('/seller/products?status=archived');
    }

    public function restoreProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $productId = (int) $id;
        $p = DB::row('select id,status from products where id=? and designer_id=?', [$productId, $d['id']]) ?? H::abort(404);
        if (!in_array($p['status'], ['archived','deleted'], true)) {
            H::flash('error', 'Only archived or deleted products can be restored to draft.');
            H::redirect('/seller/products');
        }
        DB::exec('update products set status="draft",updated_at=now() where id=? and designer_id=? and status in ("archived","deleted")', [$productId, $d['id']]);
        H::flash('success', 'Product restored as a draft. Submit it for review before publishing again.');
        H::redirect('/seller/products?status=draft');
    }

    public function bulkAssignShopSection(): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        H::verifyCsrf();

        $d = $this->d();
        $section = (string)($_POST['section_id'] ?? '');

        if ($section !== '' &&
            !preg_match('/^[1-9][0-9]*$/D', $section)) {
            H::abort(422);
        }

        $sectionId = $section === '' ? null : (int)$section;

        if ($sectionId !== null &&
            !DB::row(
                'select id from store_sections
                 where id=? and designer_id=?',
                [$sectionId, (int)$d['id']]
            )) {
            H::abort(403);
        }

        $rawIds = $_POST['product_ids'] ?? [];
        if (!is_array($rawIds)) H::abort(422);

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn($id) => $id > 0
        )));

        if (!$ids) {
            H::flash('error', 'Select at least one product.');
            H::redirect('/seller/products');
        }

        $updated = 0;
        try {
            DB::begin();
            foreach ($ids as $id) {
                $product = DB::row(
                    'select id from products
                     where id=? and designer_id=? and status<>"deleted"',
                    [$id, (int)$d['id']]
                );
                if (!$product) continue;

                DB::exec(
                    'update products set store_section_id=?
                     where id=? and designer_id=?',
                    [$sectionId, $id, (int)$d['id']]
                );
                $updated++;
            }
            DB::commit();

            H::flash(
                'success',
                $updated.' product(s) assigned to the selected collection.'
            );
        } catch (Throwable $e) {
            if (DB::pdo()->inTransaction()) DB::rollBack();
            error_log('Bulk shop section assignment: '.$e->getMessage());
            H::flash('error', 'Collections could not be updated.');
        }

        H::redirect('/seller/products');
    }

    public function bulkArchiveProducts(): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();

        $d = $this->d();

        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array)($_POST['product_ids'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));

        if (!$ids) {
            H::flash('error', 'Select at least one product to archive.');
            H::redirect('/seller/products');
        }

        $archived = 0;
        $skipped = 0;

        foreach ($ids as $productId) {
            $p = DB::row(
                'select id,status from products where id=? and designer_id=?',
                [$productId, $d['id']]
            );

            if (
                !$p
                || in_array($p['status'], ['archived','deleted'], true)
            ) {
                $skipped++;
                continue;
            }

            DB::exec(
                'update products set status="archived",updated_at=now() where id=? and designer_id=?',
                [$productId, $d['id']]
            );

            $archived++;
        }

        if ($archived > 0 && $skipped > 0) {
            H::flash(
                'warning',
                $archived . ' selected product(s) archived. ' .
                $skipped . ' product(s) were already archived or unavailable.'
            );
        } elseif ($archived > 0) {
            H::flash(
                'success',
                $archived . ' selected product(s) archived and hidden from public listings.'
            );
        } else {
            H::flash(
                'error',
                'None of the selected products could be archived.'
            );
        }

        H::redirect('/seller/products?status=archived');
    }

    public function bulkDeleteProducts(): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();

        $d = $this->d();

        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array)($_POST['product_ids'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));

        if (!$ids) {
            H::flash('error', 'Select at least one product to permanently delete.');
            H::redirect('/seller/products');
        }

        $deleted = 0;
        $skipped = 0;

        foreach ($ids as $productId) {
            $p = DB::row(
                'select id,status from products where id=? and designer_id=?',
                [$productId, $d['id']]
            );

            if (
                !$p
                || $this->productHasCompletedOrders($productId)
                || !in_array(
                    $p['status'],
                    ['draft','rejected','archived','disabled','deleted'],
                    true
                )
            ) {
                $skipped++;
                continue;
            }

            try {
                $this->permanentlyDeleteProduct($productId);
                $deleted++;
            } catch (Throwable $e) {
                $skipped++;
            }
        }

        if ($deleted > 0 && $skipped > 0) {
            H::flash(
                'warning',
                $deleted . ' selected product(s) permanently deleted. ' .
                $skipped . ' product(s) were skipped because they were not eligible for permanent deletion.'
            );
        } elseif ($deleted > 0) {
            H::flash(
                'success',
                $deleted . ' selected product(s) permanently deleted.'
            );
        } else {
            H::flash(
                'error',
                'None of the selected products were eligible for permanent deletion.'
            );
        }

        H::redirect('/seller/products');
    }

    public function deleteProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $productId = (int) $id;
        $p = DB::row('select id,status from products where id=? and designer_id=?', [$productId, $d['id']]) ?? H::abort(404);
        if ($this->productHasCompletedOrders($productId)) {
            DB::exec('update products set status="archived",updated_at=now() where id=? and designer_id=?', [$productId, $d['id']]);
            H::flash('warning', 'This product has completed orders, so it was archived instead of permanently deleted. Buyer, seller, and admin order history remain intact.');
            H::redirect('/seller/products?status=archived');
        }
        if (!in_array($p['status'], ['draft','rejected','archived','disabled','deleted'], true)) {
            H::flash('error', 'Only draft, rejected, disabled, or archived products with no completed orders can be permanently deleted. Archive this product instead.');
            H::redirect('/seller/products');
        }
        $this->permanentlyDeleteProduct($productId);
        H::flash('success', 'Product permanently deleted because it had no completed orders.');
        H::redirect('/seller/products');
    }

    public function submitProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d = $this->d();
        $productId = (int)$id;
        $p = DB::row('select status,fulfillment_type,manual_delivery_instructions from products where id=? and designer_id=?', [$productId, $d['id']]) ?? H::abort(404);
        if (in_array($p['status'], ['archived','deleted'], true)) {
            H::flash('error', 'Archived or deleted products must be restored to draft before they can be submitted.');
            H::redirect('/seller/products?status='.$p['status']);
        }
        if (($p['status'] ?? '') === 'disabled') {
            H::flash('error', 'Disabled products cannot be submitted. Contact an admin if this product should be re-enabled.');
            H::redirect('/seller/products?status=disabled');
        }
        if (($p['fulfillment_type'] ?? 'downloadable') === 'google_drive' && mb_strlen(trim((string)($p['manual_delivery_instructions'] ?? ''))) < 5) {
            H::flash('error','Manual delivery instructions are required before submitting a Google Drive delivery product.');
            H::redirect('/seller/product/'.$productId);
        }

        try {
            DB::begin();
            $result = (new ProductSubmissionService())->submit($productId, (int)$d['id'], (int)H::user()['id'], !empty($_POST['ip_rights_confirmation']));
            if (!$result['ok']) { DB::rollBack(); H::flash('error',(string)($result['error']??'Product could not be submitted.')); H::redirect('/seller/product/'.$productId); }
            $nextStatus = $result['status'];
            DB::commit();
            ProductPublicationTransitionService::dispatchAfterCommit($productId,$result['previous_status']??null,$nextStatus);
        } catch (Throwable $e) {
            if (DB::pdo()->inTransaction()) {
                DB::rollBack();
            }
            H::flash('error','Product could not be submitted safely. Please try again.');
            H::redirect('/seller/product/'.$productId);
        }

        H::flash('success', $nextStatus === 'approved' ? 'Product published.' : ($nextStatus==='scheduled'?'Product scheduled for publication.':'Product flagged and submitted for IP review.'));
        H::redirect('/seller/products');
    }

    public function disableProduct($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        DB::exec( 'update products set status="disabled",updated_at=now() where id=? and designer_id=?', [$id, $this->d()['id']] );
        H::redirect('/seller/products');

    }
    public function sales()
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $designerId = (int)$this->d()['id'];
        H::view('seller/sales', [
            'sales' => DB::rows('select oi.*,o.status order_status,o.payment_status,u.email,sp.payout_status,sp.recovery_reserved_amount,sp.recovery_applied_amount,sp.transfer_amount_after_recovery,sp.stripe_transfer_id,(select co.id from custom_orders co where co.order_item_id=oi.id) custom_order_id from order_items oi join orders o on o.id=oi.order_id join users u on u.id=o.user_id left join seller_payouts sp on sp.order_id=oi.order_id and sp.designer_id=oi.designer_id where oi.designer_id=? and oi.collab_id is null and o.payment_status in ("paid","partially_refunded") order by oi.created_at desc', [$designerId]),
            'collabSales' => DB::rows('select a.*,c.title,o.payment_status,o.created_at,u.email,sp.payout_status,sp.recovery_reserved_amount,sp.recovery_applied_amount,sp.transfer_amount_after_recovery,sp.stripe_transfer_id from collab_order_allocations a join collab_events c on c.id=a.collab_id join orders o on o.id=a.order_id join users u on u.id=o.user_id left join seller_payouts sp on sp.order_id=a.order_id and sp.designer_id=a.designer_id where a.designer_id=? and o.payment_status in ("paid","partially_refunded") order by o.created_at desc', [$designerId]),
        ]);

    }

    public function saleDetail($id)
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $d=$this->d();
        if ($_POST && ($_POST['action'] ?? '') === 'mark_delivered') {
            DB::exec('update order_items oi join orders o on o.id=oi.order_id set oi.manual_delivery_status="delivered", oi.delivered_at=now(), oi.delivery_notes=? where oi.id=? and oi.designer_id=? and oi.fulfillment_type="google_drive" and o.payment_status="paid"', [trim($_POST['delivery_notes'] ?? ''), (int)$id, $d['id']]);
            H::flash('success','Manual delivery item marked delivered.');
            H::redirect('/seller/order-item/'.(int)$id);
        }
        $item=DB::row('select oi.*,o.user_id buyer_id,o.status order_status,o.payment_status,o.created_at order_created,u.email buyer_email,u.name buyer_name,sp.recovery_reserved_amount,sp.recovery_applied_amount,sp.transfer_amount_after_recovery,sp.stripe_transfer_id,(select co.id from custom_orders co where co.order_item_id=oi.id) custom_order_id from order_items oi join orders o on o.id=oi.order_id join users u on u.id=o.user_id left join seller_payouts sp on sp.order_id=oi.order_id and sp.designer_id=oi.designer_id where oi.id=? and oi.designer_id=? and o.payment_status in ("paid","partially_refunded")',[(int)$id,$d['id']]) ?? H::abort(404);
        H::view('seller/order_item',['item'=>$item]);
    }
    public function grandOpening(): void
    {
        $this->requireOnboardingComplete();
        H::requireSeller();

        H::view(
            'seller/grand_opening',
            [
                'pageTitle' => 'Grand Opening',
            ]
        );
    }

    public function referrals()
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        $data = (new \App\Services\ReferralService)->dashboard((int)H::user()['id']);
        $sellerReferrals = array_values(array_filter(
            $data['made'],
            static fn(array $referral): bool =>
                !empty($referral['seller_intent'])
        ));

        $buyerReferrals = array_values(array_filter(
            $data['made'],
            static fn(array $referral): bool =>
                empty($referral['seller_intent']) &&
                ($referral['referral_type'] ?? '') === 'buyer'
        ));

        H::view(
            'seller/referrals',
            [
                'refs' => $sellerReferrals,
                'buyerRefs' => $buyerReferrals,
                'payouts' => $data['payouts'],
                'referralCode' => $data['code'],
                'storeSlug' => (string)(
                    DB::row(
                        'select store_slug
                         from designers
                         where user_id=?
                           and status="approved"
                         limit 1',
                        [(int)H::user()['id']]
                    )['store_slug'] ?? ''
                )
            ]
        );

    }
    public function rank()
    {
        $this->requireOnboardingComplete();
        H::requireSeller();
        H::view('seller/rank', [ 'd' => $this->d(), ]);

    }

    private function sellerCouponRestrictions(int $id): array
    {
        $out = ['product'=>'','category'=>'','collection'=>''];
        foreach (DB::rows('select restrictable_type, group_concat(restrictable_id order by restrictable_id) ids from coupon_restrictions where coupon_id=? group by restrictable_type', [$id]) as $r) $out[$r['restrictable_type']] = $r['ids'];
        return $out;
    }

    private function sellerCouponTargetRestrictions(int $designerId): array
    {
        $mode = (string)($_POST['target_mode'] ?? 'shop');
        $validModes = ['shop','products','collection','category'];
        if (!in_array($mode, $validModes, true)) {
            throw new \InvalidArgumentException('Choose a valid coupon target.');
        }

        if ($mode === 'shop') return [];

        if ($mode === 'collection') {
            $raw = (string)($_POST['collection_id'] ?? '');
            if (!ctype_digit($raw) || (int)$raw < 1) {
                throw new \InvalidArgumentException('Choose a shop collection.');
            }
            $id = (int)$raw;
            if (!DB::row(
                'select id from store_sections where id=? and designer_id=?',
                [$id,$designerId]
            )) {
                throw new \InvalidArgumentException('Invalid shop collection.');
            }
            return [['collection',$id]];
        }

        if ($mode === 'products') {
            $rawIds = $_POST['product_ids'] ?? [];
            if (!is_array($rawIds)) {
                throw new \InvalidArgumentException('Invalid product selection.');
            }
            $ids = [];
            foreach ($rawIds as $raw) {
                if (!is_scalar($raw) ||
                    !ctype_digit((string)$raw) ||
                    (int)$raw < 1) {
                    throw new \InvalidArgumentException('Invalid product selection.');
                }
                $ids[(int)$raw] = (int)$raw;
            }
            if (!$ids) {
                throw new \InvalidArgumentException('Select at least one product.');
            }
            $result = [];
            foreach ($ids as $id) {
                if (!DB::row(
                    'select id from products
                     where id=? and designer_id=? and status<>"deleted"',
                    [$id,$designerId]
                )) {
                    throw new \InvalidArgumentException('Invalid product selection.');
                }
                $result[] = ['product',$id];
            }
            return $result;
        }

        // Legacy marketplace-category restrictions remain editable.
        $raw = trim((string)($_POST['category_ids'] ?? ''));
        $ids = [];
        foreach (preg_split('/\s*,\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $value) {
            if (!ctype_digit($value) || (int)$value < 1) {
                throw new \InvalidArgumentException('Invalid category IDs.');
            }
            $ids[(int)$value] = (int)$value;
        }
        if (!$ids) {
            throw new \InvalidArgumentException('Enter at least one category ID.');
        }
        $result = [];
        foreach ($ids as $id) {
            if (!DB::row(
                'select id from products
                 where category_id=? and designer_id=? limit 1',
                [$id,$designerId]
            )) {
                throw new \InvalidArgumentException('Invalid category ID.');
            }
            $result[] = ['category',$id];
        }
        return $result;
    }

    private function saveSellerRestrictions(int $couponId, array $targets): void
    {
        DB::exec('delete from coupon_restrictions where coupon_id=?', [$couponId]);
        foreach ($targets as [$type,$id]) {
            DB::exec(
                'insert into coupon_restrictions
                 (coupon_id,restrictable_type,restrictable_id)
                 values (?,?,?)',
                [$couponId,$type,$id]
            );
        }
    }

    public function coupons($id = null)
    {
        $d = $this->requireOnboardingComplete();
        $creating = ($id === 'new');
        if ($creating) $id = null;
        $ownedCoupon = $id ? DB::row('select * from coupons where id=? and seller_id=? and scope="seller"', [(int)$id,$d['id']]) : null;
        if ($id && !$ownedCoupon) H::abort(404);
        if ($_POST) {
            H::verifyCsrf();
            $errors = [];
            try {
                $couponTargets = $this->sellerCouponTargetRestrictions((int)$d['id']);
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
                $couponTargets = [];
            }
            $code = \App\Services\CouponService::normalizeCode($_POST['code'] ?? '');
            $type = in_array($_POST['discount_type'] ?? '', ['percent','fixed'], true) ? $_POST['discount_type'] : 'percent';
            $value = (float)($_POST['discount_value'] ?? 0);
            $starts = $_POST['starts_at'] ?: null;
            $ends = $_POST['ends_at'] ?: null;
            $usageLimitRaw = trim((string)($_POST['usage_limit'] ?? ''));
            $perUserLimitRaw = trim((string)($_POST['per_user_limit'] ?? ''));
            $usageLimit = null; $perUserLimit = null;
            if ($code === '') $errors[] = 'Coupon code is required.';
            if ($value <= 0 || ($type === 'percent' && $value > 100)) $errors[] = 'Discount value is invalid.';
            if ($starts && $ends && $ends < $starts) $errors[] = 'End date cannot be before start date.';
            if ($usageLimitRaw !== '' && (!ctype_digit($usageLimitRaw) || (int)$usageLimitRaw < 1)) $errors[] = 'Total usage limit must be blank or a positive integer.'; else $usageLimit = $usageLimitRaw === '' ? null : (int)$usageLimitRaw;
            if ($perUserLimitRaw !== '' && (!ctype_digit($perUserLimitRaw) || (int)$perUserLimitRaw < 1)) $errors[] = 'Per-user usage limit must be blank or a positive integer.'; else $perUserLimit = $perUserLimitRaw === '' ? null : (int)$perUserLimitRaw;
            if ($errors) H::flash('error', implode(' ', $errors));
            else { try { DB::begin();
                if ($id) DB::exec('update coupons set code=?,discount_type=?,discount_value=?,starts_at=?,ends_at=?,is_active=?,min_cart_amount=?,usage_limit=?,per_user_limit=? where id=? and seller_id=? and scope="seller"', [$code,$type,max(0.01,$value),$starts,$ends,isset($_POST['is_active'])?1:0,max(0,(float)($_POST['min_cart_amount'] ?? 0)),$usageLimit,$perUserLimit,(int)$id,$d['id']]);
                else { DB::exec('insert into coupons (code,scope,seller_id,discount_type,discount_value,starts_at,ends_at,is_active,min_cart_amount,usage_limit,per_user_limit,created_by) values (?,"seller",?,?,?,?,?,?,?,?,?,?)', [$code,$d['id'],$type,max(0.01,$value),$starts,$ends,isset($_POST['is_active'])?1:0,max(0,(float)($_POST['min_cart_amount'] ?? 0)),$usageLimit,$perUserLimit,H::user()['id']]); $id=DB::id(); }
                $this->saveSellerRestrictions((int)$id,$couponTargets); DB::commit(); H::flash('success','Coupon saved.'); H::redirect('/seller/coupons');
            } catch (Throwable $e) { DB::rollBack(); H::flash('error','Coupon code already exists or could not be saved.'); } }
        }
        if ($creating || $id) H::view('seller/coupon_form',['coupon'=>$id ? ($ownedCoupon ?: DB::row('select * from coupons where id=? and seller_id=? and scope="seller"',[(int)$id,$d['id']]) ?? H::abort(404)) : [],'restrictions'=>$id ? $this->sellerCouponRestrictions((int)$id) : ['product'=>'','category'=>'','collection'=>''],'couponProducts'=>DB::rows('select id,title,status from products where designer_id=? and status<>"deleted" order by title,id',[(int)$d['id']]),'shopSections'=>$this->shopSectionRows((int)$d['id'])]);
        else H::view('seller/coupons',['coupons'=>DB::rows('select c.*,(select group_concat(concat(restrictable_type,":",restrictable_id) separator ", ") from coupon_restrictions cr where cr.coupon_id=c.id) restriction_summary from coupons c where c.seller_id=? and c.scope="seller" order by c.created_at desc',[$d['id']])]);
    }

}
