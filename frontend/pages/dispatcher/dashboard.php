<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('dispatcher');
$overview = AnalyticsService::getOverview();
$pending = DaoFactory::getParcelDao()->findPending();
$activeRoutes = DaoFactory::getRouteDao()->findActive();
$plannedRoutes = DaoFactory::getRouteDao()->findFiltered('planned', 10);

$activePage = 'dashboard';
$pageTitle = 'Dispatch Dashboard';
$pageSubtitle = 'Plan, dispatch and monitor delivery runs';
$useMap = true;
$pageScripts = ['pages/fleet-live.js'];
$pageConfig = ['fleetMapId' => 'fleet-map', 'fleetListId' => 'fleet-list'];

ob_start();
?>

<?= portal_banner(
    'Dispatcher control',
    count($pending) . ' parcels are waiting for a route.',
    'Select parcels, pick a driver and let Dijkstra or A* find the shortest road path between every stop.',
    '<a class="btn btn--primary" href="planning.php">' . navix_icon('route') . ' Plan a route</a><a class="btn btn--outline-light" href="lab.php">' . navix_icon('search') . ' Algorithm Lab</a>'
) ?>

<section class="grid grid-4">
    <?= stat_card('parcel', 'amber', 'Waiting for route', count($pending)) ?>
    <?= stat_card('truck', '', 'Vans on the road', count($activeRoutes)) ?>
    <?= stat_card('user', 'green', 'Drivers available', $overview['drivers']['available'], $overview['drivers']['busy'] . ' busy') ?>
    <?= stat_card('box', 'sky', 'Vehicles available', $overview['vehicles']['available'], $overview['vehicles']['maintenance'] . ' in maintenance') ?>
</section>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head">
            <div><h2>Live fleet</h2><p>Updates every 5 seconds</p></div>
            <a class="btn btn--ghost btn--sm" href="live.php">Full screen</a>
        </div>
        <div class="map" id="fleet-map"></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>On the road</h2><p>Progress of active routes</p></div></div>
        <div class="card__body"><div class="stops" id="fleet-list"></div></div>
    </div>
</section>

<section class="grid grid-2">
    <div class="card reveal">
        <div class="card__head"><div><h2>Planning queue</h2><p>Urgent first, then oldest</p></div><a class="btn btn--primary btn--sm" href="planning.php">Plan</a></div>
        <div class="card__body--flush">
            <?php if (count($pending) === 0): ?>
                <?= empty_state('success', 'Queue is empty', 'Every parcel is on a route.') ?>
            <?php else: ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Tracking</th><th>Destination</th><th>Priority</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($pending, 0, 6) as $parcel): ?>
                        <tr>
                            <td class="mono"><?= e($parcel['tracking_number']) ?></td>
                            <td><?= e($parcel['delivery_hub_name']) ?><div class="muted"><?= e($parcel['receiver_name']) ?></div></td>
                            <td><?= statusPill($parcel['priority']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Planned, not dispatched</h2><p>Ready to hand to drivers</p></div><a class="btn btn--ghost btn--sm" href="routes.php?status=planned">All</a></div>
        <div class="card__body--flush">
            <?php if (count($plannedRoutes) === 0): ?>
                <?= empty_state('route', 'No planned routes', 'Saved routes that are not yet dispatched show here.') ?>
            <?php else: ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Route</th><th>Driver</th><th>Stops</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($plannedRoutes as $route): ?>
                        <tr>
                            <td class="mono"><?= e($route['route_name']) ?></td>
                            <td><?= e($route['driver_name']) ?></td>
                            <td><?= (int) $route['stop_count'] ?></td>
                            <td class="text-right"><a class="btn btn--ghost btn--sm" href="routes.php?id=<?= (int) $route['id'] ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
