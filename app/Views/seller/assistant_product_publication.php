<header class="dashboard-heading">
    <div>
        <h1>Product Publication</h1>
        <p class="muted"><?=H::e($shop['display_name'])?></p>
    </div>
    <a class="btn secondary" href="<?=H::e($base)?>/products">
        Back to Products
    </a>
</header>

<?php foreach($errors as $error): ?>
    <div class="notice error"><?=H::e($error)?></div>
<?php endforeach; ?>

<section class="card page-section">
    <h2><?=H::e($product['title'])?></h2>

    <p>Status:
        <strong>
            <?=H::e(ucwords(str_replace('_',' ',$product['status'])))?>
        </strong>
    </p>

    <?php if(!empty($product['scheduled_publish_at'])): ?>
        <p>Scheduled publication:
            <?=H::e($product['scheduled_publish_at'])?> UTC
        </p>
    <?php endif; ?>

    <?php if(in_array(
        $product['status'],
        ['draft','pending_review','rejected','scheduled'],true
    )): ?>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">

        <label>Publication Option
            <select name="publish_mode">
                <option value="immediate">Publish Now</option>
                <option value="scheduled"
                    <?=$product['status']==='scheduled'?'selected':''?>>
                    Schedule Publication
                </option>
            </select>
        </label>

        <label>Publication Timezone
            <select name="publication_timezone">
                <?php foreach($zones as $zone): ?>
                    <option value="<?=H::e($zone)?>"
                        <?=($product['publication_timezone']??'America/New_York')===$zone?'selected':''?>>
                        <?=H::e($zone)?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Scheduled Date &amp; Time
            <input type="datetime-local" name="scheduled_local">
        </label>

        <button class="btn" name="operation" value="publish">
            Publish / Schedule Product
        </button>
    </form>
    <?php endif; ?>

    <?php if(in_array(
        $product['status'],
        ['approved','published','scheduled'],true
    )): ?>

    <form method="post"
          onsubmit="return confirm('Unpublish this product and return it to draft?');">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <button name="operation" value="unpublish" class="btn secondary">
            Unpublish / Return to Draft
        </button>
    </form>

    <?php endif; ?>
</section>

<p class="notice">
    Products requiring legal IP rights confirmation must be reviewed by the shop owner.
</p>
