<?php
$base='/dashboard/shop-assistant/'.(int)$shop['id'];
?>

<header class="dashboard-heading">
    <div>
        <h1>Product Listings</h1>
        <p class="muted">
            Managing <?=H::e($shop['display_name'])?>
            as a Shop Assistant
        </p>
    </div>

    <a class="btn secondary" href="<?=H::e($base)?>">
        Back to Workspace
    </a>
</header>

<form method="get"
      action="<?=H::e($base)?>/products"
      class="card form">

    <label>Search products or tags
        <input type="search" name="q"
               maxlength="120" value="<?=H::e($q)?>">
    </label>

    <label>Product status
        <select name="status">
            <?php foreach([
                'all'=>'All Listings',
                'draft'=>'Draft',
                'pending_review'=>'Pending Review',
                'scheduled'=>'Scheduled',
                'approved'=>'Published',
                'published'=>'Published Legacy',
                'rejected'=>'Rejected',
                'disabled'=>'Disabled',
                'archived'=>'Archived'
            ] as $key=>$label): ?>
                <option value="<?=H::e($key)?>"
                    <?=$status===$key?'selected':''?>>
                    <?=H::e($label)?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <button class="btn">Filter Products</button>
</form>

<p class="muted">
    <?=number_format($total)?> matching listings
</p>

<?php if(!$products): ?>

    <section class="card empty-state">
        <h2>No products found</h2>
    </section>

<?php else: ?>

<div class="responsive-table">
<table>
    <thead>
        <tr>
            <th>Preview</th>
            <th>Product</th>
            <th>Status</th>
            <th>Price</th>
            <th>Category</th>
            <th>Updated</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach($products as $product): ?>
        <tr>
            <td>
                <?php if(!empty($product['thumbnail'])): ?>
                    <img class="thumb"
                         src="<?=H::e(H::assetUrl($product['thumbnail']))?>"
                         alt="<?=H::e($product['title'])?>">
                <?php else: ?>
                    <span class="muted">No image</span>
                <?php endif; ?>
            </td>

            <td>
                <?=H::e($product['title'])?>
<?php if(
    !in_array($product['status'],['deleted','disabled'],true) &&
    (new \App\Services\ShopAssistantService())->can(
        (int)H::user()['id'],(int)$shop['id'],'products.sales'
    )
): ?>
    <p><a href="<?=H::e($base)?>/product/<?=(int)$product['id']?>/sale">
        Manage Product Sale
    </a></p>
<?php endif; ?>

<?php if(
    in_array($product['status'],['draft','rejected','archived'],true)
    &&
    (new \App\Services\ShopAssistantService())->can(
        (int)H::user()['id'],(int)$shop['id'],'products.delete'
    )
): ?>
    <form method="post"
          action="<?=H::e($base)?>/product/<?=(int)$product['id']?>/delete"
          onsubmit="return confirm('Permanently delete this product? This cannot be undone.');">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="confirmation" value="DELETE">
        <button class="danger">Permanent Delete</button>
    </form>
<?php endif; ?>

<?php
$assistantSecurity=new \App\Services\ShopAssistantService();
$assistantActor=(int)H::user()['id'];
$assistantShop=(int)$shop['id'];
?>

<?php if(
    in_array($product['status'],
        ['draft','pending_review','rejected','approved','published','scheduled'],
        true
    ) &&
    $assistantSecurity->can(
        $assistantActor,$assistantShop,'products.publish'
    )
): ?>
    <p><a href="<?=H::e($base)?>/product/<?=(int)$product['id']?>/publication">
        Publication Settings
    </a></p>
<?php endif; ?>

<?php if($assistantSecurity->can(
    $assistantActor,$assistantShop,'products.archive'
)): ?>
    <?php if(!in_array($product['status'],['deleted','disabled'],true)): ?>
    <form method="post"
          action="<?=H::e($base)?>/product/<?=(int)$product['id']?>/status"
          onsubmit="return confirm('Update this product status?');">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <button name="operation"
                value="<?=$product['status']==='archived'?'restore':'archive'?>">
            <?=$product['status']==='archived'?'Restore as Draft':'Archive Product'?>
        </button>
    </form>
    <?php endif; ?>
<?php endif; ?>

<?php if($product['status']==='draft' &&
    (new \App\Services\ShopAssistantService())->can(
        (int)H::user()['id'],(int)$shop['id'],'products.pricing'
    )): ?>
    <p><a href="<?=H::e($base)?>/product/<?=(int)$product['id']?>/pricing">
        Manage Pricing &amp; Licenses
    </a></p>
<?php endif; ?>

<?php if($product['status']==='draft' &&
    (
        (new \App\Services\ShopAssistantService())->can(
            (int)H::user()['id'],(int)$shop['id'],'products.edit'
        )
        ||
        (new \App\Services\ShopAssistantService())->can(
            (int)H::user()['id'],(int)$shop['id'],'products.upload'
        )
    )): ?>
    <p><a href="<?=H::e($base)?>/product/<?=(int)$product['id']?>">
        Open Draft
    </a></p>
<?php endif; ?>


                <?php if(in_array(
                    $product['status'],
                    ['approved','published'],true
                )): ?>
                    <p><a href="/product/<?=H::e($product['slug'])?>">
                        View Public Listing
                    </a></p>
                <?php endif; ?>
            </td>

            <td>
                <span class="badge">
                    <?=H::e(in_array(
                        $product['status'],
                        ['approved','published'],true
                    )?'Published':ucwords(str_replace(
                        '_',' ',$product['status']
                    )))?>
                </span>
            </td>

            <td>
                <?=$product['price']===null
                    ? 'Needs review'
                    : H::money($product['price'])?>
            </td>

            <td>
                <?=H::e($product['category_name']??'Uncategorized')?>
            </td>

            <td><?=H::e($product['updated_at'])?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php endif; ?>

<?php if($pages>1): ?>
<nav class="tabs" aria-label="Product pagination">
    <?php if($page>1): ?>
        <a href="<?=H::e($base.'/products?'.http_build_query([
            'status'=>$status,'q'=>$q,'page'=>$page-1
        ]))?>">Previous</a>
    <?php endif; ?>

    <span>Page <?=$page?> of <?=$pages?></span>

    <?php if($page<$pages): ?>
        <a href="<?=H::e($base.'/products?'.http_build_query([
            'status'=>$status,'q'=>$q,'page'=>$page+1
        ]))?>">Next</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
