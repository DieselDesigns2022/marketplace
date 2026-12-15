<?php

use App\Core\Helpers as H;

$role = H::user()['role'] ?? '';
$hasSeller = H::hasApprovedDesigner((int) (H::user()['id'] ?? 0));
$hasAdmin = $role === 'admin';

$dashboardNavHasAssistant = false;
$dashboardNavIsAssistantPath =
    $path === '/dashboard/shop-assistant' ||
    str_starts_with($path, '/dashboard/shop-assistant/') ||
    str_starts_with($path, '/dashboard/shop-assistant-invite/');

if (\App\Controllers\ShopAssistantController::ENABLED) {
    $dashboardNavUserId = (int)(H::user()['id'] ?? 0);

    if ($dashboardNavUserId > 0) {
        $dashboardNavAssistantShops =
            (new \App\Services\ShopAssistantService())
                ->assignedShops($dashboardNavUserId);

        $dashboardNavPendingInvitations =
            (new \App\Services\ShopAssistantInvitationService())
                ->pendingInvitations($dashboardNavUserId);

        $dashboardNavHasAssistant =
            !empty($dashboardNavAssistantShops) ||
            !empty($dashboardNavPendingInvitations);
    }
}


$area = str_starts_with($path, '/buyer/messages')
    ? 'buyer'
    : (
        ($path === '/notifications' || $path === '/account')
            ? (
                $role === 'admin'
                    ? 'admin'
                    : ($role === 'designer' ? 'seller' : 'buyer')
            )
            : (
                str_starts_with($path, '/admin')
                    ? 'admin'
                    : (
                        str_starts_with($path, '/seller')
                            ? 'seller'
                            : 'buyer'
                    )
            )
    );

if (\App\Controllers\ShopAssistantController::ENABLED &&
    $dashboardNavIsAssistantPath) {
    $area = 'assistant';
}

$isActive = static function(array $matches) use ($path): bool {
    foreach ($matches as $match) {
        if (
            $path === $match ||
            (
                str_ends_with($match, '/') &&
                str_starts_with($path, $match)
            )
        ) {
            return true;
        }
    }

    return false;
};

$groups = [];

if ($area === 'buyer') {

    $groups = [
        'Overview' => [
            ['/dashboard', 'Overview', ['/dashboard']],
            [
                '/dashboard/passport',
                'Grand Opening Passport',
                ['/dashboard/passport']
            ],
            ['/dashboard/reviews', 'My Reviews', ['/dashboard/reviews', '/dashboard/reviews/']],
            [
                '/buyer/messages',
                'Messages',
                ['/buyer/messages', '/buyer/messages/']
            ],
        ],

        'Orders & Files' => [
            [
                '/buyer/custom-orders',
                'Custom Designs',
                ['/buyer/custom-orders', '/buyer/custom-orders/']
            ],
            [
                '/dashboard/purchases',
                'Purchases',
                ['/dashboard/purchases', '/dashboard/order/']
            ],
            [
                '/dashboard/downloads',
                'Downloads',
                ['/dashboard/downloads']
            ],
        ],

        'Discover' => [
            [
                '/dashboard/wishlist',
                'Wishlist',
                ['/dashboard/wishlist']
            ],
            [
                '/dashboard/following',
                'Following',
                ['/dashboard/following']
            ],
            [
                '/dashboard/referrals',
                'Referrals',
                ['/dashboard/referrals']
            ],
        ],

        'Account' => [
            ['/account', 'Account', ['/account']],
            [
                '/notifications',
                'Notifications',
                ['/notifications']
            ],
            ['/feedback', 'Feedback / Suggestions', ['/feedback']],
        ],
    ];

} elseif (
    $area === 'seller' &&
    $hasSeller
) {

    $groups = [
        'Overview' => [
            ['/seller', 'Seller Overview', ['/seller']],
            ['/seller/analytics', 'Analytics', ['/seller/analytics', '/seller/analytics.csv']],
            ['/seller/followers', 'Followers & Favorites', ['/seller/followers']],
            [
                '/seller/onboarding',
                'Readiness',
                ['/seller/onboarding']
            ],
            ['/seller/rank', 'Rank', ['/seller/rank']],
        ],

        'Listings' => [
            [
                '/seller/products',
                'Products',
                ['/seller/products', '/seller/product/']
            ],
            [
                '/seller/custom-designs',
                'Custom Designs',
                ['/seller/custom-designs', '/seller/custom-designs/']
            ],
            [
                '/seller/collabs',
                'My Collabs',
                ['/seller/collabs', '/seller/collabs/']
            ],
            [
                '/seller/collabs/find',
                'Find Collabs',
                ['/seller/collabs/find']
            ],
            [
                '/seller/coupons',
                'Coupons',
                ['/seller/coupons']
            ],
        ],

        'Orders' => [
            ['/seller/reviews', 'Reviews', ['/seller/reviews']],
            [
                '/seller/sales',
                'Sales / Orders',
                ['/seller/sales', '/seller/order-item/']
            ],
            [
                '/seller/custom-orders',
                'Custom Orders',
                ['/seller/custom-orders', '/seller/custom-orders/']
            ],
            [
                '/seller/messages',
                'Messages',
                ['/seller/messages', '/seller/messages/']
            ],
            [
                '/seller/receipt-settings',
                'Receipts',
                ['/seller/receipt-settings']
            ],
        ],

        'Promotions / Ads' => [
            [
                '/seller/promos',
                'Manage Promotions',
                ['/seller/promos']
            ],
            ['/seller/social-publishing', 'Social Publishing', ['/seller/social-publishing', '/seller/social/']],
        ],

        'Business' => [
            [
                '/seller/store',
                'Store & Licenses',
                ['/seller/store']
            ],
            [
                '/seller/stripe',
                'Payouts / Stripe',
                ['/seller/stripe']
            ],
            [
                '/seller/referrals',
                'Referrals',
                ['/seller/referrals']
            ],
            ['/account', 'Account', ['/account']],
            [
                '/notifications',
                'Notifications',
                ['/notifications']
            ],
            ['/feedback', 'Feedback / Suggestions', ['/feedback']],
        ],
    ];

} elseif ($area === 'admin' && $role === 'admin') {

    $groups = [
        'Overview' => [
            ['/admin', 'Admin Overview', ['/admin']],
            ['/admin/analytics', 'Analytics / Reports', ['/admin/analytics', '/admin/analytics.csv']],
            [
                '/admin/homepage',
                'Homepage',
                ['/admin/homepage']
            ],
            ['/admin/ads', 'Promotions', ['/admin/ads']],
            ['/admin/social-publishing', 'Social Publishing', ['/admin/social-publishing']],
            ['/admin/promo-library', 'Promo Graphics', ['/admin/promo-library', '/admin/promo-library/']],
            [
                '/admin/waitlist',
                'Waitlist',
                ['/admin/waitlist']
            ],
        ],

        'Marketplace' => [
            ['/admin/final-giveaway', 'Grand Prize Wheel', ['/admin/final-giveaway']],
            ['/admin/referral-giveaway', 'Referral Giveaway', ['/admin/referral-giveaway']],
            ['/admin/social-content', 'Social Content', ['/admin/social-content']],
            [
                '/admin/orders',
                'Orders',
                ['/admin/orders', '/admin/order/']
            ],
            [
                '/admin/custom-orders',
                'Custom Orders',
                ['/admin/custom-orders', '/admin/custom-orders/']
            ],
            [
                '/admin/products',
                'Products',
                ['/admin/products', '/admin/products/']
            ],
            [
                '/admin/collabs',
                'Collab Events',
                ['/admin/collabs', '/admin/collabs/']
            ],
            [
                '/admin/categories',
                'Categories',
                ['/admin/categories']
            ],
            [
                '/admin/coupons',
                'Coupons',
                ['/admin/coupons', '/admin/coupons/']
            ],
            [
                '/admin/prize-donations',
                'Prize Donations',
                ['/admin/prize-donations', '/admin/prize-donations/']
            ],
            [
                '/admin/battles',
                'Battle of the Designers',
                ['/admin/battles', '/admin/battles/']
            ],
            [
                '/admin/prize-wheel',
                'Prize Wheel',
                ['/admin/prize-wheel']
            ],
        ],

        'Users & Safety' => [
            ['/admin/ip-audit', 'IP Audit & Warnings', ['/admin/ip-audit']],
            [
                '/admin/users',
                'Users',
                ['/admin/users']
            ],
            [
                '/admin/applications',
                'Applications',
                ['/admin/applications', '/admin/applications/']
            ],
            [
                '/admin/designers',
                'Sellers',
                ['/admin/designers']
            ],
            ['/admin/reviews', 'Reviews', ['/admin/reviews']],
            [
                '/admin/message-reports',
                'Message Reports',
                ['/admin/message-reports', '/admin/message-reports/']
            ],
            [
                '/admin/feedback',
                'Feedback / Suggestions',
                ['/admin/feedback', '/admin/feedback/']
            ],
            [
                '/admin/ip-risk-terms',
                'IP Risk Terms',
                ['/admin/ip-risk-terms', '/admin/ip-risk-terms/']
            ],
        ],

        'Business' => [
            [
                '/admin/payment-logs',
                'Payments / Stripe',
                ['/admin/payment-logs']
            ],
            [
                '/admin/downloads',
                'Downloads',
                ['/admin/downloads']
            ],
            [
                '/admin/referrals',
                'Referrals',
                ['/admin/referrals']
            ],
            [
                '/admin/credits',
                'Credits',
                ['/admin/credits']
            ],
            [
                '/admin/email-campaigns',
                'Email Campaigns',
                ['/admin/email-campaigns', '/admin/email-campaigns/']
            ],
            ['/account', 'Account', ['/account']],
            [
                '/notifications',
                'Notifications',
                ['/notifications']
            ],
        ],
    ];

    $groups['Marketplace'][] = ['/admin/grand-opening', 'Grand Opening', ['/admin/grand-opening']];
    $permissionByHref = [
        '/admin/final-giveaway'=>'prizes.view',
        '/admin/referral-giveaway'=>'referrals.view',
        '/admin/social-content'=>'social_content.view',
        '/admin/grand-opening'=>'homepage.view',
        '/admin'=>'dashboard.view','/admin/analytics'=>'dashboard.view','/admin/homepage'=>'homepage.view','/admin/ads'=>'promotions.view','/admin/social-publishing'=>'promotions.view','/admin/promo-library'=>'promotions.view','/admin/waitlist'=>'waitlist.view',
        '/admin/orders'=>'orders.view','/admin/custom-orders'=>'custom_orders.view','/admin/products'=>'products.view','/admin/collabs'=>'products.view','/admin/categories'=>'categories.view','/admin/coupons'=>'coupons.view','/admin/prize-donations'=>'prizes.view','/admin/battles'=>'prizes.view','/admin/prize-wheel'=>'prizes.view',
        '/admin/users'=>'users.view','/admin/applications'=>'applications.view','/admin/designers'=>'designers.view','/admin/reviews'=>'reviews.view','/admin/message-reports'=>'messages.view','/admin/feedback'=>'feedback.view','/admin/ip-audit'=>'ip_risk.view','/admin/ip-risk-terms'=>'ip_risk.view',
        '/admin/payment-logs'=>'payments.view','/admin/downloads'=>'downloads.view','/admin/referrals'=>'referrals.view','/admin/credits'=>'credits.view','/admin/email-campaigns'=>'email_campaigns.view',
    ];
    foreach ($groups as $groupName => $links) {
        foreach ($links as $index => $link) {
            $permission = $permissionByHref[$link[0]] ?? null;
            $groups[$groupName][$index][3] = $link[0] === '/admin/promo-library' ? \App\Services\PromoGraphicAccessService::can('promotions.view') : ($permission === null || H::canAdmin($permission));
        }
    }
}

?>


<?php
if (\App\Controllers\ShopAssistantController::ENABLED) {
    if ($area === 'seller' && $hasSeller) {
        $groups['Business'][] = [
            '/seller/shop-assistants',
            'Shop Assistants',
            ['/seller/shop-assistants','/seller/shop-assistants/']
        ];
    }

    if ($area === 'assistant') {
        $groups = [
            'Shop Assistant' => [
                [
                    '/dashboard/shop-assistant',
                    'Assigned Shops & Invitations',
                    [
                        '/dashboard/shop-assistant',
                        '/dashboard/shop-assistant/',
                        '/dashboard/shop-assistant-invite/'
                    ]
                ],
            ],
            'Account' => [
                ['/notifications', 'Notifications', ['/notifications']],
                ['/account', 'My Account', ['/account']],
            ],
        ];
    }
}
?>

<?php if ($groups): ?>

<nav class="dashboard-switcher" aria-label="Choose dashboard">
    <strong>Dashboard:</strong>
    <a href="/dashboard" <?=$area==='buyer'?'aria-current="page" class="active"':''?>>Buyer</a>
    <?php if($hasSeller):?><a href="/seller" <?=$area==='seller'?'aria-current="page" class="active"':''?>>Seller</a><?php endif;?>
    <?php if($dashboardNavHasAssistant):?>
        <a href="/dashboard/shop-assistant"
           <?=$area==='assistant'?'aria-current="page" class="active"':''?>>Assistant</a>
    <?php endif;?>
    <?php if($hasAdmin):?><a href="/admin" <?=$area==='admin'?'aria-current="page" class="active"':''?>>Admin</a><?php endif;?>
</nav>

<nav
    class="dashboard-nav-grouped"
    aria-label="<?=H::e(ucfirst($area))?> dashboard sections"
>

    <?php foreach ($groups as $groupName => $links): ?>

        <?php
        $groupActive = false;
        $activeLabel = '';

        foreach ($links as [$href, $label, $matches]) {
            if ($isActive($matches)) {
                $groupActive = true;
                $activeLabel = $label;
                break;
            }
        }
        ?>

        <details
            class="dashboard-nav-group <?=$groupActive ? 'has-active' : ''?>"
        >

            <summary>
                <span class="dashboard-nav-group-name">
                    <?=H::e($groupName)?>
                </span>

                <?php if ($activeLabel): ?>
                    <small><?=H::e($activeLabel)?></small>
                <?php endif; ?>

                <span
                    class="dashboard-nav-chevron"
                    aria-hidden="true"
                >⌄</span>
            </summary>

            <div class="dashboard-nav-menu">

                <?php foreach ($links as $link): ?>
                    <?php
                    [$href, $label, $matches] = $link;
                    $dashboardNavLinkAllowed = $link[3] ?? true;
                    $active = $dashboardNavLinkAllowed && $isActive($matches);
                    ?>

                    <?php if ($dashboardNavLinkAllowed): ?>
                    <a
                        href="<?=$href?>"
                        class="<?=$active ? 'active' : ''?>"
                        <?=$active ? 'aria-current="page"' : ''?>
                    >
                        <?=H::e($label)?>
                    </a>
                    <?php else: ?>
                    <span
                        class="disabled"
                        aria-disabled="true"
                        style="opacity:.45;cursor:not-allowed;"
                    >
                        <?=H::e($label)?>
                    </span>
                    <?php endif; ?>

                <?php endforeach; ?>

            </div>

        </details>

    <?php endforeach; ?>

</nav>

<script>
(() => {
    const navs = document.querySelectorAll('.dashboard-nav-grouped');

    navs.forEach((nav) => {
        const groups = nav.querySelectorAll('.dashboard-nav-group');

        groups.forEach((group) => {
            group.addEventListener('toggle', () => {
                if (!group.open) return;

                groups.forEach((other) => {
                    if (other !== group) {
                        other.open = false;
                    }
                });
            });
        });
    });

    document.addEventListener('click', (event) => {
        document
            .querySelectorAll('.dashboard-nav-grouped')
            .forEach((nav) => {
                if (nav.contains(event.target)) return;

                nav
                    .querySelectorAll('.dashboard-nav-group[open]')
                    .forEach((group) => {
                        group.open = false;
                    });
            });
    });
})();
</script>

<?php endif; ?>
