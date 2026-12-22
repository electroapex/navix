<?php

/*
| Shared routes list + route detail (dispatcher and admin). Expects $portalUser.
*/

$routeId = (int) ($_GET['id'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$detail = $routeId > 0 ? DispatchService::getRouteDetail($routeId) : null;

$activePage = 'routes';
$pageTitle = $detail ? 'Route ' . $detail['route']['route_name'] : 'Routes';
$pageSubtitle = $detail ? 'Stops, live position and actions' : 'Every optimised delivery run';
$useMap = $detail !== null;
$pageScripts = $detail ? ['pages/route-detail.js'] : [];
$pageConfig = $detail ? ['routeId' => $routeId] : [];

ob_start();
?>

<?php if ($detail): $route = $detail['route']; ?>

    <div class="spread">
        <a class="btn btn--ghost btn--sm" href="routes.php"><?= navix_icon('arrow-right') ?> Back to routes</a>
        <div class="hstack">
            <?= statusPill($route['route_status']) ?>
            <?php if ($route['route_status'] === 'planned'): ?>
                <button class="btn btn--primary btn--sm" type="button" data-route-action="dispatch"><?= navix_icon('play') ?> Dispatch</button>
            <?php endif; ?>
            <?php if (in_array($route['route_status'], ['planned', 'dispatched'], true)): ?>
                <button class="btn btn--danger btn--sm" type="button" data-route-action="cancel">Cancel route</button>
            <?php endif; ?>
        </div>
    </div>

    <section class="grid grid-4">
        <?= stat_card('user', '', 'Driver', $route['driver_name'] ?? '—', $route['vehicle_type'] . ' ' . $route['vehicle_number']) ?>
        <?= stat_card('navigation', 'sky', 'Distance', $route['total_distance'] . ' km', 'Est. ' . $route['estimated_minutes'] . ' min') ?>
        <?= stat_card('cpu', 'green', Route::ALGORITHMS[$route['algorithm']], (int) $route['nodes_explored'] . ' hubs', 'explored in ' . $route['compute_ms'] . ' ms') ?>
        <?= stat_card('map-pin', 'amber', 'Stops', (int) $route['done_count'] . ' / ' . (int) $route['stop_count'], 'Optimised by ' . $route['optimize_by']) ?>
    </section>

    <section class="grid grid-main">
        <div class="card">
            <div class="card__head"><div><h2>Route map</h2><p id="route-live-caption">Live position refreshes every 4 seconds</p></div><span class="pill pill--live hidden" id="live-badge">LIVE</span></div>
            <div class="map map--tall" id="route-map"></div>
        </div>
        <div class="card">
            <div class="card__head"><div><h2>Stops</h2><p>In optimised order</p></div></div>
            <div class="card__body">
                <ol class="stops" id="route-stops">
                    <?php foreach ($detail['stops'] as $stop): ?>
                        <li class="stop is-<?= e($stop['stop_status']) ?>">
                            <span class="stop__num"><?= (int) $stop['stop_order'] ?></span>
                            <div><strong><?= e($stop['receiver_name']) ?> · <span class="mono"><?= e($stop['tracking_number']) ?></span></strong><small><?= e($stop['hub_name']) ?> · <?= e($stop['address']) ?></small></div>
                            <div class="stop__meta"><?= statusPill($stop['stop_status']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </section>

<?php else: $routes = DispatchService::getRoutes($statusFilter); ?>

    <section class="card reveal">
        <div class="card__head">
            <form class="toolbar" method="get">
                <select class="select" name="status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <?php foreach (Route::STATUSES as $option): ?>
                        <option value="<?= e($option) ?>"<?= $statusFilter === $option ? ' selected' : '' ?>><?= e(formatStatus($option)) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php if ($portalUser['role'] === 'dispatcher'): ?><a class="btn btn--primary" href="planning.php"><?= navix_icon('plus') ?> Plan a route</a><?php endif; ?>
        </div>
        <div class="card__body--flush">
            <?php if (count($routes) === 0): ?>
                <?= empty_state('route', 'No routes yet', 'Optimised routes appear here after planning.') ?>
            <?php else: ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Route</th><th>Driver / vehicle</th><th>Stops</th><th>Distance</th><th>Algorithm</th><th>Created</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($routes as $route): ?>
                        <tr>
                            <td class="mono"><?= e($route['route_name']) ?></td>
                            <td><?= e($route['driver_name'] ?? '—') ?><div class="muted"><?= e($route['vehicle_type'] . ' ' . $route['vehicle_number']) ?></div></td>
                            <td><?= (int) $route['done_count'] ?> / <?= (int) $route['stop_count'] ?></td>
                            <td><?= e($route['total_distance']) ?> km<div class="muted"><?= e($route['estimated_minutes']) ?> min</div></td>
                            <td><?= e(Route::ALGORITHMS[$route['algorithm']]) ?><div class="muted"><?= (int) $route['nodes_explored'] ?> hubs · <?= e($route['compute_ms']) ?> ms</div></td>
                            <td><?= e(formatDate($route['created_at'], 'd M, h:i A')) ?></td>
                            <td><?= statusPill($route['route_status']) ?></td>
                            <td class="text-right"><a class="btn btn--ghost btn--sm" href="routes.php?id=<?= (int) $route['id'] ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </section>

<?php endif; ?>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
