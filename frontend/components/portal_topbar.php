<?php

/*
| Topbar: page title, notifications, theme toggle, signed-in user.
*/

?>
<header class="topbar">

    <div class="topbar__title">
        <button type="button" class="icon-btn menu-btn" data-sidebar-toggle aria-controls="portal-sidebar" aria-expanded="false" aria-label="Open menu">
            <?= navix_icon('layers') ?>
        </button>
        <div>
            <h1><?= e($pageTitle) ?></h1>
            <?php if (!empty($pageSubtitle)): ?>
                <p><?= e($pageSubtitle) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="topbar__actions">

        <div class="notif" data-notif>
            <button type="button" class="icon-btn" data-notif-toggle aria-haspopup="true" aria-expanded="false" aria-label="Notifications">
                <?= navix_icon('bell') ?>
                <span class="badge" data-notif-count hidden>0</span>
            </button>
            <div class="notif__panel" role="region" aria-label="Notifications">
                <div class="notif__head">
                    <strong>Notifications</strong>
                    <button type="button" class="btn btn--ghost btn--sm" data-notif-read>Mark all read</button>
                </div>
                <div data-notif-list>
                    <div class="empty"><span>Loading…</span></div>
                </div>
            </div>
        </div>

        <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch theme" title="Switch theme">
            <span class="theme-icon--moon"><?= navix_icon('theme-moon') ?></span>
            <span class="theme-icon--sun"><?= navix_icon('theme-sun') ?></span>
        </button>

        <div class="user-chip">
            <span class="user-chip__avatar" aria-hidden="true"><?= e($portalInitial) ?></span>
            <div>
                <strong><?= e($portalName) ?></strong>
                <small><?= e(portal_role_label($portalRole)) ?></small>
            </div>
        </div>

    </div>

</header>
