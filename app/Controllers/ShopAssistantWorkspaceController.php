<?php

namespace App\Controllers;

use App\Core\Database as DB;
use App\Core\Helpers as H;
use App\Services\ShopAssistantService;

final class ShopAssistantWorkspaceController
{
    private function authenticate(): int
    {
        if (!ShopAssistantController::ENABLED) {
            H::abort(404);
        }

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        H::requireLogin();

        return (int)H::user()['id'];
    }

    public function index(): void
    {
        $userId = $this->authenticate();

        $shops = (new ShopAssistantService())
            ->assignedShops($userId);

        $pendingInvitations=(new \App\Services\ShopAssistantInvitationService())
            ->pendingInvitations($userId);

        foreach ($pendingInvitations as &$pendingInvitation) {
            $pendingInvitation['permissions']=array_column(
                DB::rows(
                    'SELECT permission_key
                     FROM shop_assistant_permissions
                     WHERE assistant_id=?
                     ORDER BY permission_key',
                    [(int)$pendingInvitation['assistant_id']]
                ),
                'permission_key'
            );
        }

        unset($pendingInvitation);

        $invitationPermissionLabels=ShopAssistantService::PERMISSIONS;

        $meta = [
            'title'=>'My Assigned Shops',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_shops',compact(
            'shops','meta',
            'pendingInvitations',
            'invitationPermissionLabels'
        ));
    }


    public function acceptPending($id): void
    {
        $userId=$this->authenticate();

        H::verifyCsrf();

        if (!ctype_digit((string)$id) ||
            (int)$id<1) {
            H::abort(404);
        }

        try {
            $designerId=(new \App\Services\ShopAssistantInvitationService())
                ->acceptFromAccount($userId,(int)$id);

            H::flash(
                'success',
                'Shop Assistant invitation accepted.'
            );

            H::redirect(
                '/dashboard/shop-assistant/'.$designerId
            );
        } catch (\DomainException $error) {
            H::flash('error',$error->getMessage());
        }

        H::redirect('/dashboard/shop-assistant');
    }

    public function workspace($id): void
    {
        $userId = $this->authenticate();

        if (!ctype_digit((string)$id) || (int)$id<1) {
            H::abort(404);
        }

        $designerId = (int)$id;
        $service = new ShopAssistantService();

        $membership = $service->membership(
            $userId,$designerId
        );

        if (!$membership) {
            H::abort(403);
        }

        $shop = DB::row(
            'SELECT id,display_name,store_slug,avatar_path
             FROM designers
             WHERE id=? AND status=?',
            [$designerId,'approved']
        );

        if (!$shop) H::abort(403);

        $granted = [];

        foreach (ShopAssistantService::PERMISSIONS as $key=>$label) {
            if ($service->can($userId,$designerId,$key)) {
                $granted[$key] = $label;
            }
        }

        $shops = $service->assignedShops($userId);

        $meta = [
            'title'=>'Shop Assistant Workspace',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_workspace',compact(
            'shop','shops','granted','meta'
        ));
    }

    private function authorizedShop(
        $id,
        string $permission
    ): array {
        $userId = $this->authenticate();

        if (!ctype_digit((string)$id) || (int)$id < 1) {
            H::abort(404);
        }

        $designerId = (int)$id;

        (new ShopAssistantService())->requirePermission(
            $userId,
            $designerId,
            $permission
        );

        $shop = DB::row(
            'SELECT id,display_name,store_slug,avatar_path
             FROM designers
             WHERE id=? AND status=? LIMIT 1',
            [$designerId,'approved']
        );

        if (!$shop) H::abort(403);

        return $shop;
    }

    public function products($id): void
    {
        $actorId = $this->authenticate();

        if (!ctype_digit((string)$id) || (int)$id<1) {
            H::abort(404);
        }

        if (!(new ShopAssistantService())->canAccessProducts(
            $actorId,(int)$id
        )) {
            H::abort(403);
        }

        $shop = DB::row(
            'SELECT id,display_name,store_slug,avatar_path
             FROM designers WHERE id=? AND status="approved"',
            [(int)$id]
        ) ?? H::abort(404);
        $designerId = (int)$shop['id'];

        $status = is_string($_GET['status'] ?? null)
            ? $_GET['status'] : 'all';

        $allowed = [
            'all','draft','pending_review','scheduled',
            'approved','published','rejected',
            'disabled','archived'
        ];

        if (!in_array($status,$allowed,true)) {
            $status = 'all';
        }

        $q = is_string($_GET['q'] ?? null)
            ? trim($_GET['q']) : '';

        $q = mb_substr($q,0,120);

        $params = [$designerId];
        $where = ' WHERE p.designer_id=?
                   AND p.status<>"deleted"';

        if ($status !== 'all') {
            $where .= ' AND p.status=?';
            $params[] = $status;
        }

        if ($q !== '') {
            $where .= ' AND (
                LOCATE(?,p.title)>0 OR EXISTS (
                    SELECT 1 FROM product_tags pt
                    JOIN tags t ON t.id=pt.tag_id
                    WHERE pt.product_id=p.id
                    AND LOCATE(?,t.name)>0
                )
            )';

            $params[] = $q;
            $params[] = $q;
        }

        $total = (int)(
            DB::row(
                'SELECT COUNT(*) AS c FROM products p'.$where,
                $params
            )['c'] ?? 0
        );

        $pageSize = 50;
        $pages = max(1,(int)ceil($total/$pageSize));
        $page = max(1,min($pages,(int)($_GET['page'] ?? 1)));
        $offset = ($page-1)*$pageSize;

        $products = DB::rows(
            'SELECT p.id,p.title,p.slug,p.status,p.price,
                    p.updated_at,
                    c.name AS category_name,
                    (SELECT image_path FROM product_images pi
                     WHERE pi.product_id=p.id
                     ORDER BY pi.sort_order,pi.id LIMIT 1
                    ) AS thumbnail
             FROM products p
             LEFT JOIN categories c ON c.id=p.category_id'
             .$where.
             ' ORDER BY p.updated_at DESC,p.id DESC
               LIMIT '.$pageSize.' OFFSET '.$offset,
            $params
        );

        $meta = [
            'title'=>'Assistant Product Listings',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_products',compact(
            'shop','products','status','q',
            'total','page','pages','meta'
        ));
    }


    public function pricing($id,$productId): void
    {
        $shop=$this->authorizedShop($id,'products.pricing');
        $designerId=(int)$shop['id'];
        $actorId=(int)H::user()['id'];

        if (!ctype_digit((string)$productId) ||
            (int)$productId<1) {
            H::abort(404);
        }

        $productId=(int)$productId;

        $product=DB::row(
            'SELECT id,designer_id,title,price,status,
                    commercial_license_enabled,
                    commercial_license_price,pod_allowed
             FROM products WHERE id=? AND designer_id=?
             AND status="draft"',
            [$productId,$designerId]
        ) ?? H::abort(404);

        $review=new \App\Services\ProductImportReviewService();

        if ($review->openKeys($productId)) {
            H::abort(409);
        }

        $base='/dashboard/shop-assistant/'.$designerId;
        $errors=[];

        $types=\App\Services\LicenseService::platformTypes();

        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            H::verifyCsrf();

            try {
                $policy=new \App\Services\ShopAssistantProductPolicy();

                $policy->validateFields(
                    $_POST,
                    ['_csrf','price','license_enabled','license_price']
                );

                if ($_FILES) {
                    throw new \DomainException('Uploads are not permitted here.');
                }

                $price=$_POST['price']??null;

                if (!is_string($price) ||
                    !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D',$price)) {
                    throw new \DomainException(
                        'Enter a valid non-negative product price.'
                    );
                }

                $enabled=$_POST['license_enabled']??[];
                $prices=$_POST['license_price']??[];

                if (!is_array($enabled) || !is_array($prices)) {
                    throw new \DomainException('Invalid license settings.');
                }

                $keys=array_column($types,'license_key');

                foreach ($enabled as $key=>$value) {
                    if (!in_array($key,$keys,true) || $value!=='1') {
                        throw new \DomainException('Invalid license selection.');
                    }
                }

                foreach ($prices as $key=>$value) {
                    if (!in_array($key,$keys,true) ||
                        !is_string($value) ||
                        !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D',$value)) {
                        throw new \DomainException('Invalid license price.');
                    }
                }

                DB::begin();

                $owner=DB::row(
                    'SELECT id,status FROM designers
                     WHERE id=? FOR UPDATE',
                    [$designerId]
                );

                if (!$owner || $owner['status']!=='approved' ||
                    !$policy->allows($actorId,$designerId,'price')) {
                    throw new \DomainException('Access is no longer available.');
                }

                $locked=DB::row(
                    'SELECT id,price,status FROM products
                     WHERE id=? AND designer_id=? FOR UPDATE',
                    [$productId,$designerId]
                );

                if (!$locked || $locked['status']!=='draft' ||
                    $review->openKeys($productId)) {
                    throw new \DomainException(
                        'This product is no longer eligible for assistant pricing.'
                    );
                }

                $oldLicenses=DB::rows(
                    'SELECT plt.description,plt.custom_name,lt.license_key
                     FROM product_license_types plt
                     JOIN license_types lt ON lt.id=plt.license_type_id
                     WHERE plt.product_id=?',
                    [$productId]
                );

                $descriptions=[];
                $customNames=[];

                foreach ($oldLicenses as $old) {
                    $descriptions[$old['license_key']]=
                        (string)($old['description']??'');
                    $customNames[$old['license_key']]=
                        $old['custom_name'];
                }

                [$licenses,$licenseErrors]=
                    \App\Services\LicenseService::normalizePosted(
                        [],
                        [
                            'license_enabled'=>$enabled,
                            'license_price'=>$prices,
                            'license_description'=>$descriptions
                        ]
                    );

                if ($licenseErrors) {
                    throw new \DomainException(
                        implode(' ',$licenseErrors)
                    );
                }

                DB::exec(
                    'UPDATE products SET price=?,
                     commercial_license_enabled=?,
                     commercial_license_price=?,
                     pod_allowed=?,updated_at=NOW()
                     WHERE id=? AND designer_id=? AND status="draft"',
                    [
                        $price,
                        isset($licenses['commercial'])?1:0,
                        $licenses['commercial']['price']??'0.00',
                        isset($licenses['pod'])?1:0,
                        $productId,$designerId
                    ]
                );

                \App\Services\LicenseService::syncProductLicenses(
                    $productId,$licenses
                );

                foreach ($licenses as $key=>$license) {
                    if (isset($customNames[$key])) {
                        DB::exec(
                            'UPDATE product_license_types
                             SET custom_name=?
                             WHERE product_id=? AND license_type_id=?',
                            [
                                $customNames[$key],
                                $productId,
                                $license['license_type_id']
                            ]
                        );
                    }
                }

                DB::exec(
                    'INSERT INTO shop_assistant_activity_logs
                     (designer_id,actor_user_id,action,
                      entity_type,entity_id,metadata)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $designerId,$actorId,'product_pricing',
                        'product',$productId,
                        json_encode([
                            'previous_price'=>$locked['price'],
                            'new_price'=>$price,
                            'enabled_licenses'=>array_keys($licenses)
                        ],JSON_THROW_ON_ERROR)
                    ]
                );

                DB::commit();

            } catch (\Throwable $error) {
                if (DB::pdo()->inTransaction()) DB::rollBack();

                error_log(
                    'Assistant pricing failed: '.$error->getMessage()
                );

                $errors[]=$error instanceof \DomainException
                    ?$error->getMessage()
                    :'Product pricing could not be saved safely.';
            }

            if (!$errors) {
                H::flash('success','Product pricing and licenses updated.');
                H::redirect($base.'/product/'.$productId.'/pricing');
            }
        }

        $licenses=\App\Services\LicenseService::productLicenses($product);
        $selected=array_column($licenses,null,'license_key');

        $meta=[
            'title'=>'Assistant Product Pricing',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_product_pricing',compact(
            'shop','product','types','selected','errors','base','meta'
        ));
    }



    public function publication($id,$productId): void
    {
        $shop=$this->authorizedShop($id,'products.publish');
        $designerId=(int)$shop['id'];
        $actorId=(int)H::user()['id'];

        if (!ctype_digit((string)$productId) ||
            (int)$productId<1) H::abort(404);

        $productId=(int)$productId;
        $base='/dashboard/shop-assistant/'.$designerId;

        $product=DB::row(
            'SELECT id,title,status,scheduled_publish_at,
                    publication_timezone
             FROM products WHERE id=? AND designer_id=?
             AND status IN ("draft","pending_review","rejected",
                            "approved","published","scheduled")',
            [$productId,$designerId]
        ) ?? H::abort(404);

        $errors=[];

        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            H::verifyCsrf();

            try {
                $policy=new \App\Services\ShopAssistantProductPolicy();

                $policy->validateFields(
                    $_POST,
                    ['_csrf','operation','publish_mode',
                     'publication_timezone','scheduled_local']
                );

                if ($_FILES) {
                    throw new \DomainException('Unexpected file upload.');
                }

                $operation=$_POST['operation']??'';

                if (!in_array($operation,['publish','unpublish'],true)) {
                    throw new \DomainException('Invalid publication action.');
                }

                DB::begin();

                $owner=DB::row(
                    'SELECT id,user_id,status,display_name,bio,store_slug,
                            stripe_connect_account_id,
                            stripe_details_submitted,stripe_payouts_enabled
                     FROM designers WHERE id=? FOR UPDATE',
                    [$designerId]
                );

                if (!$owner || $owner['status']!=='approved' ||
                    !$policy->allows($actorId,$designerId,'publish')) {
                    throw new \DomainException('Access is no longer available.');
                }

                $locked=DB::row(
                    'SELECT * FROM products
                     WHERE id=? AND designer_id=? FOR UPDATE',
                    [$productId,$designerId]
                );

                if (!$locked) {
                    throw new \DomainException('Product unavailable.');
                }

                $previous=$locked['status'];

                if ($operation==='unpublish') {
                    if (!in_array(
                        $previous,['approved','published','scheduled'],true
                    )) {
                        throw new \DomainException(
                            'Only published or scheduled products can be unpublished.'
                        );
                    }

                    DB::exec(
                        'UPDATE products SET status="draft",
                         scheduled_publish_at=NULL,
                         schedule_error=NULL,schedule_checked_at=NULL,
                         store_featured=0,updated_at=NOW()
                         WHERE id=? AND designer_id=?',
                        [$productId,$designerId]
                    );

                    $next='draft';

                } else {

                    if (!in_array(
                        $previous,['draft','pending_review','rejected','scheduled'],true
                    )) {
                        throw new \DomainException(
                            'This listing is not eligible for publication.'
                        );
                    }

                    foreach ([
                        'display_name','bio','store_slug',
                        'stripe_connect_account_id',
                        'stripe_details_submitted',
                        'stripe_payouts_enabled'
                    ] as $field) {
                        if (empty($owner[$field])) {
                            throw new \DomainException(
                                'The shop owner must complete seller onboarding.'
                            );
                        }
                    }

                    if ((new \App\Services\ProductImportReviewService())
                        ->openKeys($productId)) {
                        throw new \DomainException(
                            'The shop owner must review this imported listing.'
                        );
                    }

                    if (DB::row(
                        'SELECT id FROM product_images
                         WHERE product_id=?
                         AND (
                             watermark_status IS NULL OR
                             watermark_status<>"watermarked"
                         ) LIMIT 1',
                        [$productId]
                    )) {
                        throw new \DomainException(
                            'The shop owner must resolve incomplete preview protection before publishing.'
                        );
                    }

                    if ($locked['price']===null) {
                        throw new \DomainException(
                            'Set the product price before publishing.'
                        );
                    }

                    $mode=$_POST['publish_mode']??'immediate';

                    if (!in_array($mode,['immediate','scheduled'],true)) {
                        throw new \DomainException(
                            'Invalid publication option.'
                        );
                    }

                    $schedule=null;
                    $zone=null;

                    if ($mode==='scheduled') {
                        $zone=$_POST['publication_timezone']??'';
                        $local=$_POST['scheduled_local']??'';

                        if (!is_string($zone) || !is_string($local)) {
                            throw new \DomainException('Invalid schedule.');
                        }

                        $schedule=\App\Services\ProductScheduleService::toUtc(
                            $local,$zone
                        );
                    }

                    DB::exec(
                        'UPDATE products SET scheduled_publish_at=?,
                         publication_timezone=?,schedule_error=NULL,
                         schedule_checked_at=NULL
                         WHERE id=? AND designer_id=?',
                        [$schedule,$zone,$productId,$designerId]
                    );

                    $workflow=new \App\Services\ProductIpRiskWorkflow();

                    $risk=$workflow->scanProduct(
                        $productId,(int)$owner['user_id'],false
                    );

                    if (!empty($risk['requires_confirmation'])) {
                        throw new \DomainException(
                            'The shop owner must complete the IP rights confirmation.'
                        );
                    }

                    $result=(new \App\Services\ProductSubmissionService())
                        ->submit(
                            $productId,$designerId,
                            (int)$owner['user_id'],false
                        );

                    if (empty($result['ok'])) {
                        throw new \DomainException(
                            (string)($result['error']??'Product submission failed.')
                        );
                    }

                    $next=$result['status'];
                }

                DB::exec(
                    'INSERT INTO shop_assistant_activity_logs
                     (designer_id,actor_user_id,action,
                      entity_type,entity_id,metadata)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $designerId,$actorId,'product_'.$operation,
                        'product',$productId,
                        json_encode([
                            'previous_status'=>$previous,
                            'new_status'=>$next
                        ],JSON_THROW_ON_ERROR)
                    ]
                );

                DB::commit();

            } catch (\Throwable $error) {
                if (DB::pdo()->inTransaction()) DB::rollBack();

                error_log('Assistant publication failed: '.$error->getMessage());

                $errors[]=$error instanceof \DomainException
                    ?$error->getMessage()
                    :'Publication could not be completed safely.';
            }

            if (!$errors) {
                if ($operation==='publish') {
                    try {
                        \App\Services\ProductPublicationTransitionService::
                            dispatchAfterCommit($productId,$previous,$next);
                    } catch (\Throwable $error) {
                        error_log(
                            'Assistant publication notification failed: '.
                            $error->getMessage()
                        );
                    }
                }

                H::flash('success','Product status updated successfully.');
                H::redirect($base.'/product/'.$productId.'/publication');
            }
        }

        $zones=\DateTimeZone::listIdentifiers();

        if (!in_array('UTC',$zones,true)) $zones[]='UTC';

        $meta=[
            'title'=>'Assistant Product Publication',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/assistant_product_publication',compact(
            'shop','product','errors','base','zones','meta'
        ));
    }

    public function productStatus($id,$productId): void
    {
        $actorId=$this->authenticate();

        if (!ctype_digit((string)$id) ||
            !ctype_digit((string)$productId) ||
            (int)$id<1 || (int)$productId<1) {
            H::abort(404);
        }

        H::verifyCsrf();

        $designerId=(int)$id;
        $productId=(int)$productId;
        $operation=$_POST['operation']??'';

        if (!in_array($operation,['archive','restore'],true)) {
            H::abort(422);
        }

        $policy=new \App\Services\ShopAssistantProductPolicy();

        if (!$policy->allows($actorId,$designerId,$operation)) {
            H::abort(403);
        }

        try {
            $policy->validateFields($_POST,['_csrf','operation']);

            if ($_FILES) {
                throw new \DomainException('Unexpected file upload.');
            }

            DB::begin();

            $owner=DB::row(
                'SELECT id,status FROM designers
                 WHERE id=? FOR UPDATE',
                [$designerId]
            );

            if (!$owner || $owner['status']!=='approved' ||
                !$policy->allows($actorId,$designerId,$operation)) {
                throw new \DomainException('Access is no longer available.');
            }

            $product=DB::row(
                'SELECT id,status FROM products
                 WHERE id=? AND designer_id=? FOR UPDATE',
                [$productId,$designerId]
            );

            if (!$product) {
                throw new \DomainException('Product unavailable.');
            }

            $previous=$product['status'];

            if ($operation==='archive') {
                if (in_array($previous,['archived','deleted','disabled'],true)) {
                    throw new \DomainException(
                        'This product cannot be archived.'
                    );
                }

                $next='archived';

            } else {

                if ($previous!=='archived') {
                    throw new \DomainException(
                        'Only archived products can be restored.'
                    );
                }

                $next='draft';
            }

            DB::exec(
                'UPDATE products SET status=?,
                 scheduled_publish_at=NULL,
                 schedule_error=NULL,schedule_checked_at=NULL,
                 store_featured=0,updated_at=NOW()
                 WHERE id=? AND designer_id=?',
                [$next,$productId,$designerId]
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
                        'previous_status'=>$previous,
                        'new_status'=>$next
                    ],JSON_THROW_ON_ERROR)
                ]
            );

            DB::commit();

            H::flash('success',
                $operation==='archive'
                ?'Product archived.'
                :'Product restored as a draft.'
            );

        } catch (\Throwable $error) {
            if (DB::pdo()->inTransaction()) DB::rollBack();

            H::flash('error',
                $error instanceof \DomainException
                ?$error->getMessage()
                :'Product status could not be updated.'
            );
        }

        H::redirect('/dashboard/shop-assistant/'.$designerId.'/products');
    }


}
