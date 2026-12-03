<h1>Store Settings</h1>
<?php if(\App\Controllers\ShopAssistantController::ENABLED): ?>
<section class="card page-section">
    <h2>Shop Assistants</h2>
    <p>Invite and manage up to three assistants for your shop.</p>
    <a class="btn" href="/seller/shop-assistants">Manage Shop Assistants</a>
</section>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="notice error">
    <strong>Please fix these issues:</strong>
    <ul>
        <?php foreach($errors as $error):?>
           <li>
           <?=H::e($error)?>
           </li>
        <?php endforeach;?>
    </ul>
</div>
<?php endif; ?>
<section class="store-preview card">
    <div class="storefront-banner small" <?php if(!empty($d['banner_path'])):?>style="background-image:url('<?=H::e($d['banner_path'])?>')"<?php endif; ?>>
        <?php if(empty($d['banner_path'])):?>Banner preview<?php endif;?>
    </div>
    <div class="store-preview-row">
        <div class="avatar">
           <?php if(!empty($d['avatar_path'])):?>
               <img src="<?=H::e($d['avatar_path'])?>" alt="<?=H::e($d['display_name'])?> avatar">
           <?php else:?>
               <span>
               <?=H::e(substr($d['display_name']??'S',0,1))?>
               </span>
           <?php endif;?>
        </div>
        <div>
           <h2>
           <?=H::e($d['display_name'])?>
           </h2>
           <p>
           <a href="/store/<?=H::e($d['store_slug'])?>">View public store</a>
           </p>
        </div>
    </div>
</section>
<form method="post" enctype="multipart/form-data" class="form card">
    <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
    <label>Store display name<input name="display_name" required value="<?=H::e($d['display_name'])?>">
    </label>
    <label>Store URL Name<input name="store_slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=H::e($d['store_slug'])?>">
    </label>
    <label>Bio/about section<textarea name="bio" maxlength="1200" data-character-counter>
    <?=H::e($d['bio'])?>
    </textarea>
    </label>
    <label>Website URL<input name="website_url" value="<?=H::e($d['website_url']??'')?>" placeholder="https://example.com"></label>
    <h2>Storefront social links</h2>
    <p class="help-text">Optional public links must be valid http/https URLs. Empty links are hidden from your storefront.</p>
    <?php foreach(['facebook_url'=>'Facebook','instagram_url'=>'Instagram','tiktok_url'=>'TikTok','pinterest_url'=>'Pinterest','etsy_url'=>'Etsy','shopify_url'=>'Shopify'] as $field=>$label):?>
        <label><?=$label?> URL<input name="<?=$field?>" value="<?=H::e($d[$field]??'')?>" placeholder="https://"></label>
    <?php endforeach;?>
    <label>Legacy social notes<textarea name="social_links">
    <?=H::e($d['social_links'])?>
    </textarea>
    </label>
    <label>Store announcement<textarea name="announcement">
    <?=H::e($d['announcement'])?>
    </textarea>
    </label>
    <label>SEO title<input name="seo_title" maxlength="70" value="<?=H::e($d['seo_title']??'')?>" data-character-counter>
    </label>
    <label>SEO description<textarea name="seo_description" maxlength="170" data-character-counter>
    <?=H::e($d['seo_description']??'')?>
    </textarea>
    </label>
    <label>Avatar/logo upload <small>JPG, PNG, or WEBP up to 25MB.</small>
    <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp">
    </label>
    <label>Banner image upload <small>JPG, PNG, or WEBP up to 25MB.</small>
    <input type="file" name="banner" accept=".jpg,.jpeg,.png,.webp">
    </label>
    <p class="help-text"><strong>Recommended banner size: 2400 × 800 px (3:1).</strong> Place important text and graphics in the center area because the banner is shown responsively.</p>
    <button class="btn">Save Store Settings</button>
</form>
<?php
$ga4SavedId = '';
$ga4LookupFailed = false;

try {
    $ga4SavedId = \App\Services\SellerGa4Service::forDesigner(
        (int)($d['id'] ?? 0)
    );
} catch (\Throwable $e) {
    $ga4LookupFailed = true;
    error_log('Creative Moth GA4 settings lookup: ' . $e->getMessage());
}
?>
<section class="card page-section" id="google-analytics">
<h2>📊 Google Analytics 4</h2>
<p class="help-text">
Connect your own Google Analytics property to track visits
to your public shop and product pages.
Visitors must allow optional analytics cookies before
Google tracking starts.
</p>
<form method="post" action="/seller/ga4" class="form">
<input type="hidden" name="_csrf" value="<?=H::csrf()?>">
<label>GA4 Measurement ID
<input type="text" name="ga4_measurement_id"
 maxlength="20" autocomplete="off"
 placeholder="G-ABC1234567"
 value="<?=H::e($ga4SavedId)?>">
</label>
<p class="help-text">
<strong>How to connect Google Analytics:</strong>
<br>1. Visit
<a href="https://analytics.google.com/" target="_blank"
rel="noopener noreferrer">Google Analytics</a>
and sign in with your Google account.
<br>2. If you're new, create an Analytics account and
a GA4 property.
<br>3. Create a Web data stream using your Creative Moth
storefront URL (shown at the top of this page).
<br>4. Copy the Measurement ID beginning with G-.
You can find it under Admin → Data streams → Web.
<br>5. Paste that ID above and click Save Google Analytics Settings.
<br><br>
<strong>Testing your connection:</strong>
Open your public storefront, allow analytics tracking
when prompted, then check Reports → Realtime in Google Analytics.
Initial data may take up to 30 minutes to appear.
<br><br>
Leave the Measurement ID blank and save to disconnect.
Google Analytics reports stay in your Google account,
separate from Creative Moth's built-in analytics.
</p>
<?php if ($ga4LookupFailed): ?>
<p class="notice error">
Google Analytics settings are temporarily unavailable.
Please try again shortly.
</p>
<?php endif; ?>
<button class="btn" type="submit" <?= $ga4LookupFailed ? 'disabled' : '' ?>>
Save Google Analytics Settings
</button>
</form>
</section>

<section class="card page-section" id="shop-sections">
    <h2>Shop Sections</h2>

    <p class="help-text">
        Organize your storefront into sections so customers can quickly browse
        the type of products they want. Products do not have to be placed in a section.
    </p>

    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="settings_section" value="shop_sections">
        <input type="hidden" name="section_action" value="create">

        <label>
            New section name
            <input
                type="text"
                name="section_name"
                maxlength="80"
                required
                placeholder="Example: Procreate Stamps"
            >
        </label>

        <button class="btn">Add Shop Section</button>
    </form>

    <?php if(empty($shopSections)): ?>
        <p class="muted">No shop sections have been created yet.</p>
    <?php else: ?>
        <div class="shop-section-manager">
            <?php foreach($shopSections as $section): ?>
                <div class="shop-section-manager-row">
                    <form method="post" class="shop-section-rename">
                        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
                        <input type="hidden" name="settings_section" value="shop_sections">
                        <input type="hidden" name="section_action" value="rename">
                        <input type="hidden" name="section_id" value="<?=(int)$section['id']?>">

                        <input
                            type="text"
                            name="section_name"
                            maxlength="80"
                            required
                            value="<?=H::e($section['name'])?>"
                        >

                        <span class="muted">
                            <?=(int)$section['product_count']?>
                            product<?=((int)$section['product_count']===1)?'':'s'?>
                        </span>

                        <button class="btn secondary">Rename</button>
                    </form>

                    <form method="post">
                        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
                        <input type="hidden" name="settings_section" value="shop_sections">
                        <input type="hidden" name="section_action" value="delete">
                        <input type="hidden" name="section_id" value="<?=(int)$section['id']?>">

                        <button
                            class="btn danger"
                            onclick="return confirm('Delete this shop section? Products inside it will return to All Listings.')"
                        >
                            Delete
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card page-section">
    <h2 id="grand-opening-giveaways">Grand Opening Creative Moth Giveaways</h2>

    <p>
        Opt into Creative Moth giveaways, including the Grand Opening
        Prize Wheel. While the Prize Wheel promotion is active, a wheel
        will appear on your storefront for qualifying customers.
    </p>

    <p class="help-text">
        Creative Moth controls the Prize Wheel promotion and the global
        list of available wheel prizes. Every reward is applied in the
        context of the storefront where the customer spins.
    </p>

    <p class="help-text">
        Customers must meet the current qualifying purchase requirement
        at your store after coupons, credits, and discounts before they
        receive a purchase-earned spin. Sales tax does not count toward
        the qualifying minimum.
    </p>

    <p class="help-text">
        Creative Moth controls when the overall promotion is turned ON
        or OFF. Your participation choice remains saved while the
        promotion is off.
    </p>

    <form method="post" class="form">
        <input
            type="hidden"
            name="_csrf"
            value="<?=H::csrf()?>"
        >

        <input
            type="hidden"
            name="settings_section"
            value="prize_wheel"
        >

        <label>
            <input
                type="checkbox"
                name="prize_wheel_opt_in"
                value="1"
                <?=!empty($d['prize_wheel_opt_in'])?'checked':''?>
            >

            Participate in Creative Moth giveaways, including the
            Grand Opening Prize Wheel.
        </label>

        <p class="help-text">
            By opting in, I agree that Creative Moth may award
            seller-specific store credits, coupons, Prize Wheel rewards,
            and other promotional prizes redeemable at my store.
            I understand these promotional discounts are funded by my
            store and Creative Moth will not reimburse me for their value.
        </p>

        <p class="help-text">
            You do not need to donate prize inventory for the Prize Wheel.
            Creative Moth manages the wheel prize list.
        </p>

        <button class="btn">
            Save Giveaway Participation
        </button>
    </form>
</section>

<section class="card page-section">
    <h2>Prize Credit Participation</h2>

    <p>
        Prize Credit is promotional buyer credit awarded by Creative Moth
        through games, giveaways, contests, and special events.
    </p>

    <p class="notice warning">
        <strong>Participation is completely optional.</strong>
        Creative Moth does not reimburse sellers for Prize Credit accepted
        on an order. Your eventual seller payout is based only on the
        buyer-paid portion of the eligible purchase, subject to the normal
        marketplace fee calculation.
    </p>

    <form method="post" class="form">
        <input
            type="hidden"
            name="_csrf"
            value="<?=H::csrf()?>"
        >

        <input
            type="hidden"
            name="settings_section"
            value="prize_credit"
        >

        <label>
            How much Prize Credit will you accept?
            <select name="prize_credit_mode" required>
                <?php foreach(
                    \App\Services\PrizeCreditService::SELLER_MODES
                    as $key=>$label
                ): ?>
                    <option
                        value="<?=H::e($key)?>"
                        <?=($d['prize_credit_mode']??'none')===$key?'selected':''?>
                    >
                        <?=H::e($label)?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <p class="help-text">
            Your setting applies only to eligible purchases from your own
            store. Prize Credit is separate from Marketplace Credit,
            Advertising Credit, coupons, and seller-donated store credit.
        </p>

        <button class="btn">
            Save Prize Credit Setting
        </button>
    </form>
</section>

<section class="card page-section">
    <h2>Default License Presets</h2>
    <p class="help-text">License descriptions entered here override the Creative Moth default descriptions across all of your listings. License availability and prices are still set per listing, with these settings used as defaults for new listings.</p>
    <?php $presetMap=[]; foreach(($licensePresets??[]) as $preset) $presetMap[$preset['license_key']]=$preset; ?>
    <form method="post" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <input type="hidden" name="settings_section" value="licenses">
        <table>
            <tr><th>Default</th><th>License</th><th>Default add-on price</th><th>Default description</th></tr>
            <?php foreach(($licenseTypes??[]) as $type): $key=$type['license_key']; $preset=$presetMap[$key]??[]; ?>
                <tr>
                    <td><label><input type="checkbox" name="preset_enabled[<?=H::e($key)?>]" value="1" <?=($key==='personal'||!empty($preset['is_enabled']))?'checked':''?> <?=$key==='personal'?'disabled':''?>> <?=$key==='personal'?'Included':'Enable'?></label><?php if($key==='personal'):?><input type="hidden" name="preset_enabled[personal]" value="1"><?php endif;?></td>
                    <td><strong><?=H::e($type['name'])?></strong><br><span class="muted"><?=H::e($key)?></span></td>
                    <td><?php if($key==='personal'):?><span class="muted">$0.00 included</span><input type="hidden" name="preset_price[personal]" value="0.00"><?php else:?><input type="number" step="0.01" min="0" name="preset_price[<?=H::e($key)?>]" value="<?=H::e($preset['price']??'0.00')?>"><?php endif;?></td>
                    <td><textarea name="preset_description[<?=H::e($key)?>]" rows="2"><?=H::e($preset['description']??'')?></textarea></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <button class="btn">Save License Presets</button>
    </form>
</section>
