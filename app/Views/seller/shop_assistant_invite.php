<h1>Shop Assistant Invitation</h1>

<section class="card page-section">
    <h2><?=H::e($invitation['display_name'])?></h2>

    <p>You have been invited to help manage this Creative Moth shop using your own account.</p>

    <h3>Your Assigned Permissions</h3>
    <ul>
        <?php foreach($selected as $key): ?>
            <?php if(isset($permissions[$key])): ?>
                <li><?=H::e($permissions[$key])?></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>

    <p>Your personal account remains separate from the shop you assist.</p>

    <form method="post">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <button class="btn">Accept Invitation</button>
        <a href="/dashboard">Not Now</a>
    </form>
</section>
