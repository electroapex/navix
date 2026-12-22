<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
$overview = AnalyticsService::getOverview();
$series = AnalyticsService::getDailySeries(30);
$destinations = AnalyticsService::getTopDestinations();
$performance = AnalyticsService::getDriverPerformance();
$algoStats = AnalyticsService::getAlgorithmStats();
$onTime = AnalyticsService::onTimeRate();
$slaRisk = AnalyticsService::getSlaRisk(12);
$openCod = SettlementService::openByDriver();
$settlements = SettlementService::history(8);
$sla = $overview['sla'];
$cod = $overview['cod'];
$maxDestination = 1;

foreach ($destinations as $row) {
    $maxDestination = max($maxDestination, (int) $row['total']);
}

$activePage = 'analytics';
$pageTitle = 'Analytics';
$pageSubtitle = 'Volume, revenue, drivers and algorithm performance';
$useChart = true;
$pageScripts = ['pages/admin-charts.js', 'pages/admin-reports.js'];
$pageConfig = ['charts' => ['daily' => $series, 'status' => $overview['parcels'], 'revenue' => true]];

ob_start();
?>

<section class="grid grid-4">
    <?= stat_card('wallet', 'amber', 'Booked revenue', money($overview['revenue']['total_revenue'])) ?>
    <?= stat_card('clock', (int) ($sla['overdue'] ?? 0) > 0 ? 'red' : 'green', 'On-time rate', $onTime . '%', (int) ($sla['overdue'] ?? 0) . ' overdue now') ?>
    <?= stat_card('wallet', 'sky', 'COD collected', money($cod['cod_collected'] ?? 0), money($cod['cod_outstanding'] ?? 0) . ' outstanding') ?>
    <?= stat_card('warning', (int) ($sla['returned'] ?? 0) > 0 ? 'red' : '', 'Returned (RTO)', (int) ($sla['returned'] ?? 0)) ?>
</section>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head"><div><h2>COD reconciliation</h2><p>Cash collected by riders, awaiting settlement</p></div>
            <a class="btn btn--ghost btn--sm" href="../../../api.php?route=reports/settlements"><?= navix_icon('box') ?> Export settlements</a></div>
        <div class="card__body--flush">
            <?php if (count($openCod) === 0): ?>
                <?= empty_state('success', 'All settled', 'No rider is holding unsettled COD cash right now.') ?>
            <?php else: ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Rider</th><th>Parcels</th><th>Expected</th><th>Collected</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($openCod as $row): ?>
                        <tr data-settle-row="<?= (int) $row['driver_id'] ?>">
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= (int) $row['parcel_count'] ?></td>
                            <td><?= e(money($row['total_expected'])) ?></td>
                            <td><strong><?= e(money($row['total_collected'])) ?></strong></td>
                            <td class="text-right"><button class="btn btn--primary btn--sm" type="button" data-settle="<?= (int) $row['driver_id'] ?>" data-name="<?= e($row['full_name']) ?>" data-amount="<?= e(money($row['total_collected'])) ?>">Settle cash</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>SLA at risk</h2><p>Overdue or due within 3 hours</p></div></div>
        <div class="card__body--flush">
            <?php if (count($slaRisk) === 0): ?>
                <?= empty_state('success', 'Nothing at risk', 'Every active parcel is within its promised window.') ?>
            <?php else: ?>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Tracking</th><th>Destination</th><th>Promised</th><th>SLA</th></tr></thead>
                    <tbody>
                    <?php foreach ($slaRisk as $p): ?>
                        <tr>
                            <td class="mono"><?= e($p['tracking_number']) ?></td>
                            <td><?= e($p['delivery_hub_name'] ?? '—') ?></td>
                            <td class="muted"><?= e(formatDate($p['promised_at'], 'd M, h:i A')) ?></td>
                            <td><?= sla_badge(Parcel::slaState($p)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (count($settlements) > 0): ?>
<section class="card reveal">
    <div class="card__head"><div><h2>Recent COD settlements</h2></div></div>
    <div class="card__body--flush"><div class="table-wrap"><table class="table">
        <thead><tr><th>Reference</th><th>Rider</th><th>Parcels</th><th>Collected</th><th>Settled by</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($settlements as $s): ?>
            <tr><td class="mono"><?= e($s['reference']) ?></td><td><?= e($s['driver_name']) ?></td><td><?= (int) $s['parcel_count'] ?></td><td><?= e(money($s['total_collected'])) ?></td><td><?= e($s['settled_by_name'] ?? '—') ?></td><td class="muted"><?= e(formatDate($s['created_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</section>
<?php endif; ?>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head"><div><h2>Last 30 days</h2><p>Bookings (bars) and revenue (line)</p></div></div>
        <div class="card__body"><div class="chart-box" style="height:320px"><canvas id="chart-daily"></canvas></div></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Status mix</h2></div></div>
        <div class="card__body"><div class="chart-box" style="height:320px"><canvas id="chart-status"></canvas></div></div>
    </div>
</section>

<section class="grid grid-3">
    <div class="card reveal">
        <div class="card__head"><div><h2>Top destinations</h2></div></div>
        <div class="card__body bar-list">
            <?php foreach ($destinations as $row): ?>
                <div class="bar-list__row"><span><?= e($row['name']) ?></span><div class="bar-list__track"><span style="width: <?= (int) round(((int) $row['total'] / $maxDestination) * 100) ?>%"></span></div><b><?= (int) $row['total'] ?></b></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Driver performance</h2></div></div>
        <div class="card__body--flush"><div class="table-wrap"><table class="table">
            <thead><tr><th>Driver</th><th>Delivered</th><th>Failed</th></tr></thead>
            <tbody>
            <?php foreach ($performance as $row): ?>
                <tr><td><?= e($row['full_name']) ?></td><td><?= (int) $row['delivered'] ?></td><td><?= (int) $row['failed'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (count($performance) === 0): ?><tr><td colspan="3" class="muted">No deliveries yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Algorithms in production</h2><p>Saved routes only</p></div></div>
        <div class="card__body">
            <?php if (count($algoStats) === 0): ?>
                <p class="text-muted">No routes yet.</p>
            <?php else: ?>
                <dl class="kv">
                    <?php foreach ($algoStats as $row): ?>
                        <dt><?= e(Route::ALGORITHMS[$row['algorithm']]) ?></dt><dd><?= (int) $row['routes'] ?> routes</dd>
                        <dt>&nbsp; avg hubs explored</dt><dd><?= round((float) $row['avg_nodes']) ?></dd>
                        <dt>&nbsp; avg compute</dt><dd><?= round((float) $row['avg_ms'], 2) ?> ms</dd>
                        <dt>&nbsp; total distance</dt><dd><?= round((float) $row['total_km'], 1) ?> km</dd>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </div>
    </div>
</section>

<dialog class="modal" id="settle-modal" style="width:min(460px,calc(100vw - 32px))">
    <div class="modal__head"><h2>Settle collected cash</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
    <div class="modal__body">
        <p id="settle-message"></p>
        <p class="text-muted" style="font-size:.8rem">This marks the cash as handed in and groups every unpaid COD delivery for this rider into one settlement batch.</p>
    </div>
    <div class="modal__foot">
        <button class="btn btn--ghost" type="button" data-modal-close>Cancel</button>
        <button class="btn btn--primary" type="button" id="settle-confirm"><?= navix_icon('check') ?> Settle cash</button>
    </div>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
