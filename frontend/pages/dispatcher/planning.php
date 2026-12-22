<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('dispatcher');
$pending = DaoFactory::getParcelDao()->findPending();
$drivers = FleetService::getDrivers();
$vehicles = FleetService::getVehicles();
$availableDriverCount = 0;
$availableVehicleCount = 0;
$priorityCounts = ['urgent' => 0, 'high' => 0, 'normal' => 0];

foreach ($drivers as $driverRow) {
    if ($driverRow['availability'] === 'available' && $driverRow['account_status'] === 'active' && empty($driverRow['active_route_id'])) {
        $availableDriverCount++;
    }
}

foreach ($vehicles as $vehicleRow) {
    if ($vehicleRow['status'] === 'available' && empty($vehicleRow['active_route_id'])) {
        $availableVehicleCount++;
    }
}

foreach ($pending as $pendingParcel) {
    $priorityKey = $pendingParcel['priority'];

    if (isset($priorityCounts[$priorityKey])) {
        $priorityCounts[$priorityKey]++;
    }
}

$activePage = 'planning';
$pageTitle = 'Plan a Route';
$pageSubtitle = 'Multi-stop optimisation: Graph + Min-Heap + Dijkstra / A* + 2-opt';
$useMap = true;
$pageScripts = ['pages/dispatch-planning.js'];

ob_start();
?>

<section class="grid grid-side">

    <form class="card reveal" id="plan-form">
        <div class="card__head">
            <div><h2>1 · Parcels</h2><p><span id="selected-count">0</span> of <?= count($pending) ?> selected · urgent first</p></div>
            <?php if (count($pending) > 0): ?><button class="btn btn--ghost btn--sm" type="button" id="select-all">Select all</button><?php endif; ?>
        </div>
        <div class="card__body form">
            <?php if (count($pending) === 0): ?>
                <?= empty_state('success', 'No pending parcels', 'New bookings will appear here automatically.') ?>
            <?php else: ?>
                <div class="select-list">
                    <?php foreach ($pending as $parcel): ?>
                        <label class="select-item" data-priority="<?= e($parcel['priority']) ?>">
                            <input type="checkbox" name="parcel_ids" value="<?= (int) $parcel['id'] ?>">
                            <span>
                                <strong><?= e($parcel['delivery_hub_name']) ?></strong>
                                <small><span class="mono"><?= e($parcel['tracking_number']) ?></span> · <?= e($parcel['receiver_name']) ?> · <?= e($parcel['weight']) ?> kg</small>
                            </span>
                            <?= statusPill($parcel['priority']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="hstack" style="flex-wrap:wrap">
                    <span class="pill pill--urgent">Urgent <?= (int) $priorityCounts['urgent'] ?></span>
                    <span class="pill pill--high">Express <?= (int) $priorityCounts['high'] ?></span>
                    <span class="pill pill--normal">Standard <?= (int) $priorityCounts['normal'] ?></span>
                    <?php if ($priorityCounts['urgent'] + $priorityCounts['high'] > 0): ?>
                        <button class="btn btn--ghost btn--sm" type="button" id="select-priority">Select urgent + express</button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <span class="eyebrow">2 · Algorithm</span>
            <div class="segmented" role="radiogroup" aria-label="Shortest path algorithm">
                <?php foreach (Route::ALGORITHMS as $value => $label): ?>
                    <label><input type="radio" name="algorithm" value="<?= e($value) ?>"<?= $value === 'astar' ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
                <?php endforeach; ?>
            </div>
            <div class="segmented" role="radiogroup" aria-label="Optimise by">
                <label><input type="radio" name="optimize_by" value="distance" checked><span>Shortest km</span></label>
                <label><input type="radio" name="optimize_by" value="time"><span>Fastest (traffic)</span></label>
            </div>

            <span class="eyebrow">3 · Driver &amp; vehicle</span>
            <div class="form-row">
                <div class="field">
                    <label for="driver_id">Driver</label>
                    <select class="select" id="driver_id" name="driver_id">
                        <option value="">Choose…</option>
                        <?php foreach ($drivers as $driver): ?>
                            <?php
                            $driverFree = $driver['availability'] === 'available' && $driver['account_status'] === 'active' && empty($driver['active_route_id']);
                            $driverState = !empty($driver['active_route_id']) ? 'On route' : formatStatus($driver['availability']);
                            ?>
                            <option value="<?= (int) $driver['id'] ?>" data-capacity="<?= (int) $driver['capacity'] ?>"<?= $driverFree ? '' : ' disabled' ?>><?= e($driver['full_name']) ?> (cap <?= (int) $driver['capacity'] ?><?= $driverFree ? '' : ' · ' . e($driverState) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($drivers) === 0): ?>
                        <small>No driver records exist yet. Ask an administrator to add a driver.</small>
                    <?php elseif ($availableDriverCount === 0): ?>
                        <small>No driver is available right now. Drivers stay busy until their route is completed or cancelled.</small>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label for="vehicle_id">Vehicle</label>
                    <select class="select" id="vehicle_id" name="vehicle_id">
                        <option value="">Choose…</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <?php
                            $vehicleFree = $vehicle['status'] === 'available' && empty($vehicle['active_route_id']);
                            $vehicleState = !empty($vehicle['active_route_id']) ? 'On route' : formatStatus($vehicle['status']);
                            ?>
                            <option value="<?= (int) $vehicle['id'] ?>" data-capacity="<?= (int) $vehicle['capacity'] ?>"<?= $vehicleFree ? '' : ' disabled' ?>><?= e($vehicle['vehicle_type'] . ' ' . $vehicle['vehicle_number']) ?> (cap <?= (int) $vehicle['capacity'] ?><?= $vehicleFree ? '' : ' · ' . e($vehicleState) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($vehicles) === 0): ?>
                        <small>No vehicles exist yet. Ask an administrator to add a vehicle.</small>
                    <?php elseif ($availableVehicleCount === 0): ?>
                        <small>No vehicle is free right now. <a href="routes.php?status=planned">Cancel or finish a planned route</a> to release one.</small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="alert alert--info" id="capacity-note" role="status">
                Select parcels, a driver and a vehicle to see the available capacity.
            </div>
            <label class="check"><input type="checkbox" id="dispatch_now" checked> Dispatch to the driver immediately</label>

            <div class="hstack">
                <button class="btn btn--ghost" type="button" id="preview-btn"><?= navix_icon('cpu') ?> Optimise &amp; preview</button>
                <button class="btn btn--primary" type="submit" id="create-btn" disabled><?= navix_icon('check') ?> Create route</button>
            </div>
        </div>
    </form>

    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <div class="card__head">
                <div><h2>Optimised route</h2><p id="preview-caption">Select parcels and press "Optimise &amp; preview"</p></div>
            </div>
            <div class="map map--tall" id="plan-map"></div>
        </div>

        <div class="grid grid-2">
            <div class="card reveal">
                <div class="card__head"><div><h2>Algorithm metrics</h2><p>From the PHP engine on the server</p></div></div>
                <div class="card__body">
                    <dl class="kv" id="metrics">
                        <dt>Total distance</dt><dd>—</dd>
                        <dt>Estimated time</dt><dd>—</dd>
                        <dt>Hubs explored</dt><dd>—</dd>
                        <dt>Heap operations</dt><dd>—</dd>
                        <dt>Path searches</dt><dd>—</dd>
                        <dt>Compute time</dt><dd>—</dd>
                        <dt>2-opt saving</dt><dd>—</dd>
                        <dt>Parcels / load</dt><dd>—</dd>
                        <dt>Vehicle utilization</dt><dd id="metric-util">—</dd>
                        <dt>COD to collect</dt><dd>—</dd>
                    </dl>
                </div>
            </div>
            <div class="card reveal">
                <div class="card__head"><div><h2>Stop order</h2><p>Depot first, then each stop</p></div></div>
                <div class="card__body"><ol class="stops" id="preview-stops"><li class="text-muted">No preview yet.</li></ol></div>
            </div>
        </div>
    </div>

</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
