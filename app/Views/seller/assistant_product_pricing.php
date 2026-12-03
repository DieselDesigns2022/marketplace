<header class="dashboard-heading">
    <div>
        <h1>Product Pricing &amp; Licenses</h1>
        <p class="muted"><?=H::e($shop['display_name'])?> — Shop Assistant</p>
    </div>

    <a class="btn secondary" href="<?=H::e($base)?>">
        Back to Workspace
    </a>
</header>

<?php foreach($errors as $error): ?>
    <div class="notice error"><?=H::e($error)?></div>
<?php endforeach; ?>

<section class="card page-section">
    <h2><?=H::e($product['title'])?></h2>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">

        <label>Base Product Price ($)
            <input type="number"
                   name="price"
                   step="0.01"
                   min="0"
                   max="99999999.99"
                   required
                   value="<?=H::e($product['price']??'')?>">
        </label>

        <p class="muted">
            Enter 0.00 only if this product is intentionally free.
        </p>

        <h3>License Options</h3>

        <?php foreach($types as $type):
            $key=$type['license_key'];
            $current=$selected[$key]??null;
        ?>

            <?php if($key==='personal'): ?>

                <p><strong>Personal License</strong> — Always included.</p>
                <input type="hidden" name="license_enabled[personal]" value="1">
                <input type="hidden" name="license_price[personal]" value="0.00">

            <?php else: ?>

                <div class="card">
                    <label>
                        <input type="checkbox"
                               name="license_enabled[<?=H::e($key)?>]"
                               value="1"
                               <?=$current?'checked':''?>>
                        <?=H::e($type['name'])?>
                    </label>

                    <p class="muted">
                        <?=H::e($current['description']??$type['description']??'')?>
                    </p>

                    <label>Add-on Price ($)
                        <input type="number"
                               name="license_price[<?=H::e($key)?>]"
                               min="0"
                               max="99999999.99"
                               step="0.01"
                               required
                               value="<?=H::e($current['price']??'0.00')?>">
                    </label>
                </div>

            <?php endif; ?>

        <?php endforeach; ?>

        <button class="btn">Save Pricing &amp; Licenses</button>
    </form>
</section>

<section class="notice">
    Saving pricing does not publish this product.
    Payment accounts, earnings and payout settings remain restricted.
</section>
