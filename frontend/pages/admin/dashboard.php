<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
$overview = AnalyticsService::getOverview();
$series = AnalyticsService::getDailySeries(14);
$activity = AnalyticsService::getRecentActivity(5);

$activePage = 'dashboard';
$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Operations overview for the whole Navix network';
$useMap = true;
$useChart = true;
$pageScripts = ['pages/fleet-live.js', 'pages/admin-charts.js'];
$pageConfig = [
    'fleetMapId'  => 'fleet-map',
    'fleetListId' => null,
    'charts'      => [
        'daily'  => $series,
        'status' => $overview['parcels']
    ]
];

ob_start();
?>

<?= portal_banner(
    'Control tower',
    'Good ' . (date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening')) . ', ' . explode(' ', $portalUser['full_name'])[0] . '.',
    $overview['active_parcels'] . ' parcels are moving through the network and ' . $overview['routes']['in_progress'] . ' route(s) are on the road right now.',
    '<a class="btn btn--primary" href="live.php">' . navix_icon('map') . ' Live fleet</a><a class="btn btn--outline-light" href="analytics.php">' . navix_icon('layers') . ' Analytics</a>'
) ?>

<section class="grid grid-4">
    <?= stat_card('parcel', '', 'Total parcels', $overview['total_parcels'], $overview['parcels']['pending'] . ' waiting for a route') ?>
    <?= stat_card('truck', 'sky', 'In the network', $overview['active_parcels'], $overview['routes']['in_progress'] . ' routes in progress') ?>
    <?= stat_card('success', 'green', 'Success rate', $overview['success_rate'] . '%', $overview['parcels']['delivered'] . ' delivered') ?>
    <?= stat_card('wallet', 'amber', 'Revenue earned', money($overview['revenue']['earned']), money($overview['revenue']['total_revenue']) . ' booked') ?>
</section>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head"><div><h2>Bookings, last 14 days</h2><p>Parcels per day</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chart-daily" aria-label="Bookings per day"></canvas></div></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Parcel status</h2><p>Across all customers</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chart-status" aria-label="Parcels by status"></canvas></div></div>
    </div>
</section>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head"><div><h2>Live fleet</h2><p id="fleet-caption">Loading…</p></div><a class="btn btn--ghost btn--sm" href="live.php">Open</a></div>
        <div class="map" id="fleet-map"></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Latest events</h2><p>Across every parcel</p></div></div>
        <div class="card__body">
            <ul class="timeline">
                <?php foreach ($activity as $event): ?>
                    <li class="is-<?= e(statusClass($event['status'])) ?>">
                        <strong><?= e(formatStatus($event['status'])) ?> · <span class="mono"><?= e($event['tracking_number']) ?></span></strong>
                        <p><?= e($event['description']) ?></p>
                        <time><?= e(timeAgo($event['event_time'])) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<section class="grid grid-4">
    <?= stat_card('user', '', 'Customers', $overview['users']['customer']) ?>
    <?= stat_card('route', 'sky', 'Dispatchers', $overview['users']['dispatcher']) ?>
    <?= stat_card('truck', 'green', 'Drivers', $overview['users']['driver'], $overview['drivers']['available'] . ' available now') ?>
    <?= stat_card('navigation', 'amber', 'GPS pings today', $overview['pings_today']) ?>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
