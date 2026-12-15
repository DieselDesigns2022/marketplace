<header class="dashboard-heading">
    <div>
        <h1>My Assigned Shops</h1>
        <p class="muted">Manage the Creative Moth shops you assist.</p>
    </div>
    <a class="btn secondary" href="/dashboard">
        My Personal Dashboard
    </a>
</header>


<?php if(!empty($pendingInvitations)): ?>

<section class="card page-section">
    <h2>Pending Shop Assistant Invitations</h2>

    <p>Review your invitations and permissions before accepting.</p>

    <?php foreach($pendingInvitations as $pendingInvitation): ?>
        <div class="card page-section">

            <h3><?=H::e($pendingInvitation['display_name'])?></h3>

            <p class="muted">
                You have been invited to assist this shop.
            </p>

            <h4>Assigned Permissions</h4>

            <ul>
                <?php foreach($pendingInvitation['permissions'] as $permissionKey): ?>
                    <li><?=H::e($invitationPermissionLabels[$permissionKey]??$permissionKey)?></li>
                <?php endforeach; ?>
            </ul>

            <form method="post"
                  action="/dashboard/shop-assistant/accept/<?=(int)$pendingInvitation['assistant_id']?>">

                <input type="hidden" name="_csrf"
                       value="<?=H::csrf()?>">

                <button class="btn">
                    Accept Invitation
                </button>
            </form>

        </div>
    <?php endforeach; ?>

</section>

<?php endif; ?>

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
