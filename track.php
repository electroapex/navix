<?php

/*
| PUBLIC tracking page (no login). Anyone with a tracking number can follow a
| shipment's status and timeline. Uses api.php?route=public/track, which
| exposes only safe fields (never phone, COD, OTP or exact address).
*/

require_once __DIR__ . '/app/bootstrap.php';

$prefill = strtoupper(trim((string) ($_GET['tracking_number'] ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track your shipment | Navix</title>
    <link rel="icon" type="image/jpeg" href="assets/images/logo/dark_logo.jpg">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/portal.css">
    <style>
        body.track { display:grid; place-items:start center; min-height:100vh; padding:40px 16px; }
        .track-wrap { width:min(680px, 100%); display:grid; gap:20px; }
        .track-hero { text-align:center; display:grid; gap:8px; }
        .track-hero img { width:48px; height:48px; border-radius:12px; margin:0 auto; }
        .track-steps { display:flex; justify-content:space-between; gap:4px; margin-top:4px; }
        .track-step { flex:1; text-align:center; font-size:.72rem; color:var(--muted); position:relative; }
        .track-step::before { content:""; display:block; height:6px; border-radius:3px; background:var(--line); margin:0 2px 8px; }
        .track-step.done::before { background:linear-gradient(90deg,var(--sky),var(--brand)); }
        .track-step.done { color:var(--ink); font-weight:600; }
    </style>
</head>
<body class="portal track">
<div class="track-wrap">
    <div class="track-hero">
        <img src="assets/images/logo/dark_logo.jpg" alt="Navix">
        <h1>Track your shipment</h1>
        <p class="text-muted">Enter your Navix tracking number to see live status.</p>
    </div>

    <div class="card">
        <div class="card__body">
            <form class="toolbar" id="track-form">
                <input class="input input--search" style="flex:1;min-width:200px" id="tn" name="tracking_number" value="<?= e($prefill) ?>" placeholder="e.g. NVX261204ABCD1234" autocomplete="off" required>
                <button class="btn btn--primary" type="submit">Track</button>
            </form>
        </div>
    </div>

    <div id="result"></div>

    <p class="text-muted" style="text-align:center;font-size:.8rem">Have an account? <a href="frontend/pages/auth/login.php?role=customer">Sign in</a> for live map tracking and your delivery code.</p>
</div>

<div class="toast-stack" id="toast-stack"></div>
<script>window.NavixPageConfig = { apiUrl: "api.php" };</script>
<script src="assets/js/portal.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var form = document.getElementById("track-form");
    var result = document.getElementById("result");
    var steps = ["pending","assigned","dispatched","in_transit","delivered"];
    var labels = { pending:"Booked", assigned:"Planned", dispatched:"Dispatched", in_transit:"Out for delivery", delivered:"Delivered", failed:"Attempt failed", returned:"Returned", cancelled:"Cancelled" };

    function fmt(s){ return s.replace(/_/g," ").replace(/\b\w/g,function(c){return c.toUpperCase();}); }

    function render(data) {
        var stepIndex = steps.indexOf(data.status);
        var stepsHtml = steps.map(function (s, i) {
            return '<div class="track-step' + (stepIndex >= i ? ' done' : '') + '">' + labels[s] + '</div>';
        }).join("");

        var events = data.events.map(function (e) {
            return '<li class="is-' + e.status.replace(/_/g,"-") + '"><strong>' + fmt(e.status) +
                (e.location ? " · " + escapeHtml(e.location) : "") + '</strong><p>' + escapeHtml(e.description) +
                '</p><time>' + escapeHtml(e.event_time) + '</time></li>';
        }).join("");

        result.innerHTML =
            '<div class="card reveal is-visible"><div class="card__body" style="display:grid;gap:14px">' +
            '<div class="spread"><div><div class="mono" style="font-size:1.1rem">' + escapeHtml(data.tracking) + '</div>' +
            (data.destination ? '<div class="text-muted">To ' + escapeHtml(data.destination) + '</div>' : '') + '</div>' +
            '<span class="pill pill--' + data.status.replace(/_/g,"-") + '">' + escapeHtml(fmt(data.status)) + '</span></div>' +
            (stepIndex >= 0 ? '<div class="track-steps">' + stepsHtml + '</div>' : '') +
            (data.promised_at && data.status !== "delivered" ? '<p class="text-muted">Promised by ' + escapeHtml(data.promised_at) + '</p>' : '') +
            '<ul class="timeline" style="margin-top:4px">' + events + '</ul>' +
            '</div></div>';
    }

    function lookup(tn) {
        result.innerHTML = '<div class="card"><div class="card__body text-muted">Looking up ' + escapeHtml(tn) + '…</div></div>';
        navixApi.get("public/track", { tracking_number: tn }).then(function (data) {
            if (!data.success) {
                result.innerHTML = '<div class="alert alert--error">' + escapeHtml(data.message) + '</div>';
                return;
            }
            render(data);
        });
    }

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        var tn = document.getElementById("tn").value.trim();
        if (tn) { lookup(tn); history.replaceState(null, "", "?tracking_number=" + encodeURIComponent(tn)); }
    });

    if (document.getElementById("tn").value.trim()) {
        lookup(document.getElementById("tn").value.trim());
    }
});
</script>
</body>
</html>
