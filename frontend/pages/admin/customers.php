<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
$userRole = 'customer';
$activePage = 'customers';
$pageTitle = 'Customers';
$pageSubtitle = 'Everyone who ships with Navix';
include PROJECT_ROOT . '/frontend/pages/shared/users_page.php';
