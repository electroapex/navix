<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('driver');
$driver = DriverService::getDriverForUser((int) $portalUser['id']);

if (!$driver) {
    http_response_code(404);
    exit('No driver profile is linked to this account. Ask an administrator to add one.');
}

$current = DriverService::getCurrentRoute((int) $driver['id']);

$activePage = 'dashboard';
$pageTitle = "Today's Route";
$pageSubtitle = 'Stops are already in the optimal order';
$useMap = true;
$pageScripts = ['pages/driver-route.js'];
$pageConfig = ['current' => $current, 'availability' => $driver['availability']];

ob_start();
?>

<?php if (!$current): ?>

    <?= portal_banner(
        'Hello ' . explode(' ', $driver['full_name'])[0],
        'No route assigned right now.',
        'When a dispatcher plans a route for you, it appears here with every stop in the best order. You will also get a notification.',
        ''
    ) ?>

    <section class="grid grid-3">
        <?= stat_card('user', '', 'Status', formatStatus($driver['availability'])) ?>
        <?= stat_card('box', 'sky', 'Capacity', $driver['capacity'] . ' parcels') ?>
        <?= stat_card('calendar', 'green', 'Completed trips', count(DriverService::getHistory((int) $driver['id']))) ?>
    </section>

    <section class="card reveal">
        <div class="card__body spread">
            <div><h2>Availability</h2><p class="text-muted">Dispatchers only assign routes to available drivers.</p></div>
            <div class="hstack">
                <button class="btn <?= $driver['availability'] === 'available' ? 'btn--success' : 'btn--ghost' ?>" type="button" data-availability="available">Available</button>
                <button class="btn <?= $driver['availability'] === 'unavailable' ? 'btn--danger' : 'btn--ghost' ?>" type="button" data-availability="unavailable">Off duty</button>
            </div>
        </div>
    </section>

<?php else: ?>

    <section class="grid grid-4">
        <div class="card stat"><div class="stat__icon">
            <?= navix_icon('route') ?></div><div><div class="stat__label">Route</div><div class="stat__value" style="font-size:1.05rem"><?= e($current['route']['name']) ?></div><div class="stat__hint"><?= e($current['route']['vehicle']) ?></div></div>
        </div>
        <div class="card stat"><div class="stat__icon stat__icon--sky"><?= navix_icon('map-pin') ?></div><div><div class="stat__label">Stops done</div><div class="stat__value" id="stat-done"><?= (int) $current['done_count'] ?> / <?= count($current['stops']) ?></div></div></div>
        <div class="card stat"><div class="stat__icon stat__icon--amber"><?= navix_icon('navigation') ?></div><div><div class="stat__label">Next stop in</div><div class="stat__value" id="stat-next">—</div><div class="stat__hint" id="stat-next-hint"></div></div></div>
        <div class="card stat"><div class="stat__icon stat__icon--green"><?= navix_icon('cpu') ?></div><div><div class="stat__label">Planned by</div><div class="stat__value" style="font-size:1.05rem"><?= e(Route::ALGORITHMS[$current['route']['algorithm']]) ?></div><div class="stat__hint"><?= e($current['route']['total_km']) ?> km · <?= e($current['route']['estimated_minutes']) ?> min</div></div></div>
    </section>

    <section class="grid grid-main">
        <div class="card">
            <div class="card__head">
                <div><h2>Navigation</h2><p id="drive-status">Route is <?= e(formatStatus($current['route']['status'])) ?></p></div>
                <div class="hstack">
                    <span class="pill pill--live hidden" id="live-badge">LIVE</span>
                    <div class="segmented" role="radiogroup" aria-label="Location source">
                        <label><input type="radio" name="drive-mode" value="sim" checked><span>Simulate drive</span></label>
                        <label><input type="radio" name="drive-mode" value="gps"><span>Phone GPS</span></label>
                    </div>
                </div>
            </div>
            <div class="map map--tall" id="driver-map"></div>
        </div>

        <div class="grid" style="align-content:start">
            <div class="card">
                <div class="card__body" style="display:grid;gap:12px">
                    <button class="btn btn--primary btn--lg btn--block <?= $current['route']['status'] !== 'dispatched' ? 'hidden' : '' ?>" id="start-route" type="button"><?= navix_icon('play') ?> Start route</button>
                    <div class="hstack <?= $current['route']['status'] !== 'in_progress' ? 'hidden' : '' ?>" id="drive-controls">
                        <button class="btn btn--primary" id="drive-toggle" type="button"><?= navix_icon('play') ?> Drive</button>
                        <label class="field" style="flex:1;min-width:140px"><span class="label">Demo speed <b id="speed-label">5x</b></span><input type="range" id="sim-speed" min="1" max="20" value="5"></label>
                    </div>
                    <div class="progress"><span id="route-progress" style="width:0%"></span></div>
                    <p class="text-muted" style="font-size:.8rem">Simulation drives the van along the exact road path chosen by the algorithm and sends a location ping every 2 seconds, just like a phone would.</p>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><div><h2>Stops</h2><p>Tap a stop when you reach it</p></div></div>
                <div class="card__body"><ol class="stops" id="stop-list"></ol></div>
            </div>
        </div>
    </section>

<?php endif; ?>

<dialog class="modal" id="deliver-modal">
    <form method="dialog" id="deliver-form">
        <div class="modal__head"><h2>Confirm delivery</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <p id="deliver-summary" class="text-muted"></p>
            <div class="field"><label for="recipient_name">Received by</label><input class="input" id="recipient_name" required maxlength="100" placeholder="Name of the person who signed"></div>
            <div class="field" id="deliver-otp-field">
                <label for="deliver_otp">Delivery code</label>
                <input class="input mono" id="deliver_otp" inputmode="numeric" maxlength="6" placeholder="6-digit code from the customer" style="letter-spacing:4px;font-size:1.1rem">
                <small>Ask the customer for the code on their tracking page.</small>
            </div>
            <div class="alert alert--info" id="deliver-cod-field" style="display:none">
                <label class="check" style="margin:0"><input type="checkbox" id="cod_collected"> <span>I collected <b id="deliver-cod-amount"></b> cash from the receiver</span></label>
            </div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Back</button><button class="btn btn--success" type="submit" value="ok"><?= navix_icon('check') ?> Delivered</button></div>
    </form>
</dialog>

<dialog class="modal" id="fail-modal">
    <form method="dialog" id="fail-form">
        <div class="modal__head"><h2>Delivery failed</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="field">
                <label for="fail_reason">Reason</label>
                <select class="select" id="fail_reason">
                    <option>Recipient not available</option>
                    <option>Wrong or incomplete address</option>
                    <option>Recipient refused the parcel</option>
                    <option>Area not accessible</option>
                    <option>Parcel damaged</option>
                </select>
            </div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Back</button><button class="btn btn--danger" type="submit" value="ok">Mark as failed</button></div>
    </form>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
