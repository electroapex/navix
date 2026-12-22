<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
$network = NetworkService::getNetworkForMap();

$activePage = 'network';
$pageTitle = 'Road Network';
$pageSubtitle = 'The graph the algorithms run on: ' . count($network['hubs']) . ' hubs, ' . count($network['edges']) . ' road links';
$useMap = true;
$pageScripts = ['pages/admin-network.js'];

ob_start();
?>

<section class="grid grid-main">
    <div class="card reveal">
        <div class="card__head"><div><h2>Graph map</h2><p>Green = low traffic, grey = medium, red = high, dashed = closed</p></div><a class="btn btn--primary btn--sm" href="lab.php"><?= navix_icon('search') ?> Algorithm Lab</a></div>
        <div class="map map--tall" id="network-map"></div>
    </div>
    <div class="card reveal">
        <div class="card__head"><div><h2>Hubs (vertices)</h2></div></div>
        <div class="card__body--flush"><div class="table-wrap" style="max-height:560px"><table class="table">
            <thead><tr><th>Code</th><th>Hub</th><th>Area</th></tr></thead>
            <tbody>
            <?php foreach ($network['hubs'] as $hub): ?>
                <tr><td class="mono"><?= e($hub['code']) ?></td><td><?= e($hub['name']) ?><?= $hub['is_depot'] ? ' <span class="pill pill--in-progress">Depot</span>' : '' ?></td><td class="muted"><?= e($hub['area']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div></div>
    </div>
</section>

<section class="card reveal">
    <div class="card__head"><div><h2>Road links (edges)</h2><p>Change traffic or close a road — the next route plan uses it immediately (try "Fastest" mode)</p></div></div>
    <div class="card__body--flush"><div class="table-wrap"><table class="table">
        <thead><tr><th>From</th><th>To</th><th>Distance</th><th>Speed</th><th>Traffic</th><th>Open</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($network['edges'] as $edge): ?>
            <tr data-edge="<?= (int) $edge['id'] ?>">
                <td><?= e($edge['from_name']) ?></td>
                <td><?= e($edge['to_name']) ?></td>
                <td><?= e($edge['distance_km']) ?> km</td>
                <td><?= (int) $edge['speed_kmh'] ?> km/h</td>
                <td><select class="select" style="height:34px;width:120px" data-edge-traffic><?php foreach (['low', 'medium', 'high'] as $level): ?><option value="<?= $level ?>"<?= $edge['traffic'] === $level ? ' selected' : '' ?>><?= ucfirst($level) ?></option><?php endforeach; ?></select></td>
                <td><label class="check"><input type="checkbox" data-edge-active<?= $edge['active'] ? ' checked' : '' ?>></label></td>
                <td class="text-right"><button class="btn btn--ghost btn--sm" type="button" data-edge-save>Save</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
