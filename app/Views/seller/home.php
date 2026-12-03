<?php
if (isset($d) && !empty($d['id'])):
    $ipWarnings = \App\Core\Database::rows(
        'select w.*,p.title product_title
         from seller_ip_warnings w
         join products p on p.id=w.product_id
         where w.designer_id=?
         order by w.warning_number desc',
        [(int)$d['id']]
    );
    if ($ipWarnings):
        $ipWarningGroups = [];
        foreach ($ipWarnings as $warningRow) {
            $number = (int)$warningRow['warning_number'];
            if (!isset($ipWarningGroups[$number])) {
                $ipWarningGroups[$number] = $warningRow;
                $ipWarningGroups[$number]['products'] = [];
            }
            $ipWarningGroups[$number]['products'][] = $warningRow;
        }
?>
<section class="card" style="border:2px solid #b45309;margin-bottom:1rem;">
    <h2>Official IP Warnings — <?= count($ipWarningGroups) ?></h2>
    <p>
        Using alternate names, spellings, or disguised references
        to bypass protected-content rules is prohibited.
        Further confirmed violations may lead to suspension
        or permanent removal from Creative Moth.
    </p>
    <ul>
        <?php foreach($ipWarningGroups as $w): ?>
        <li>
            <strong>Warning #<?= (int)$w['warning_number'] ?></strong>
            — <?php foreach($w['products'] as $affected): ?>
                <?= \App\Core\Helpers::e($affected['product_title']) ?>
                (#<?= (int)$affected['product_id'] ?>);
                <?php endforeach; ?>
            — <?= \App\Core\Helpers::e($w['issued_at']) ?>
            <p><?= nl2br(\App\Core\Helpers::e($w['reason'])) ?></p>
            <small>
                <?= $w['resolved_at']===null
                    ? 'Product restricted from publication'
                    : 'Restriction cleared; warning remains on record' ?>
            </small>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; endif; ?>

<?php use App\Core\Helpers as H; $stripeLabels=['not_connected'=>'Not connected','onboarding_started'=>'Onboarding started','information_required'=>'Information required','connected'=>'Connected','payout_ready'=>'Payout-ready','payout_issue'=>'Payout issue']; ?>
<header class="dashboard-heading"><div><h1>Seller dashboard</h1><p class="muted">Welcome, <?=H::e($d['display_name'])?>. All figures below are restricted to your store.</p></div><a class="btn" href="/seller/product/new">New product</a></header>
<?php if($stripeState!=='payout_ready'):?><section class="card attention-panel"><h2>Required action</h2><p>Your Stripe status is <strong><?=H::e($stripeLabels[$stripeState])?></strong>. Complete the outstanding payout step.</p><a class="btn" href="/seller/stripe">Review Stripe status</a></section><?php endif;?>
<?php if((int)($stats['payout_issues']??0)>0):?><section class="card attention-panel"><h2>Payout issue</h2><p><?=number_format((int)$stats['payout_issues'])?> seller payout<?=((int)$stats['payout_issues']===1?'':'s')?> require attention.</p><a class="btn" href="/seller/stripe">Resolve payout issues</a></section><?php endif;?>
<section><h2>Setup Checklist &amp; Readiness</h2><div class="dashboard-grid"><?php foreach([['Store profile',$readiness['profile'],'/seller/store'],['Store URL',$readiness['store'],'/seller/store'],['Stripe and payouts',$readiness['stripe'],'/seller/stripe'],['First product',$readiness['products'],'/seller/product/new']] as [$label,$done,$url]):?><a class="card" href="<?=$url?>"><span class="status-badge <?=$done?'ok':'warning'?>"><?=$done?'Complete':'Action needed'?></span><strong><?=H::e($label)?></strong></a><?php endforeach;?></div></section>
<div class="dashboard-columns"><section class="card"><h2>Stripe &amp; Payout Status</h2><p><span class="status-badge <?=$stripeState==='payout_ready'?'ok':'warning'?>"><?=H::e($stripeLabels[$stripeState])?></span></p><a href="/seller/stripe">View payout setup</a></section><section class="card"><h2>Tax Status</h2><p><span class="status-badge ok">No seller action required</span></p><p>Creative Moth handles marketplace tax through Stripe Tax.</p></section></div>
<section><h2>Products</h2><div class="dashboard-grid"><?php foreach([['Total',$stats['total_products']??0,''],['Draft',$stats['draft_products']??0,'draft'],['Pending review',$stats['pending_products']??0,'pending_review'],['Scheduled',$stats['scheduled_products']??0,'scheduled'],['Approved / published',$stats['published_products']??0,'approved'],['Rejected',$stats['rejected_products']??0,'rejected'],['Archived',$stats['archived_products']??0,'archived'],['Flagged / IP-risk',$stats['flagged_products']??0,'']] as [$label,$value,$filter]):?><a class="card" href="/seller/products<?=$filter?'?status='.$filter:''?>"><strong><?=number_format((int)$value)?></strong><span><?=H::e($label)?></span></a><?php endforeach;?></div></section>
<section><h2>Sales, Earnings &amp; Payouts</h2><div class="dashboard-grid"><?php foreach([['Completed sales',$stats['sales_count']??0,'count'],['Gross sales',$stats['gross_sales']??0,'money'],['Seller earnings',$stats['seller_earnings']??0,'money'],['Pending payouts',$stats['pending_payouts']??0,'money'],['Cash transferred',$stats['transferred_payouts']??0,'money'],['Payout issues',$stats['payout_issues']??0,'count'],['Refund adjustments',$stats['refund_adjustments']??0,'money']] as [$label,$value,$format]):?><div class="card"><strong><?=$format==='count'?number_format((int)$value):H::money($value)?></strong><span><?=H::e($label)?></span></div><?php endforeach;?></div><?php if(!empty($stats['legacy_transfer_amounts_unavailable'])):?><p class="muted"><?=number_format((int)$stats['legacy_transfer_amounts_unavailable'])?> legacy completed transfer amount(s) were not separately snapshotted and are excluded from Cash transferred.</p><?php endif;?></section>
<div class="dashboard-columns"><section><div class="dashboard-heading"><h2>Recent Orders</h2><a href="/seller/sales">All sales</a></div><?php if(!$recentOrders):?><div class="card empty-state">No paid seller orders yet.</div><?php else:?><div class="responsive-table"><table><thead><tr><th>Order</th><th>Product</th><th>Gross</th><th>You earned</th><th>Status</th></tr></thead><tbody><?php foreach($recentOrders as $order):?><tr><td><a href="/seller/order-item/<?=(int)$order['id']?>">#<?=(int)$order['order_id']?></a></td><td><?=H::e($order['product_title']??'Purchased product')?></td><td><?=H::money($order['total_price'])?></td><td><?=H::money($order['seller_payout_amount'])?></td><td><?=H::e(str_replace('_',' ',$order['seller_payout_status']))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><section><div class="dashboard-heading"><h2>Notifications <span class="badge"><?=$unreadCount?></span></h2><a href="/notifications">All notifications</a></div><?php if(!$notifications):?><div class="card empty-state">You're all caught up.</div><?php else:?><?php foreach($notifications as $notification):?><article class="card notification <?=empty($notification['read_at'])?'unread':''?>"><strong><?=H::e($notification['title'])?></strong><p><?=H::e($notification['message'])?></p></article><?php endforeach;?><?php endif;?></section></div>
<section class="card"><h2>Creator Rank</h2><p><span class="badge rank"><?=H::e($d['creator_rank'])?></span> — <?=number_format((int)$d['qualifying_sales_count'])?> qualifying sales</p><a href="/seller/rank">View rank progress</a></section>
<section><h2>Quick Actions</h2>
<?php if(\App\Controllers\ShopAssistantController::ENABLED): ?>
<a class="btn" href="/seller/shop-assistants">Shop Assistants</a>
<?php endif; ?>
<div class="quick-actions"><a class="btn" href="/seller/product/new">New product</a><a href="/seller/products">Products</a><a href="/seller/collabs">My Collabs</a><a href="/seller/collabs/find">Find Collabs</a><a href="/seller/sales">Sales / orders</a><a href="/seller/stripe">Payouts &amp; Stripe status</a><a href="/seller/coupons">Coupons</a><a href="/seller/promos">Promotions / Ads</a><a href="/seller/store">Store &amp; license presets</a><a href="/store/<?=H::e($d['store_slug'])?>">Public store</a><a href="/notifications">Notifications</a><a href="/seller/receipt-settings">Receipt settings</a></div></section>
