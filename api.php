<?php

/*
|--------------------------------------------------------------------------
| NAVIX API ENTRY POINT
|--------------------------------------------------------------------------
| The single public endpoint for every AJAX call:
|   api.php?route=resource/action[&params]
| Routes live in app/config/api_routes.php, logic in app/controllers.
*/

require_once __DIR__ . '/app/bootstrap.php';

Router::dispatch($_GET['route'] ?? '');
