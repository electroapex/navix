<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('driver');
$driver = DriverService::getDriverForUser((int) $portalUser['id']);
$history = $driver ? DriverService::getHistory((int) $driver['id']) : [];

$totalKm = 0;
$totalStops = 0;

foreach ($history as $trip) {
    if ($trip['route_status'] === 'completed') {
        $totalKm += (float) $trip['total_distance'];
        $totalStops += (int) $trip['stop_count'];
    }
}

$activePage = 'history';
$pageTitle = 'Trip History';
$pageSubtitle = 'Your completed and cancelled routes';

ob_start();
?>

<section class="grid grid-3">
    <?= stat_card('route', '', 'Trips', count($history)) ?>
    <?= stat_card('navigation', 'sky', 'Distance driven', number_format($totalKm, 1) . ' km') ?>
    <?= stat_card('success', 'green', 'Stops served', $totalStops) ?>
</section>

<section class="card reveal">
    <div class="card__head"><div><h2>Past routes</h2></div></div>
    <div class="card__body--flush">
        <?php if (count($history) === 0): ?>
            <?= empty_state('calendar', 'No trips yet', 'Finished routes will be listed here.') ?>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Route</th><th>Vehicle</th><th>Stops</th><th>Distance</th><th>Algorithm</th><th>Finished</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($history as $trip): ?>
                    <tr>
                        <td class="mono"><?= e($trip['route_name']) ?></td>
                        <td><?= e($trip['vehicle_type'] . ' ' . $trip['vehicle_number']) ?></td>
                        <td><?= (int) $trip['done_count'] ?> / <?= (int) $trip['stop_count'] ?></td>
                        <td><?= e($trip['total_distance']) ?> km</td>
                        <td><?= e(Route::ALGORITHMS[$trip['algorithm']] ?? $trip['algorithm']) ?></td>
                        <td><?= e(formatDate($trip['completed_at'] ?? $trip['created_at'])) ?></td>
                        <td><?= statusPill($trip['route_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
