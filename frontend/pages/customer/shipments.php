<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('customer');
$search = trim((string) ($_GET['search'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$parcels = DaoFactory::getParcelDao()->findFiltered((int) $portalUser['id'], $search, $status);

$activePage = 'shipments';
$pageTitle = 'My Shipments';
$pageSubtitle = 'Every parcel you have booked';
$pageScripts = ['pages/customer-shipments.js'];

ob_start();
?>

<section class="card reveal">
    <div class="card__head">
        <form class="toolbar" method="get">
            <input class="input input--search" type="search" name="search" value="<?= e($search) ?>" placeholder="Tracking no. or receiver">
            <select class="select" name="status">
                <option value="">All statuses</option>
                <?php foreach (Parcel::STATUSES as $option): ?>
                    <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= e(formatStatus($option)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--ghost" type="submit"><?= navix_icon('filter') ?> Filter</button>
        </form>
        <a class="btn btn--primary" href="book.php"><?= navix_icon('plus') ?> New parcel</a>
    </div>
    <div class="card__body--flush">
        <?php if (count($parcels) === 0): ?>
            <?= empty_state('parcel', 'No shipments found', $search !== '' || $status !== '' ? 'Try a different filter.' : 'Your booked parcels will be listed here.') ?>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tracking</th><th>Receiver</th><th>Route</th><th>Package</th><th>Cost</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($parcels as $parcel): ?>
                    <tr>
                        <td><span class="mono"><?= e($parcel['tracking_number']) ?></span><div class="muted"><?= e(formatDate($parcel['created_at'])) ?></div></td>
                        <td><?= e($parcel['receiver_name']) ?><div class="muted"><?= e($parcel['receiver_phone']) ?></div></td>
                        <td><?= e($parcel['pickup_hub_name'] ?? '—') ?> &rarr; <?= e($parcel['delivery_hub_name'] ?? '—') ?></td>
                        <td><?= e(Parcel::PACKAGE_TYPES[$parcel['package_type']] ?? $parcel['package_type']) ?><div class="muted"><?= e($parcel['weight']) ?> kg · <?= e(formatStatus($parcel['priority'])) ?></div></td>
                        <td><?= e(money($parcel['shipping_cost'])) ?></td>
                        <td><?= statusPill($parcel['status']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn--ghost btn--sm" href="track.php?tracking_number=<?= e($parcel['tracking_number']) ?>">Track</a>
                                <?php if (Parcel::isCancellable($parcel['status'])): ?>
                                    <button class="btn btn--danger btn--sm" type="button" data-cancel-parcel="<?= (int) $parcel['id'] ?>" data-tracking="<?= e($parcel['tracking_number']) ?>">Cancel</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
