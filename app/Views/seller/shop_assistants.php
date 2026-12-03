<header class="dashboard-heading">
    <div>
        <h1>Shop Assistants</h1>
        <p class="muted"><?=H::e($shop['display_name'])?></p>
    </div>
    <a href="/seller/store">Back to Store Settings</a>
</header>

<section class="card page-section">
    <h2><?=$used?> of 3 assistant slots used</h2>
    <p>Invite registered Creative Moth members to help manage your shop without sharing your login details.</p>
    <p>Pending invitations count toward your three available slots. Invitations expire after seven days.</p>
    <div class="notice">
        Assistants cannot access your personal account, banking information, earnings, payouts, tax documents or assistant management settings.
    </div>
</section>

<?php if($inviteUrl!==''): ?>
<section class="card page-section">
    <h2>Your Invitation Link</h2>
    <p>Copy this link and send it to your intended assistant. This link is displayed only once.</p>
    <input id="assistant-invite-link" type="text"
        readonly value="<?=H::e($inviteUrl)?>"
        style="width:100%"
        onclick="this.select()">
    <button type="button" class="btn"
        onclick="const el=document.getElementById('assistant-invite-link');el.select();navigator.clipboard.writeText(el.value).then(()=>{this.textContent='Copied!'}).catch(()=>{this.textContent='Select and copy the link'})">
        Copy Invitation Link
    </button>
</section>
<?php endif; ?>

<?php if($used<3): ?>
<section class="card page-section">
    <h2>Invite a Shop Assistant</h2>
    <form method="post" action="/seller/shop-assistants/invite" class="form">
        <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
        <label>Registered email address
            <input type="email" name="email" maxlength="190" required>
        </label>

        <h3>Allowed Permissions</h3>

        <?php foreach($permissions as $key=>$label): ?>
            <label>
                <input type="checkbox" name="permissions[]" value="<?=H::e($key)?>">
                <?=H::e($label)?>
            </label>
        <?php endforeach; ?>

        <button class="btn">Generate Invitation Link</button>
    </form>
</section>
<?php endif; ?>

<section class="page-section">
    <h2>Manage Assistants</h2>

    <?php if(!$assistants): ?>
        <div class="card empty-state">No shop assistants yet.</div>
    <?php endif; ?>

    <?php foreach($assistants as $assistant): ?>
        <article class="card page-section">
            <h3><?=H::e($assistant['name'])?></h3>
            <p><?=H::e($assistant['email'])?></p>
            <p class="status-badge">
                <?= $assistant['expired']
                    ? 'Expired'
                    : H::e(ucfirst($assistant['status'])) ?>
            </p>

            <?php if($assistant['status']==='pending'): ?>
                <p class="muted">
                    Expires: <?=H::e($assistant['expires_at'])?>
                </p>
            <?php endif; ?>

            <?php if(!$assistant['expired']): ?>
            <form method="post" class="form"
                action="/seller/shop-assistants/<?=(int)$assistant['id']?>/permissions">
                <input type="hidden" name="_csrf" value="<?=H::csrf()?>">

                <?php foreach($permissions as $key=>$label): ?>
                    <label>
                        <input type="checkbox" name="permissions[]"
                            value="<?=H::e($key)?>"
                            <?=in_array($key,$assistant['permissions'],true)?'checked':''?>>
                        <?=H::e($label)?>
                    </label>
                <?php endforeach; ?>

                <button class="btn">Save Permissions</button>
            </form>
            <?php endif; ?>

            <form method="post"
                action="/seller/shop-assistants/<?=(int)$assistant['id']?>/revoke">
                <input type="hidden" name="_csrf" value="<?=H::csrf()?>">
                <button class="btn danger"
                    onclick="return confirm('Remove this assistant and revoke their access?')">
                    <?=$assistant['status']==='pending'?'Cancel Invitation':'Remove Assistant'?>
                </button>
            </form>
        </article>
    <?php endforeach; ?>
</section>


<section class="card page-section" id="assistant-activity">

    <h2>Shop Assistant Activity</h2>

    <p class="muted">
        Review changes made through your Shop Assistant system.
        History remains available after an assistant is removed.
    </p>

    <?php if(empty($activity)): ?>

        <p>No assistant activity recorded yet.</p>

    <?php else: ?>

        <p><?=number_format($activityCount)?> recorded actions</p>

        <div class="responsive-table">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Performed By</th>
                        <th>Action</th>
                        <th>Item</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach($activity as $event): ?>
                    <tr>
                        <td><?=H::e($event['created_at'])?></td>

                        <td>
                            <?=H::e($event['actor_name']
                                ??'Former or removed user')?>
                        </td>

                        <td>
                            <?=H::e(ucwords(str_replace(
                                '_',' ',$event['action']
                            )))?>
                        </td>

                        <td>
                            <?php if(
                                $event['entity_type']==='product'
                                && !empty($event['product_title'])
                            ): ?>

                                <?=H::e($event['product_title'])?>

                            <?php elseif(!empty($event['entity_type'])): ?>

                                <?=H::e(ucwords(str_replace(
                                    '_',' ',$event['entity_type']
                                )))?>

                                <?php if(!empty($event['entity_id'])): ?>
                                    #<?=(int)$event['entity_id']?>
                                <?php endif; ?>

                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if($activityPages>1): ?>
            <nav class="tabs" aria-label="Activity history pagination">

                <?php if($activityPage>1): ?>
                    <a href="?activity_page=<?=$activityPage-1?>#assistant-activity">
                        Previous
                    </a>
                <?php endif; ?>

                <span>
                    Page <?=$activityPage?> of <?=$activityPages?>
                </span>

                <?php if($activityPage<$activityPages): ?>
                    <a href="?activity_page=<?=$activityPage+1?>#assistant-activity">
                        Next
                    </a>
                <?php endif; ?>

            </nav>
        <?php endif; ?>

    <?php endif; ?>

</section>
