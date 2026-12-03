<header class="dashboard-heading">
    <div>
        <h1>My Assigned Shops</h1>
        <p class="muted">Manage the Creative Moth shops you assist.</p>
    </div>
    <a class="btn secondary" href="/dashboard">
        My Personal Dashboard
    </a>
</header>

<?php if (!$shops): ?>
    <section class="card empty-state">
        <h2>No assigned shops</h2>
        <p>Accepted Shop Assistant invitations will appear here.</p>
    </section>
<?php else: ?>
    <div class="dashboard-grid">
        <?php foreach ($shops as $shop): ?>
            <section class="card">
                <?php if (!empty($shop['avatar_path'])): ?>
                    <img class="thumb"
                        src="<?=H::e($shop['avatar_path'])?>"
                        alt="<?=H::e($shop['display_name'])?>">
                <?php endif; ?>

                <h2><?=H::e($shop['display_name'])?></h2>
                <p class="muted">Shop Assistant</p>

                <a class="btn"
                   href="/dashboard/shop-assistant/<?=(int)$shop['id']?>">
                    Open Workspace
                </a>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
