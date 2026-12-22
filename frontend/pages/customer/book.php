<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('customer');
$account = AccountService::findById((int) $portalUser['id']);
$hubs = NetworkService::getHubs();

$activePage = 'book';
$pageTitle = 'Book a Parcel';
$pageSubtitle = 'Instant price, road distance from Dijkstra, live tracking included';
$useMap = true;
$pageScripts = ['pages/customer-book.js'];

ob_start();
?>

<section class="grid grid-main">

    <form class="card reveal" id="book-form" novalidate>
        <div class="card__head"><div><h2>Shipment details</h2><p>All fields marked * are required</p></div></div>
        <div class="card__body form">

            <div id="book-alert" class="alert alert--error hidden" role="alert"></div>

            <span class="eyebrow">1 · Pickup (sender)</span>
            <div class="form-row">
                <div class="field"><label for="sender_name">Sender name *</label><input class="input" id="sender_name" name="sender_name" required value="<?= e($account['full_name']) ?>"></div>
                <div class="field"><label for="sender_phone">Sender phone *</label><input class="input" id="sender_phone" name="sender_phone" required value="<?= e($account['phone']) ?>" placeholder="0300-1234567"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="pickup_hub_id">Pickup area *</label><select class="select" id="pickup_hub_id" name="pickup_hub_id" required><?= hub_options($hubs) ?></select></div>
                <div class="field"><label for="sender_address">Pickup address *</label><input class="input" id="sender_address" name="sender_address" required value="<?= e($account['address']) ?>" placeholder="House, street, block"></div>
            </div>

            <span class="eyebrow">2 · Delivery (receiver)</span>
            <div class="form-row">
                <div class="field"><label for="receiver_name">Receiver name *</label><input class="input" id="receiver_name" name="receiver_name" required></div>
                <div class="field"><label for="receiver_phone">Receiver phone *</label><input class="input" id="receiver_phone" name="receiver_phone" required placeholder="0300-1234567"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="delivery_hub_id">Delivery area *</label><select class="select" id="delivery_hub_id" name="delivery_hub_id" required><?= hub_options($hubs) ?></select></div>
                <div class="field"><label for="receiver_address">Delivery address *</label><input class="input" id="receiver_address" name="receiver_address" required placeholder="House, street, block"></div>
            </div>

            <span class="eyebrow">3 · Package</span>
            <div class="form-row--3 form-row">
                <div class="field">
                    <label for="package_type">Type *</label>
                    <select class="select" id="package_type" name="package_type">
                        <?php foreach (Parcel::PACKAGE_TYPES as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $value === 'small_box' ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label for="weight">Weight (kg) *</label><input class="input" id="weight" name="weight" type="number" min="0.1" max="<?= Parcel::MAX_WEIGHT_KG ?>" step="0.1" value="1"></div>
                <div class="field">
                    <label for="priority">Speed *</label>
                    <select class="select" id="priority" name="priority">
                        <option value="normal">Standard</option>
                        <option value="high">Express</option>
                        <option value="urgent">Same day</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="field"><label for="description">What is inside? (optional)</label><input class="input" id="description" name="description" maxlength="255" placeholder="e.g. Books, documents, clothes"></div>
                <div class="field"><label for="cod_amount">Cash on Delivery (Rs)</label><input class="input" id="cod_amount" name="cod_amount" type="number" min="0" max="<?= Parcel::MAX_COD ?>" step="1" value="0"><small>Amount the rider collects from the receiver. 0 = prepaid.</small></div>
            </div>

            <button class="btn btn--primary btn--lg" type="submit" id="book-submit"><?= navix_icon('check') ?> Confirm booking</button>
        </div>
    </form>

    <div class="grid" style="align-content:start">
        <div class="card reveal">
            <div class="card__head"><div><h2>Your quote</h2><p>Updates as you type</p></div></div>
            <div class="card__body">
                <div class="eta-card">
                    <span>Estimated price</span>
                    <b id="quote-price">Rs —</b>
                    <span id="quote-meta">Choose pickup and delivery areas</span>
                </div>
                <dl class="kv" style="margin-top:16px">
                    <dt>Road distance</dt><dd id="quote-distance">—</dd>
                    <dt>Delivery time</dt><dd id="quote-eta">—</dd>
                    <dt>Computed by</dt><dd>Dijkstra + Min-Heap</dd>
                </dl>
            </div>
            <div class="map map--short" id="quote-map"></div>
        </div>

        <div class="card reveal hidden" id="book-success">
            <div class="card__body" style="display:grid;gap:12px">
                <span class="pill pill--delivered">Booked</span>
                <h2>Parcel booked!</h2>
                <p>Tracking number</p>
                <div class="mono" style="font-size:1.3rem" id="success-tracking"></div>
                <div class="alert alert--info" id="success-otp-wrap" style="display:grid;gap:2px">
                    <span>Delivery code (give this to the rider on arrival)</span>
                    <b class="mono" style="font-size:1.5rem;letter-spacing:4px" id="success-otp">——————</b>
                </div>
                <p class="text-muted" id="success-cod" hidden></p>
                <p class="text-muted">A dispatcher will add it to an optimised route. You will be notified at every step.</p>
                <div class="hstack"><a class="btn btn--primary" id="success-link" href="track.php"><?= navix_icon('map-pin') ?> Track it</a><a class="btn btn--ghost" href="book.php">Book another</a></div>
            </div>
        </div>
    </div>

</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
