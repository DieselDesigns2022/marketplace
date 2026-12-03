<header class="dashboard-heading">
    <div>
        <h1>Shop Assistant Workspace</h1>
        <p class="muted">
            Managing <?=H::e($shop['display_name'])?>
        </p>
    </div>
    <a class="btn secondary"
       href="/dashboard/shop-assistant">
        My Assigned Shops
    </a>
</header>

<section class="card page-section">
    <h2>Current Shop</h2>

    <label>
        Switch assigned shop
        <select onchange="if(this.value)window.location.href=this.value">
            <?php foreach($shops as $assigned): ?>
                <option
                    value="/dashboard/shop-assistant/<?=(int)$assigned['id']?>"
                    <?=(int)$assigned['id']===(int)$shop['id']?'selected':''?>>
                    <?=H::e($assigned['display_name'])?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <p>
        <a href="/store/<?=H::e($shop['store_slug'])?>">
            View Public Store
        </a>
        |
        <a href="/dashboard">Return to My Personal Dashboard</a>
    </p>
</section>

<section class="card page-section">
    <h2>Your Assigned Permissions</h2>

    <?php if (!$granted): ?>
        <p>No permissions currently assigned.</p>
    <?php else: ?>
        <ul>
            <?php foreach($granted as $label): ?>
                <li><?=H::e($label)?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="muted">
        Only the shop owner can change your permissions.
    </p>
</section>

<section class="card page-section">
    <h2>Workspace Tools</h2>
<?php if(isset($granted['store.info']) ||
         isset($granted['store.branding']) ||
         isset($granted['store.sections'])): ?>
    <a class="btn"
       href="/dashboard/shop-assistant/<?=(int)$shop['id']?>/store">
        Manage Shop Settings
    </a>
<?php endif; ?>

<?php if(isset($granted['products.create'])): ?>
    <a class="btn"
       href="/dashboard/shop-assistant/<?=(int)$shop['id']?>/product/new">
        Create Product Draft
    </a>
<?php endif; ?>


<?php
$canAccessProducts=(new \App\Services\ShopAssistantService())
    ->canAccessProducts(
        (int)H::user()['id'],(int)$shop['id']
    );
?>
<?php if($canAccessProducts): ?>
    <a class="btn"
       href="/dashboard/shop-assistant/<?=(int)$shop['id']?>/products">
        Manage Products
    </a>
<?php endif; ?>

<?php if(!$canAccessProducts): ?>
    <p>Product listing access has not been granted.</p>
<?php endif; ?>

</section>

<section class="notice">
    You are working as a Shop Assistant.
    The shop owner's personal and financial information
    is not accessible through this workspace.
</section>
