<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
$userRole = 'dispatcher';
$activePage = 'dispatchers';
$pageTitle = 'Dispatchers';
$pageSubtitle = 'Staff who plan and dispatch routes';
include PROJECT_ROOT . '/frontend/pages/shared/users_page.php';
