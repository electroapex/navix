<?php

/*
| Sidebar for every portal. Links come from portal_nav($portalRole).
*/

$sidebarImages = [
    'admin'      => ['Control tower', 'Every parcel, van and road in one place.'],
    'dispatcher' => ['Route smarter', 'Dijkstra and A* plan every run for you.'],
    'driver'     => ['Drive safe', 'Your stops are already in the best order.'],
    'customer'   => ['Ship with Navix', 'Watch your parcel move live on the map.']
];
$promo = $sidebarImages[$portalRole] ?? $sidebarImages['customer'];

?>
<aside class="sidebar" id="portal-sidebar" aria-label="<?= e(portal_role_label($portalRole)) ?> navigation">

    <a class="sidebar__brand" href="dashboard.php">
        <img src="<?= $base ?>assets/images/logo/dark_logo.jpg" alt="">
        <span>
            <strong>Navix</strong>
            <small><?= e(portal_role_label($portalRole)) ?> portal</small>
        </span>
    </a>

    <?php foreach (portal_nav($portalRole) as $groupLabel => $links): ?>
        <div class="sidebar__group">
            <div class="sidebar__label"><?= e($groupLabel) ?></div>
            <?php foreach ($links as $key => $link): ?>
                <a href="<?= e($link[0]) ?>"
                   class="sidebar__link<?= $activePage === $key ? ' is-active' : '' ?>"
                   <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
                    <?= navix_icon($link[1]) ?>
                    <span><?= e($link[2]) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <div class="sidebar__promo" style="background-image: url('<?= $base ?>assets/images/illustrations/dark_truck.jpg')">
        <strong><?= e($promo[0]) ?></strong>
        <span><?= e($promo[1]) ?></span>
    </div>

    <a class="sidebar__link sidebar__logout" href="<?= $base ?>frontend/pages/auth/logout.php">
        <?= navix_icon('logout') ?>
        <span>Sign out</span>
    </a>

</aside>
