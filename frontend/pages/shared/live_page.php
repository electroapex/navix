<?php

/*
| Shared live fleet map (dispatcher and admin). Expects $portalUser.
*/

$activePage = 'live';
$pageTitle = 'Live Fleet Map';
$pageSubtitle = 'Every van on the road, refreshed every 5 seconds';
$useMap = true;
$pageScripts = ['pages/fleet-live.js'];
$pageConfig = ['fleetMapId' => 'fleet-map', 'fleetListId' => 'fleet-list'];

ob_start();
?>

<section class="grid grid-main">
    <div class="card">
        <div class="card__head"><div><h2>Lahore network</h2><p id="fleet-caption">Loading…</p></div></div>
        <div class="map map--tall" id="fleet-map" style="height:640px"></div>
        <div class="map-legend" style="padding:12px 20px"><span><i style="background:#176BFF"></i>Planned path</span><span><i style="background:#10B981"></i>Driven trail</span><span><i style="background:#F59E0B"></i>Arrived</span><span><i style="background:#0B1B33"></i>Depot</span></div>
    </div>
    <div class="card">
        <div class="card__head"><div><h2>Vans on the road</h2><p>Click a van to focus the map</p></div></div>
        <div class="card__body"><div class="stops" id="fleet-list"></div></div>
    </div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
