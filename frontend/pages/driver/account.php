<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

$portalUser = portal_guard('driver');
include PROJECT_ROOT . '/frontend/pages/shared/account_page.php';
