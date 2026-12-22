<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('customer');
$customerId = (int) $portalUser['id'];
$trackingNumber = strtoupper(trim((string) ($_GET['tracking_number'] ?? '')));
$recent = DaoFactory::getParcelDao()->findFiltered($customerId, '', '', 8);

// No number given: open the most recent active parcel.
if ($trackingNumber === '' && count($recent) > 0) {
    $trackingNumber = $recent[0]['tracking_number'];

    foreach ($recent as $parcel) {
        if (in_array($parcel['status'], ['in_transit', 'dispatched', 'assigned'], true)) {
            $trackingNumber = $parcel['tracking_number'];
            break;
        }
    }
}

$tracking = $trackingNumber !== '' ? TrackingService::getCustomerTracking($trackingNumber, $customerId) : null;
$parcel = $tracking['parcel'] ?? null;

$activePage = 'track';
$pageTitle = 'Live Tracking';
$pageSubtitle = 'Follow your parcel in real time';
$useMap = true;
$pageScripts = ['pages/customer-track.js'];
$pageConfig = [
    'trackingNumber' => $parcel ? $parcel['tracking_number'] : '',
    'pickup'         => $parcel && $parcel['pickup_lat'] ? [(float) $parcel['pickup_lat'], (float) $parcel['pickup_lng']] : null,
    'delivery'       => $parcel && $parcel['delivery_lat'] ? [(float) $parcel['delivery_lat'], (float) $parcel['delivery_lng']] : null,
    'live'           => $tracking['live'] ?? null
];

$steps = ['pending' => 'Booked', 'assigned' => 'Route planned', 'dispatched' => 'Left depot', 'in_transit' => 'Out for delivery', 'delivered' => 'Delivered'];
$stepKeys = array_keys($steps);
$currentStep = $parcel ? array_search($parcel['status'], $stepKeys, true) : false;

ob_start();
?>

<section class="card reveal">
    <div class="card__body">
        <form class="toolbar" method="get">
            <input class="input input--search" style="flex:1;min-width:220px" name="tracking_number" value="<?= e($trackingNumber) ?>" placeholder="Enter tracking number, e.g. NVX2612..." required>
            <button class="btn btn--primary" type="submit"><?= navix_icon('search') ?> Track</button>
        </form>
        <?php if (count($recent) > 0): ?>
            <div class="hstack" style="margin-top:12px">
                <span class="text-muted" style="font-size:.8rem">Recent:</span>
                <?php foreach (array_slice($recent, 0, 5) as $item): ?>
                    <a class="pill pill--<?= e(statusClass($item['status'])) ?>" href="?tracking_number=<?= e($item['tracking_number']) ?>"><?= e($item['tracking_number']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($trackingNumber !== '' && !$parcel): ?>
    <div class="alert alert--error"><?= navix_icon('warning') ?> No shipment with that tracking number was found on your account.</div>
<?php elseif ($parcel): ?>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head">
            <div>
                <h2 class="mono" style="font-size:1.05rem"><?= e($parcel['tracking_number']) ?></h2>
                <p><?= e($parcel['pickup_hub_name']) ?> &rarr; <?= e($parcel['delivery_hub_name']) ?></p>
            </div>
            <div class="hstack">
                <span class="pill pill--live hidden" id="live-badge">LIVE</span>
                <span id="status-pill"><?= statusPill($parcel['status']) ?></span>
            </div>
        </div>
        <div class="map map--tall" id="track-map"></div>
    </div>

    <div class="grid" style="align-content:start">
        <div class="eta-card reveal" id="eta-card">
            <span id="eta-label">Estimated arrival</span>
            <b id="eta-value">—</b>
            <span id="eta-meta">Live ETA appears once the van starts the route</span>
        </div>

        <div class="card reveal">
            <div class="card__body" style="display:grid;gap:14px">
                <div class="spread"><strong>Progress</strong><span class="text-muted" id="progress-label"><?= $currentStep !== false ? e($steps[$parcel['status']]) : e(formatStatus($parcel['status'])) ?></span></div>
                <div class="progress"><span id="progress-bar" style="width: <?= $currentStep !== false ? (int) round(($currentStep / 4) * 100) : 0 ?>%"></span></div>
                <?php if (!empty($parcel['delivery_otp']) && in_array($parcel['status'], ['dispatched', 'in_transit'], true)): ?>
                    <div class="alert alert--info" style="display:grid;gap:2px">
                        <span>Show this delivery code to the rider</span>
                        <b class="mono" style="font-size:1.6rem;letter-spacing:5px"><?= e($parcel['delivery_otp']) ?></b>
                    </div>
                <?php endif; ?>
                <dl class="kv">
                    <dt>Receiver</dt><dd><?= e($parcel['receiver_name']) ?></dd>
                    <dt>Address</dt><dd><?= e($parcel['receiver_address']) ?></dd>
                    <dt>Package</dt><dd><?= e(Parcel::PACKAGE_TYPES[$parcel['package_type']] ?? '') ?>, <?= e($parcel['weight']) ?> kg</dd>
                    <dt>Shipping</dt><dd><?= e(money($parcel['shipping_cost'])) ?></dd>
                    <?php if ((float) $parcel['cod_amount'] > 0): ?>
                        <dt>Cash on delivery</dt><dd><strong><?= e(money($parcel['cod_amount'])) ?></strong><?= (int) $parcel['cod_collected'] === 1 ? ' <span class="pill pill--delivered">Paid</span>' : '' ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($parcel['promised_at'])): ?>
                        <dt>Promised by</dt><dd><?= e(formatDate($parcel['promised_at'])) ?></dd>
                    <?php endif; ?>
                    <dt>Driver</dt><dd id="driver-name"><?= e($tracking['delivery']['driver_name'] ?? 'Not assigned yet') ?></dd>
                    <dt>Vehicle</dt><dd id="vehicle-name"><?= e(isset($tracking['delivery']['vehicle_number']) ? $tracking['delivery']['vehicle_type'] . ' ' . $tracking['delivery']['vehicle_number'] : '—') ?></dd>
                    <dt>Stops before you</dt><dd id="stops-before">—</dd>
                </dl>
                <?php if (!empty($tracking['delivery']['driver_name']) && empty($tracking['live']['is_live'])): ?>
                    <p class="text-muted" style="font-size:.8rem">Live driver location appears on the map once the driver starts the route.</p>
                <?php endif; ?>
                <?php if (!empty($tracking['delivery']['driver_phone']) && in_array($parcel['status'], ['dispatched', 'in_transit'], true)): ?>
                    <a class="btn btn--ghost" href="tel:<?= e($tracking['delivery']['driver_phone']) ?>"><?= navix_icon('phone') ?> Call driver</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="card reveal">
    <div class="card__head"><div><h2>Shipment history</h2><p>Every scan and status change</p></div></div>
    <div class="card__body">
        <ul class="timeline" id="event-list">
            <?php foreach ($tracking['events'] as $event): ?>
                <li class="is-<?= e(statusClass($event['status'])) ?>">
                    <strong><?= e(formatStatus($event['status'])) ?><?= !empty($event['location']) ? ' · ' . e($event['location']) : '' ?></strong>
                    <p><?= e($event['description']) ?></p>
                    <time><?= e(formatDate($event['event_time'])) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php else: ?>
    <div class="card"><?= empty_state('map-pin', 'Nothing to track yet', 'Book your first parcel to see it here.', '<a class="btn btn--primary btn--sm" href="book.php">Book a parcel</a>') ?></div>
<?php endif; ?>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
