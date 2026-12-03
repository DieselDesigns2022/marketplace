<?php

namespace App\Controllers;

use App\Core\Database as DB;
use App\Core\Helpers as H;
use App\Services\ProductSaleService;
use App\Services\ProductScheduleService;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Throwable;

final class ProductSaleController
{
    public function manage($id): void
    {
        H::requireSeller();

        $designer = DB::row(
            'SELECT * FROM designers WHERE user_id=?',
            [(int)H::user()['id']]
        );

        if (!$designer || $designer['status'] !== 'approved') {
            H::abort(403);
        }

        $product = DB::row(
            'SELECT id,title,price,status FROM products
             WHERE id=? AND designer_id=?',
            [(int)$id, (int)$designer['id']]
        );

        if (!$product) {
            H::abort(404);
        }

        $timezone = (string)($designer['timezone'] ?: 'UTC');

        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            $timezone = 'UTC';
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            H::verifyCsrf();

            $action = (string)($_POST['sale_action'] ?? 'save');

            try {
                if ($action === 'disable') {
                    DB::exec(
                        'UPDATE product_sales SET is_active=0
                         WHERE product_id=? AND designer_id=?',
                        [(int)$id, (int)$designer['id']]
                    );
                    H::flash('success', 'Product sale turned off.');
                    H::redirect('/seller/product/'.$id.'/sale');
                    return;
                }

                if ($action !== 'save') {
                    throw new DomainException('Invalid sale action.');
                }

                if ($product['price'] === null || (float)$product['price'] <= 0) {
                    throw new DomainException(
                        'Set a paid base price before creating a sale.'
                    );
                }

                $type = trim((string)($_POST['discount_type'] ?? ''));
                $value = trim((string)($_POST['discount_value'] ?? ''));

                if (!in_array($type, ['percent','fixed'], true)) {
                    throw new DomainException('Choose a discount type.');
                }

                if (!preg_match(
                    '/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D',
                    $value
                )) {
                    throw new DomainException('Enter a valid discount amount.');
                }

                $amountCents = \App\Services\CreditService::parseCents(
                    $value,
                    false
                );

                if ($amountCents < 1) {
                    throw new DomainException('Discount must be positive.');
                }

                if ($type === 'percent' && $amountCents > 10000) {
                    throw new DomainException(
                        'Percentage cannot exceed 100%.'
                    );
                }

                if ($type === 'fixed' &&
                    $amountCents > \App\Services\CreditService::parseCents(
                        (string)$product['price'],
                        false
                    )) {
                    throw new DomainException(
                        'Fixed discount cannot exceed the base price.'
                    );
                }

                ProductSaleService::discountedBaseCents(
                    \App\Services\CreditService::parseCents(
                        (string)$product['price'],
                        false
                    ),
                    $type,
                    $value
                );

                $startMode = (string)($_POST['start_mode'] ?? '');
                $endLocal = (string)($_POST['ends_local'] ?? '');

                $endsAt = ProductScheduleService::toUtc(
                    $endLocal,
                    $timezone
                );

                if ($startMode === 'now') {
                    $startsAt = gmdate('Y-m-d H:i:s');
                } elseif ($startMode === 'scheduled') {
                    $startsAt = ProductScheduleService::toUtc(
                        (string)($_POST['starts_local'] ?? ''),
                        $timezone
                    );
                } else {
                    throw new DomainException('Choose a sale start option.');
                }

                if ($endsAt <= $startsAt) {
                    throw new DomainException(
                        'Sale end must be after its start.'
                    );
                }

                DB::exec(
                    'INSERT INTO product_sales
                     (product_id,designer_id,discount_type,
                      discount_value,starts_at,ends_at,is_active)
                     VALUES (?,?,?,?,?,?,1)
                     ON DUPLICATE KEY UPDATE
                       designer_id=VALUES(designer_id),
                       discount_type=VALUES(discount_type),
                       discount_value=VALUES(discount_value),
                       starts_at=VALUES(starts_at),
                       ends_at=VALUES(ends_at),
                       is_active=1',
                    [
                        (int)$product['id'],
                        (int)$designer['id'],
                        $type,
                        $value,
                        $startsAt,
                        $endsAt
                    ]
                );

                H::flash(
                    'success',
                    'Product sale saved. It will apply during its scheduled dates.'
                );

                H::redirect('/seller/product/'.$id.'/sale');
                return;
            } catch (DomainException $e) {
                H::flash('error', $e->getMessage());
                H::redirect('/seller/product/'.$id.'/sale');
                return;
            } catch (Throwable $e) {
                error_log('Product sale save failed: '.$e->getMessage());
                H::flash('error', 'Product sale could not be saved.');
                H::redirect('/seller/product/'.$id.'/sale');
                return;
            }
        }

        $sale = DB::row(
            'SELECT * FROM product_sales
             WHERE product_id=? AND designer_id=?',
            [(int)$id, (int)$designer['id']]
        );

        H::view('seller/product_sale', [
            'product' => $product,
            'sale' => $sale,
            'timezone' => $timezone
        ]);
    }

    public function assistantManage($shopId,$productId): void
    {
        if (!ShopAssistantController::ENABLED) H::abort(404);

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        H::requireLogin();

        if (!ctype_digit((string)$shopId) ||
            !ctype_digit((string)$productId) ||
            (int)$shopId<1 || (int)$productId<1) {
            H::abort(404);
        }

        $designerId=(int)$shopId;
        $productId=(int)$productId;
        $actorId=(int)H::user()['id'];

        $security=new \App\Services\ShopAssistantService();

        if (!$security->can(
            $actorId,$designerId,'products.sales'
        )) H::abort(403);

        $designer=DB::row(
            'SELECT id,timezone FROM designers
             WHERE id=? AND status="approved"',
            [$designerId]
        ) ?? H::abort(403);

        $product=DB::row(
            'SELECT id,title,price,status FROM products
             WHERE id=? AND designer_id=?
             AND status NOT IN ("deleted","disabled")',
            [$productId,$designerId]
        ) ?? H::abort(404);

        $timezone=(string)($designer['timezone']?:'UTC');

        if (!in_array(
            $timezone,DateTimeZone::listIdentifiers(),true
        )) $timezone='UTC';

        $assistantBase='/dashboard/shop-assistant/'.$designerId;

        $returnUrl=$assistantBase.'/product/'.$productId.'/sale';

        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            H::verifyCsrf();

            try {
                $policy=new \App\Services\ShopAssistantProductPolicy();

                $policy->validateFields(
                    $_POST,
                    [
                        '_csrf','sale_action','discount_type',
                        'discount_value','start_mode',
                        'starts_local','ends_local'
                    ]
                );

                if ($_FILES) {
                    throw new DomainException('Unexpected file upload.');
                }

                foreach ($_POST as $value) {
                    if (!is_string($value)) {
                        throw new DomainException('Invalid sale settings.');
                    }
                }

                $action=$_POST['sale_action']??'';

                if (!in_array($action,['save','disable'],true)) {
                    throw new DomainException('Invalid sale action.');
                }

                DB::begin();

                $locked=DB::row(
                    'SELECT id,status,timezone FROM designers
                     WHERE id=? FOR UPDATE',
                    [$designerId]
                );

                if (!$locked || $locked['status']!=='approved' ||
                    !$security->can(
                        $actorId,$designerId,'products.sales'
                    )) {
                    throw new DomainException('Access is no longer available.');
                }

                $product=DB::row(
                    'SELECT id,title,price,status FROM products
                     WHERE id=? AND designer_id=? FOR UPDATE',
                    [$productId,$designerId]
                );

                if (!$product || in_array(
                    $product['status'],['deleted','disabled'],true
                )) {
                    throw new DomainException('Product unavailable.');
                }

                $metadata=[];

                if ($action==='disable') {

                    DB::exec(
                        'UPDATE product_sales SET is_active=0
                         WHERE product_id=? AND designer_id=?',
                        [$productId,$designerId]
                    );

                } else {

                    if ($product['price']===null ||
                        (float)$product['price']<=0) {
                        throw new DomainException(
                            'Set a paid base price before creating a sale.'
                        );
                    }

                    $type=$_POST['discount_type']??'';
                    $value=$_POST['discount_value']??'';

                    if (!in_array($type,['percent','fixed'],true) ||
                        !preg_match(
                            '/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D',
                            $value
                        )) {
                        throw new DomainException('Invalid discount.');
                    }

                    $cents=\App\Services\CreditService::parseCents(
                        $value,false
                    );

                    $baseCents=\App\Services\CreditService::parseCents(
                        (string)$product['price'],false
                    );

                    if ($cents<1 ||
                        ($type==='percent' && $cents>10000) ||
                        ($type==='fixed' && $cents>$baseCents)) {
                        throw new DomainException(
                            'Discount exceeds the allowed amount.'
                        );
                    }

                    ProductSaleService::discountedBaseCents(
                        $baseCents,$type,$value
                    );

                    $timezone=(string)($locked['timezone']?:'UTC');

                    if (!in_array(
                        $timezone,DateTimeZone::listIdentifiers(),true
                    )) $timezone='UTC';

                    $mode=$_POST['start_mode']??'';

                    if ($mode==='now') {
                        $startsAt=gmdate('Y-m-d H:i:s');
                    } elseif ($mode==='scheduled') {
                        $startsAt=ProductScheduleService::toUtc(
                            $_POST['starts_local']??'',$timezone
                        );
                    } else {
                        throw new DomainException('Choose a sale start option.');
                    }

                    $endsAt=ProductScheduleService::toUtc(
                        $_POST['ends_local']??'',$timezone
                    );

                    if ($endsAt<=$startsAt) {
                        throw new DomainException(
                            'Sale end must be after its start.'
                        );
                    }

                    DB::exec(
                        'INSERT INTO product_sales
                         (product_id,designer_id,discount_type,
                          discount_value,starts_at,ends_at,is_active)
                         VALUES (?,?,?,?,?,?,1)
                         ON DUPLICATE KEY UPDATE
                         discount_type=VALUES(discount_type),
                         discount_value=VALUES(discount_value),
                         starts_at=VALUES(starts_at),
                         ends_at=VALUES(ends_at),is_active=1',
                        [
                            $productId,$designerId,$type,
                            $value,$startsAt,$endsAt
                        ]
                    );

                    $metadata=[
                        'discount_type'=>$type,
                        'discount_value'=>$value,
                        'starts_at'=>$startsAt,
                        'ends_at'=>$endsAt
                    ];
                }

                DB::exec(
                    'INSERT INTO shop_assistant_activity_logs
                     (designer_id,actor_user_id,action,
                      entity_type,entity_id,metadata)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $designerId,$actorId,'product_sale_'.$action,
                        'product',$productId,
                        json_encode($metadata,JSON_THROW_ON_ERROR)
                    ]
                );

                DB::commit();

                H::flash('success',
                    $action==='disable'
                    ?'Product sale turned off.'
                    :'Product sale saved.'
                );

            } catch (Throwable $error) {

                if (DB::pdo()->inTransaction()) DB::rollBack();

                error_log(
                    'Assistant product sale failed: '.
                    $error->getMessage()
                );

                H::flash(
                    'error',
                    $error instanceof DomainException
                    ?$error->getMessage()
                    :'Sale settings could not be saved safely.'
                );
            }

            H::redirect($returnUrl);
        }

        $sale=DB::row(
            'SELECT discount_type,discount_value,
                    starts_at,ends_at,is_active
             FROM product_sales
             WHERE product_id=? AND designer_id=?',
            [$productId,$designerId]
        );

        H::view('seller/product_sale',[
            'product'=>$product,
            'sale'=>$sale,
            'timezone'=>$timezone,
            'assistantBase'=>$assistantBase,
            'meta'=>[
                'title'=>'Assistant Product Sale',
                'robots'=>'noindex,nofollow'
            ]
        ]);
    }


}
