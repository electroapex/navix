<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');

handle_portal_post(function ($input) use ($portalUser) {
    if (($input['action'] ?? '') === 'toggle') {
        return AccountService::toggleStatus((int) ($input['user_id'] ?? 0), (int) $portalUser['id']);
    }

    return FleetController::saveDriver($input);
});

$search = trim((string) ($_GET['search'] ?? ''));
$drivers = FleetService::getDrivers($search);

$activePage = 'drivers';
$pageTitle = 'Drivers';
$pageSubtitle = 'Driver accounts, licences and availability';
$pageScripts = ['pages/admin-forms.js'];

ob_start();
?>

<section class="card reveal">
    <div class="card__head">
        <form class="toolbar" method="get"><input class="input input--search" type="search" name="search" value="<?= e($search) ?>" placeholder="Name, email or licence"><button class="btn btn--ghost" type="submit">Search</button></form>
        <button class="btn btn--primary" type="button" data-new-form="driver-form"><?= navix_icon('plus') ?> Add driver</button>
    </div>
    <div class="card__body--flush">
        <?php if (count($drivers) === 0): ?>
            <?= empty_state('truck', 'No drivers found', 'Add your first driver.') ?>
        <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Driver</th><th>Licence</th><th>Capacity</th><th>Availability</th><th>Last seen</th><th>Account</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($drivers as $driver): ?>
                <tr>
                    <td><strong><?= e($driver['full_name']) ?></strong><div class="muted"><?= e($driver['email']) ?> · <?= e($driver['phone']) ?></div></td>
                    <td class="mono"><?= e($driver['license_number']) ?></td>
                    <td><?= (int) $driver['capacity'] ?></td>
                    <td><?= statusPill($driver['availability']) ?><?php if ($driver['active_route_id']): ?><div class="muted"><a href="routes.php?id=<?= (int) $driver['active_route_id'] ?>">On a route</a></div><?php endif; ?></td>
                    <td class="muted"><?= $driver['last_seen_at'] ? e(timeAgo($driver['last_seen_at'])) : 'Never' ?></td>
                    <td><?= statusPill($driver['account_status']) ?></td>
                    <td>
                        <div class="actions">
                            <button class="btn btn--ghost btn--sm" type="button" data-fill-form="driver-form" data-record='<?= e(json_encode(['driver_id' => $driver['id'], 'full_name' => $driver['full_name'], 'email' => $driver['email'], 'phone' => $driver['phone'], 'license_number' => $driver['license_number'], 'capacity' => $driver['capacity'], 'availability' => $driver['availability']])) ?>'><?= navix_icon('edit', 'sm') ?></button>
                            <form method="post" data-confirm="Change the account status of <?= e($driver['full_name']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $driver['user_id'] ?>">
                                <button class="btn btn--sm <?= $driver['account_status'] === 'active' ? 'btn--danger' : 'btn--success' ?>" type="submit"><?= $driver['account_status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</section>

<dialog class="modal" id="driver-modal">
    <form method="post" id="driver-form" data-modal="driver-modal">
        <?= csrf_field() ?>
        <input type="hidden" name="driver_id" value="0">
        <div class="modal__head"><h2 data-form-title data-new-title="Add driver" data-edit-title="Edit driver">Add driver</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="field"><label>Full name</label><input class="input" name="full_name" required></div>
            <div class="form-row">
                <div class="field"><label>Email (login)</label><input class="input" type="email" name="email" required></div>
                <div class="field"><label>Phone</label><input class="input" name="phone" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Licence number</label><input class="input" name="license_number" required></div>
                <div class="field"><label>Parcel capacity</label><input class="input" type="number" name="capacity" min="1" max="100" value="20" required></div>
            </div>
            <div class="field" data-only="edit"><label>Availability</label><select class="select" name="availability"><option value="available">Available</option><option value="unavailable">Unavailable</option><option value="busy">Busy (on route)</option></select><small>"Busy" is set by dispatch and cannot be changed here.</small></div>
            <div class="field" data-only="new"><label>Initial password</label><input class="input" type="password" name="password" minlength="8" autocomplete="new-password"><small>At least 8 characters. Share it with the driver.</small></div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit">Save driver</button></div>
    </form>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
