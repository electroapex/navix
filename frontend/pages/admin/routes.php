<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('admin');
include PROJECT_ROOT . '/frontend/pages/shared/routes_page.php';
