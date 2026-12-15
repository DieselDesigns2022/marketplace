<header class="dashboard-heading">
    <div>
        <h1>Shop Settings</h1>
        <p class="muted"><?=H::e($shop['display_name'])?></p>
    </div>
    <a class="btn secondary" href="<?=H::e($base)?>">
        Back to Workspace
    </a>
</header>

<?php foreach($errors as $error): ?>
    <div class="notice error"><?=H::e($error)?></div>
<?php endforeach; ?>

<?php if($allowed['store.info']): ?>
<section class="card page-section">
    <h2>Public Shop Information</h2>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="operation" value="info">

        <label>Store Display Name
            <input name="display_name" maxlength="120" required
                   value="<?=H::e($shop['display_name']??'')?>">
        </label>

        <label>About / Bio
            <textarea name="bio" maxlength="1200" required
                      rows="6"><?=H::e($shop['bio']??'')?></textarea>
        </label>

        <?php foreach([
            'website_url'=>'Website',
            'facebook_url'=>'Facebook',
            'instagram_url'=>'Instagram',
            'tiktok_url'=>'TikTok',
            'pinterest_url'=>'Pinterest',
            'etsy_url'=>'Etsy',
            'shopify_url'=>'Shopify'
        ] as $field=>$label): ?>
            <label><?=H::e($label)?> URL
                <input type="url" maxlength="255"
                       name="<?=H::e($field)?>"
                       value="<?=H::e($shop[$field]??'')?>">
            </label>
        <?php endforeach; ?>

        <label>Store Announcement
            <textarea name="announcement" rows="4"
                      maxlength="10000"><?=H::e($shop['announcement']??'')?></textarea>
        </label>

        <label>SEO Title
            <input name="seo_title" maxlength="70"
                   value="<?=H::e($shop['seo_title']??'')?>">
        </label>

        <label>SEO Description
            <textarea name="seo_description"
                      maxlength="170"><?=H::e($shop['seo_description']??'')?></textarea>
        </label>

        <button class="btn">Save Shop Information</button>
    </form>
</section>
<?php endif; ?>

<?php if($allowed['store.branding']): ?>
<section class="card page-section">
    <h2>Shop Branding</h2>

    <?php if(!empty($shop['avatar_path'])): ?>
        <img class="thumb"
             src="<?=H::e($shop['avatar_path'])?>"
             alt="Current shop logo">
    <?php endif; ?>

    <?php if(!empty($shop['banner_path'])): ?>
        <img style="width:100%;max-width:800px"
             src="<?=H::e($shop['banner_path'])?>"
             alt="Current shop banner">
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="operation" value="branding">

        <label>Upload Shop Logo
            <input type="file" name="avatar"
                   accept=".jpg,.jpeg,.png,.webp">
        </label>

        <label>Upload Shop Banner
            <input type="file" name="banner"
                   accept=".jpg,.jpeg,.png,.webp">
        </label>

        <p class="muted">
            JPG, PNG and WebP images are supported.
            Maximum file size: 25MB per image.
            Recommended banner: 2400 × 800 px.
            You may replace your logo, banner or both.
        </p>

        <button class="btn">Save Branding</button>
    </form>
</section>
<?php endif; ?>

<?php if($allowed['store.sections']): ?>
<section class="card page-section">
    <h2>Shop Collections</h2>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="operation" value="section_create">

        <label>New Collection Name
            <input name="section_name" maxlength="80" required>
        </label>

        <button class="btn">Create Collection</button>
    </form>

    <?php foreach($sections as $section): ?>

        <div class="card page-section">

            <form method="post" class="form">
                <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
                <input type="hidden" name="operation" value="section_rename">
                <input type="hidden" name="section_id"
                       value="<?=(int)$section['id']?>">

                <label>Collection Name
                    <input name="section_name"
                           required maxlength="80"
                           value="<?=H::e($section['name'])?>">
                </label>

                <button>Rename Collection</button>
            </form>

            <form method="post"
                  onsubmit="return confirm('Delete this collection? Products will return to All Listings.');">
                <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
                <input type="hidden" name="operation" value="section_delete">
                <input type="hidden" name="section_id"
                       value="<?=(int)$section['id']?>">

                <button class="danger">Delete Collection</button>
            </form>

        </div>

    <?php endforeach; ?>

    <?php if($canAssign): ?>
        <h3>Assign Product to Collection</h3>

        <form method="post" class="form">
            <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
            <input type="hidden" name="operation" value="section_assign">

            <label>Find Product
                <input type="search" id="assistant-product-filter"
                       placeholder="Search product titles"
                       oninput="const q=this.value.toLowerCase();for(const o of document.getElementById('assistant-product-select').options){if(o.value)o.hidden=!o.textContent.toLowerCase().includes(q);}">
            </label>

            <label>Product
                <select name="product_id"
                        id="assistant-product-select" required>
                    <option value="">Choose a product</option>
                    <?php foreach($assignableProducts as $item): ?>
                        <option value="<?=(int)$item['id']?>">
                            <?=H::e($item['title'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Collection
                <select name="section_id">
                    <option value="">All Listings / No Collection</option>

                    <?php foreach($sections as $section): ?>
                        <option value="<?=(int)$section['id']?>">
                            <?=H::e($section['name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button class="btn">Assign Collection</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>
