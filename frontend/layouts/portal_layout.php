<?php

/*
|--------------------------------------------------------------------------
| SHARED PORTAL LAYOUT (admin, dispatcher, driver, customer)
|--------------------------------------------------------------------------
| A page sets these variables, buffers its markup into $content and
| includes this file:
|   $portalUser   array   Auth::user()
|   $activePage   string  key from portal_nav()
|   $pageTitle    string
|   $pageSubtitle string
|   $content      string  page HTML
| Optional:
|   $useMap   bool   load Leaflet + assets/js/maps.js
|   $useChart bool   load Chart.js
|   $pageScripts array  extra scripts relative to assets/js/
|   $pageConfig  array  exposed to JS as window.NavixPageConfig
*/

$base = '../../../';
$portalRole = $portalUser['role'];
$portalName = $portalUser['full_name'] ?? 'User';
$portalInitial = strtoupper(substr(trim($portalName), 0, 1));
$flashMessage = take_flash();
$pageScripts = $pageScripts ?? [];
$pageConfig = $pageConfig ?? [];
$pageConfig['apiUrl'] = $base . 'api.php';
$pageConfig['role'] = $portalRole;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> | Navix <?= e(portal_role_label($portalRole)) ?></title>
    <link rel="icon" type="image/jpeg" href="<?= $base ?>assets/images/logo/dark_logo.jpg">
    <script src="<?= $base ?>assets/js/theme.js"></script>
    <?php if (!empty($useMap)): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/vendor/leaflet/leaflet.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/portal.css">
</head>
<body class="portal portal--<?= e($portalRole) ?>">

<a class="skip-link" href="#main-content">Skip to content</a>

<div class="shell">

    <?php include PROJECT_ROOT . '/frontend/components/portal_sidebar.php'; ?>

    <div class="main">

        <?php include PROJECT_ROOT . '/frontend/components/portal_topbar.php'; ?>

        <main class="content" id="main-content">

            <?php if ($flashMessage): ?>
                <div class="alert alert--<?= $flashMessage['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                    <?= navix_icon($flashMessage['type'] === 'success' ? 'success' : 'warning') ?>
                    <span><?= e($flashMessage['message']) ?></span>
                </div>
            <?php endif; ?>

            <?= $content ?>

        </main>

        <footer class="footer">
            <span>&copy; <?= date('Y') ?> Navix &middot; AI-Powered Logistics Route Optimization</span>
            <span>Graph &middot; Min-Heap &middot; Dijkstra &middot; A*</span>
        </footer>

    </div>

</div>

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<script>
window.NavixPageConfig = <?= json_encode($pageConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<?php if (!empty($useMap)): ?>
<script src="<?= $base ?>assets/vendor/leaflet/leaflet.js"></script>
<script src="<?= $base ?>assets/js/maps.js"></script>
<?php endif; ?>
<?php if (!empty($useChart)): ?>
<script src="<?= $base ?>assets/vendor/chartjs/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= $base ?>assets/js/portal.js"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= $base ?>assets/js/<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
