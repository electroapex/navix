<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');

// Bulk CSV import (multipart form post).
handle_portal_post(function ($input) {
    if (($input['action'] ?? '') !== 'import') {
        return ['success' => false, 'message' => 'Unknown action.'];
    }
    $customerId = (int) ($input['customer_id'] ?? 0);
    if ($customerId <= 0 || !isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Choose a customer and a CSV file.'];
    }
    $result = ReportService::importParcels($customerId, $_FILES['csv']['tmp_name']);
    if (!$result['success'] && !empty($result['errors'])) {
        $result['message'] .= ' (' . implode('; ', array_slice($result['errors'], 0, 3)) . ')';
    }
    return $result;
});

$search = trim((string) ($_GET['search'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$parcels = DaoFactory::getParcelDao()->findFiltered(null, $search, $status, 300);
$customers = AccountService::getUsersByRole('customer');
$hubs = NetworkService::getHubs();
$counts = DaoFactory::getParcelDao()->countByStatus();

$activePage = 'parcels';
$pageTitle = 'Parcels';
$pageSubtitle = 'Create, edit and cancel shipments';
$pageScripts = ['pages/admin-parcels.js'];

ob_start();
?>

<section class="grid grid-4">
    <?= stat_card('clock', 'amber', 'Pending', $counts['pending']) ?>
    <?= stat_card('truck', '', 'Moving', $counts['assigned'] + $counts['dispatched'] + $counts['in_transit']) ?>
    <?= stat_card('success', 'green', 'Delivered', $counts['delivered']) ?>
    <?= stat_card('warning', 'red', 'Failed / cancelled', $counts['failed'] + $counts['cancelled']) ?>
</section>

<section class="card">
    <div class="card__head">
        <form class="toolbar" method="get">
            <input class="input input--search" type="search" name="search" value="<?= e($search) ?>" placeholder="Tracking, sender, receiver, customer">
            <select class="select" name="status">
                <option value="">All statuses</option>
                <?php foreach (Parcel::STATUSES as $option): ?>
                    <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= e(formatStatus($option)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--ghost" type="submit"><?= navix_icon('filter') ?> Filter</button>
        </form>
        <div class="hstack">
            <a class="btn btn--ghost" href="../../../api.php?route=reports/parcels&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"><?= navix_icon('box') ?> Export CSV</a>
            <button class="btn btn--ghost" type="button" data-modal-open="import-modal"><?= navix_icon('parcel') ?> Import CSV</button>
            <button class="btn btn--primary" type="button" data-parcel-new><?= navix_icon('plus') ?> New parcel</button>
        </div>
    </div>
    <div class="card__body--flush">
        <?php if (count($parcels) === 0): ?>
            <?= empty_state('parcel', 'No parcels found', 'Try another filter.') ?>
        <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tracking</th><th>Customer</th><th>Receiver</th><th>Destination</th><th>SLA</th><th>Priority</th><th>Cost</th><th>COD</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($parcels as $parcel): $sla = Parcel::slaState($parcel); ?>
                <tr>
                    <td><span class="mono"><?= e($parcel['tracking_number']) ?></span><div class="muted"><?= e(formatDate($parcel['created_at'], 'd M, h:i A')) ?></div></td>
                    <td><?= e($parcel['customer_name']) ?><div class="muted"><?= e($parcel['customer_email']) ?></div></td>
                    <td><?= e($parcel['receiver_name']) ?><div class="muted"><?= e($parcel['receiver_phone']) ?></div></td>
                    <td><?= e($parcel['delivery_hub_name']) ?><div class="muted"><?= e($parcel['weight']) ?> kg · <?= e(Parcel::PACKAGE_TYPES[$parcel['package_type']] ?? '') ?></div></td>
                    <td><?= sla_badge($sla) ?></td>
                    <td><?= statusPill($parcel['priority']) ?></td>
                    <td><?= e(money($parcel['shipping_cost'])) ?></td>
                    <td><?php if ((float) $parcel['cod_amount'] > 0): ?><?= e(money($parcel['cod_amount'])) ?><?php if ((int) $parcel['cod_collected'] === 1): ?> <span class="pill pill--delivered">paid</span><?php endif; ?><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                    <td><?= statusPill($parcel['status']) ?><?php if ((int) $parcel['attempt_count'] > 0): ?><div class="muted"><?= (int) $parcel['attempt_count'] ?>/<?= (int) $parcel['max_attempts'] ?> tries</div><?php endif; ?></td>
                    <td>
                        <div class="actions">
                            <select class="select select--status" title="Move to another status"
                                    aria-label="Move <?= e($parcel['tracking_number']) ?> to another status"
                                    data-parcel-status="<?= (int) $parcel['id'] ?>"
                                    data-tracking="<?= e($parcel['tracking_number']) ?>"
                                    data-current="<?= e($parcel['status']) ?>"
                                    data-current-label="<?= e(formatStatus($parcel['status'])) ?>">
                                <?php foreach (Parcel::STATUSES as $option): ?>
                                    <option value="<?= e($option) ?>"<?= $parcel['status'] === $option ? ' selected' : '' ?>><?= e(formatStatus($option)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($parcel['status'] === 'pending'): ?>
                                <button class="btn btn--ghost btn--sm" type="button" data-parcel-edit='<?= e(json_encode($parcel)) ?>'><?= navix_icon('edit', 'sm') ?></button>
                                <button class="btn btn--danger btn--sm" type="button" data-parcel-cancel="<?= (int) $parcel['id'] ?>" data-tracking="<?= e($parcel['tracking_number']) ?>">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</section>

<dialog class="modal" id="parcel-modal" style="width:min(760px,calc(100vw - 32px))">
    <form id="parcel-form" novalidate>
        <input type="hidden" name="parcel_id">
        <div class="modal__head"><h2 id="parcel-modal-title">New parcel</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="field" id="customer-field">
                <label for="customer_id">Customer</label>
                <select class="select" id="customer_id" name="customer_id">
                    <option value="">Choose a customer…</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>"><?= e($customer['full_name'] . ' — ' . $customer['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="field"><label>Sender name</label><input class="input" name="sender_name" required></div>
                <div class="field"><label>Sender phone</label><input class="input" name="sender_phone" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Pickup area</label><select class="select" name="pickup_hub_id" required><?= hub_options($hubs) ?></select></div>
                <div class="field"><label>Pickup address</label><input class="input" name="sender_address" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Receiver name</label><input class="input" name="receiver_name" required></div>
                <div class="field"><label>Receiver phone</label><input class="input" name="receiver_phone" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Delivery area</label><select class="select" name="delivery_hub_id" required><?= hub_options($hubs) ?></select></div>
                <div class="field"><label>Delivery address</label><input class="input" name="receiver_address" required></div>
            </div>
            <div class="form-row form-row--3">
                <div class="field"><label>Type</label><select class="select" name="package_type"><?php foreach (Parcel::PACKAGE_TYPES as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label>Weight (kg)</label><input class="input" name="weight" type="number" step="0.1" min="0.1" max="<?= Parcel::MAX_WEIGHT_KG ?>" value="1"></div>
                <div class="field"><label>Priority</label><select class="select" name="priority"><?php foreach (Parcel::PRIORITIES as $value): ?><option value="<?= e($value) ?>"><?= e(formatStatus($value)) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="field"><label>Description</label><input class="input" name="description" maxlength="255"></div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit">Save parcel</button></div>
    </form>
</dialog>

<dialog class="modal" id="import-modal">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="import">
        <div class="modal__head"><h2>Bulk import parcels</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="alert alert--info" style="font-size:.82rem">CSV columns: <code>sender_name, sender_phone, sender_address, pickup_hub_id, receiver_name, receiver_phone, receiver_address, delivery_hub_id, package_type, weight, priority, cod_amount, description</code></div>
            <div class="field">
                <label for="import_customer">Bill to customer</label>
                <select class="select" id="import_customer" name="customer_id" required>
                    <option value="">Choose a customer…</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>"><?= e($customer['full_name'] . ' — ' . $customer['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="csv">CSV file</label><input class="input" id="csv" name="csv" type="file" accept=".csv,text/csv" required></div>
            <p class="text-muted" style="font-size:.8rem">Hub IDs: <?php foreach ($hubs as $h): ?><b><?= (int) $h['id'] ?></b>=<?= e($h['area']) ?> · <?php endforeach; ?></p>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit"><?= navix_icon('check') ?> Import</button></div>
    </form>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
