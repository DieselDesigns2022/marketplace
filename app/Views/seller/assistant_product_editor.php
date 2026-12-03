<header class="dashboard-heading">
    <div>
        <h1><?=$product?'Manage Product Draft':'Create Product Draft'?></h1>
        <p class="muted"><?=H::e($shop['display_name'])?> — Shop Assistant</p>
    </div>
    <a class="btn secondary" href="<?=H::e($base)?>">Back to Workspace</a>
</header>

<?php foreach($errors as $error): ?>
    <div class="notice error"><?=H::e($error)?></div>
<?php endforeach; ?>

<?php if(($product && $canEdit) || (!$product && $canCreate)): ?>

<section class="card page-section">
    <h2>Product Information</h2>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="operation"
               value="<?=$product?'edit':'create'?>">

        <label>Product Title
            <input name="title" maxlength="190" required
                   value="<?=H::e($product['title']??'')?>">
        </label>

        <label>Short Description
            <textarea name="short_description" rows="4"><?=H::e($product['short_description']??'')?></textarea>
        </label>

        <label>Full Description
            <textarea name="description" rows="10" required><?=H::e($product['description']??'')?></textarea>
        </label>

        <label>Category
            <select name="category_id">
                <option value="">Choose Category</option>

                <?php foreach($categories as $category): ?>
                    <option value="<?=(int)$category['id']?>"
                        <?=(int)($product['category_id']??0)===(int)$category['id']?'selected':''?>>
                        <?=H::e($category['name'])?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Tags
            <textarea name="tags" rows="4"><?=H::e($tagText)?></textarea>
        </label>

        <label>AI Disclosure
            <select name="ai_disclosure" required>
                <option value="">Select Disclosure</option>
                <?php foreach(['No AI Used','AI Assisted','AI Generated'] as $option): ?>
                    <option value="<?=H::e($option)?>"
                        <?=($product['ai_disclosure']??'')===$option?'selected':''?>>
                        <?=H::e($option)?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <input type="checkbox" name="is_hand_drawn" value="1"
                <?=!empty($product['is_hand_drawn'])?'checked':''?>>
            Hand-drawn design
        </label>

        <label>SEO Title
            <input name="seo_title" maxlength="70"
                   value="<?=H::e($product['seo_title']??'')?>">
        </label>

        <label>SEO Description
            <textarea name="seo_description" maxlength="170"><?=H::e($product['seo_description']??'')?></textarea>
        </label>

        <button class="btn">Save Product Draft</button>
    </form>
</section>

<?php endif; ?>

<?php if($product && $canUpload): ?>

<section class="card page-section">
    <h2>Product Files &amp; Preview Images</h2>

    <?php foreach($images as $image): ?>
        <img class="thumb"
             src="<?=H::e($image['image_path'])?>"
             alt="<?=H::e($image['alt_text']??'Product preview')?>">
        <form method="post"
              action="<?=H::e($base)?>/product/<?=(int)$product['id']?>/files">
            <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
            <input type="hidden" name="file_id" value="<?=(int)$image['id']?>">

            <button name="operation" value="delete_image"
                    onclick="return confirm('Remove this preview image?');">
                Remove Preview
            </button>
        </form>

    <?php endforeach; ?>

    <?php if($files): ?>
        <ul>
            <?php foreach($files as $file): ?>

<li>
    <?=H::e($file['original_name'])?>
    <form method="post"
          action="<?=H::e($base)?>/product/<?=(int)$product['id']?>/files">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="file_id" value="<?=(int)$file['id']?>">
        <button name="operation" value="delete_file"
                onclick="return confirm('Permanently remove this downloadable file?');">
            Remove File
        </button>
    </form>
</li>

            <?php endforeach; ?>
        </ul>
    <?php endif; ?>


<?php if(count($images)>1): ?>
<form method="post" class="form"
      action="<?=H::e($base)?>/product/<?=(int)$product['id']?>/files"
      onsubmit="this.elements.image_order.value=Array.from(this.querySelectorAll('[data-image-id]')).map(x=>x.dataset.imageId).join(',');">

    <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
    <input type="hidden" name="operation" value="reorder_images">
    <input type="hidden" name="image_order" value="">

    <h3>Preview Image Order</h3>

    <div>
        <?php foreach($images as $image): ?>
        <div class="card" data-image-id="<?=(int)$image['id']?>">
            <img class="thumb" src="<?=H::e($image['image_path'])?>"
                 alt="<?=H::e($image['alt_text']??'Preview')?>">
            <button type="button"
                    onclick="const p=this.parentElement;if(p.previousElementSibling)p.parentNode.insertBefore(p,p.previousElementSibling);">
                Move Up
            </button>
            <button type="button"
                    onclick="const p=this.parentElement;if(p.nextElementSibling)p.parentNode.insertBefore(p.nextElementSibling,p);">
                Move Down
            </button>
        </div>
        <?php endforeach; ?>
    </div>

    <button class="btn">Save Preview Order</button>
</form>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="operation" value="upload">

        <label>Upload Preview Images
            <input type="file" name="preview_images[]"
                   multiple accept=".jpg,.jpeg,.png,.webp">
        </label>

        <label>Upload Protected Downloadable Files
            <input type="file" name="product_files[]" multiple>
        </label>

        <button class="btn">Upload Files</button>
    </form>
</section>

<?php endif; ?>


<?php if($product &&
    (new \App\Services\ShopAssistantService())->can(
        (int)H::user()['id'],(int)$shop['id'],'products.pricing'
    )): ?>
<section class="card page-section">
    <h2>Pricing &amp; Licenses</h2>
    <a class="btn"
       href="<?=H::e($base)?>/product/<?=(int)$product['id']?>/pricing">
        Manage Pricing &amp; Licenses
    </a>
</section>
<?php endif; ?>

<section class="notice">
    This editor saves drafts only.
    Pricing, publication and legal rights confirmations
    are handled separately.
</section>
