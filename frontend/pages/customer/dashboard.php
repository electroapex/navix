<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('customer');
$customerId = (int) $portalUser['id'];

$counts = DaoFactory::getParcelDao()->countByStatus($customerId);
$parcels = DaoFactory::getParcelDao()->findFiltered($customerId, '', '', 50);
$activity = DaoFactory::getParcelEventDao()->findRecentForCustomer($customerId, 7);

$active = [];
$spent = 0;

foreach ($parcels as $parcel) {
    if (in_array($parcel['status'], ['pending', 'assigned', 'dispatched', 'in_transit'], true)) {
        $active[] = $parcel;
    }

    if ($parcel['status'] !== 'cancelled') {
        $spent += (float) $parcel['shipping_cost'];
    }
}

$firstName = explode(' ', trim($portalUser['full_name']))[0];

$activePage = 'dashboard';
$pageTitle = 'Dashboard';
$pageSubtitle = 'Your shipments at a glance';

ob_start();
?>

<?= portal_banner(
    'Welcome back, ' . $firstName,
    'Ship across Lahore, track every turn.',
    'Book a parcel in a minute. Our route engine plans the fastest delivery run, and you can watch the van move live on the map.',
    '<a class="btn btn--primary" href="book.php">' . navix_icon('plus') . ' Book a parcel</a><a class="btn btn--outline-light" href="track.php">' . navix_icon('map-pin') . ' Track a parcel</a>'
) ?>

<section class="grid grid-4">
    <?= stat_card('parcel', '', 'Total shipments', array_sum($counts)) ?>
    <?= stat_card('truck', 'sky', 'On the way', count($active), 'Pending to in transit') ?>
    <?= stat_card('success', 'green', 'Delivered', $counts['delivered']) ?>
    <?= stat_card('wallet', 'amber', 'Total spent', money($spent)) ?>
</section>

<section class="grid grid-main">

    <div class="card reveal">
        <div class="card__head">
            <div>
                <h2>Active shipments</h2>
                <p>Parcels that are not yet delivered</p>
            </div>
            <a class="btn btn--ghost btn--sm" href="shipments.php">View all</a>
        </div>
        <div class="card__body--flush">
            <?php if (count($active) === 0): ?>
                <?= empty_state('parcel', 'Nothing on the way', 'Book a parcel and it will appear here.', '<a class="btn btn--primary btn--sm" href="book.php">Book now</a>') ?>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tracking</th><th>To</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($active as $parcel): ?>
                            <tr>
                                <td><span class="mono"><?= e($parcel['tracking_number']) ?></span><div class="muted"><?= e(formatDate($parcel['created_at'], 'd M, h:i A')) ?></div></td>
                                <td><?= e($parcel['receiver_name']) ?><div class="muted"><?= e($parcel['delivery_hub_name']) ?></div></td>
                                <td><?= statusPill($parcel['status']) ?></td>
                                <td class="text-right"><a class="btn btn--ghost btn--sm" href="track.php?tracking_number=<?= e($parcel['tracking_number']) ?>"><?= navix_icon('map-pin', 'sm') ?> Track</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card reveal">
        <div class="card__head"><div><h2>Recent activity</h2><p>Latest tracking events</p></div></div>
        <div class="card__body">
            <?php if (count($activity) === 0): ?>
                <?= empty_state('clock', 'No activity yet', 'Events appear as soon as you book.') ?>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach ($activity as $event): ?>
                        <li class="is-<?= e(statusClass($event['status'])) ?>">
                            <strong><?= e(formatStatus($event['status'])) ?> · <span class="mono"><?= e($event['tracking_number']) ?></span></strong>
                            <p><?= e($event['description']) ?></p>
                            <time><?= e(timeAgo($event['event_time'])) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
