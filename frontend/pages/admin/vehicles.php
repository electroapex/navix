<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');

handle_portal_post(function ($input) {
    return FleetController::saveVehicle($input);
});

$vehicles = FleetService::getVehicles();
$counts = DaoFactory::getVehicleDao()->countByStatus();

$activePage = 'vehicles';
$pageTitle = 'Vehicles';
$pageSubtitle = 'Fleet capacity and maintenance';
$pageScripts = ['pages/admin-forms.js'];

ob_start();
?>

<section class="grid grid-3">
    <?= stat_card('check', 'green', 'Available', $counts['available']) ?>
    <?= stat_card('truck', '', 'On a route', $counts['in_use']) ?>
    <?= stat_card('settings', 'red', 'Maintenance', $counts['maintenance']) ?>
</section>

<section class="card reveal">
    <div class="card__head"><div><h2>Fleet</h2><p>Vans on a route are locked as "in use" until the route ends</p></div><button class="btn btn--primary" type="button" data-new-form="vehicle-form"><?= navix_icon('plus') ?> Add vehicle</button></div>
    <div class="card__body--flush"><div class="table-wrap"><table class="table">
        <thead><tr><th>Number</th><th>Type</th><th>Capacity</th><th>Trips</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($vehicles as $vehicle): ?>
            <tr>
                <td class="mono"><?= e($vehicle['vehicle_number']) ?></td>
                <td><?= e($vehicle['vehicle_type']) ?></td>
                <td><?= (int) $vehicle['capacity'] ?> parcels</td>
                <td><?= (int) $vehicle['trip_count'] ?></td>
                <td><?= statusPill($vehicle['status']) ?></td>
                <td class="text-right"><button class="btn btn--ghost btn--sm" type="button" data-fill-form="vehicle-form" data-record='<?= e(json_encode(['vehicle_id' => $vehicle['id'], 'vehicle_number' => $vehicle['vehicle_number'], 'vehicle_type' => $vehicle['vehicle_type'], 'capacity' => $vehicle['capacity'], 'status' => $vehicle['status']])) ?>'><?= navix_icon('edit', 'sm') ?> Edit</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</section>

<dialog class="modal" id="vehicle-modal">
    <form method="post" id="vehicle-form" data-modal="vehicle-modal">
        <?= csrf_field() ?>
        <input type="hidden" name="vehicle_id" value="0">
        <div class="modal__head"><h2 data-form-title data-new-title="Add vehicle" data-edit-title="Edit vehicle">Add vehicle</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="form-row">
                <div class="field"><label>Registration number</label><input class="input" name="vehicle_number" required placeholder="LEA-1234"></div>
                <div class="field"><label>Type</label><select class="select" name="vehicle_type"><?php foreach (Vehicle::TYPES as $type): ?><option><?= e($type) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Capacity (parcels)</label><input class="input" type="number" name="capacity" min="1" max="500" value="25" required></div>
                <div class="field"><label>Status</label><select class="select" name="status"><option value="available">Available</option><option value="maintenance">Maintenance</option><option value="in_use">In use (set by dispatch)</option></select></div>
            </div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit">Save vehicle</button></div>
    </form>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
