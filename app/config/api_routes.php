<?php

/*
|--------------------------------------------------------------------------
| API ROUTES
|--------------------------------------------------------------------------
| 'resource/action' => [roles, HTTP method, [Controller, method]]
|
| roles: list of roles allowed, or null for a public route (no login).
| Every POST route also requires a valid CSRF token (X-CSRF-Token header).
| Handlers receive ($user, $input): $user is the signed-in user (null on
| public routes); $input is the query string for GET, the JSON/form body
| for POST.
*/

$all   = ['admin', 'dispatcher', 'driver', 'customer'];
$staff = ['dispatcher', 'admin'];

return [
    // Parcels
    'parcels/quote'  => [['customer', 'admin'], 'GET',  ['ParcelController', 'apiQuote']],
    'parcels/book'   => [['customer'],          'POST', ['ParcelController', 'apiBook']],
    'parcels/cancel' => [['customer', 'admin'], 'POST', ['ParcelController', 'apiCancel']],
    'parcels/create' => [['admin'],             'POST', ['ParcelController', 'apiCreate']],
    'parcels/update' => [['admin'],             'POST', ['ParcelController', 'apiUpdate']],
    'parcels/status' => [['admin'],             'POST', ['ParcelController', 'apiStatus']],

    // Dispatch
    'dispatch/preview'  => [$staff, 'POST', ['DispatchController', 'apiPreview']],
    'dispatch/create'   => [$staff, 'POST', ['DispatchController', 'apiCreate']],
    'dispatch/dispatch' => [$staff, 'POST', ['DispatchController', 'apiDispatch']],
    'dispatch/cancel'   => [$staff, 'POST', ['DispatchController', 'apiCancel']],

    // Driver
    'driver/current'      => [['driver'], 'GET',  ['DriverController', 'apiCurrent']],
    'driver/start'        => [['driver'], 'POST', ['DriverController', 'apiStart']],
    'driver/ping'         => [['driver'], 'POST', ['DriverController', 'apiPing']],
    'driver/complete'     => [['driver'], 'POST', ['DriverController', 'apiComplete']],
    'driver/fail'         => [['driver'], 'POST', ['DriverController', 'apiFail']],
    'driver/availability' => [['driver'], 'POST', ['DriverController', 'apiAvailability']],

    // Road network
    'network/graph'   => [$all,      'GET',  ['NetworkController', 'apiGraph']],
    'network/compare' => [$staff,    'GET',  ['NetworkController', 'apiCompare']],
    'network/edge'    => [['admin'], 'POST', ['NetworkController', 'apiEdge']],

    // Notifications
    'notifications/list' => [$all, 'GET',  ['NotificationController', 'apiList']],
    'notifications/read' => [$all, 'POST', ['NotificationController', 'apiRead']],

    // Live tracking
    'tracking/parcel' => [['customer'], 'GET', ['TrackingController', 'apiParcel']],
    'tracking/route'  => [$staff,       'GET', ['TrackingController', 'apiRoute']],
    'tracking/fleet'  => [$staff,       'GET', ['TrackingController', 'apiFleet']],

    // Reports (admin)
    'reports/parcels'     => [['admin'], 'GET',  ['ReportController', 'apiParcels']],
    'reports/settlements' => [['admin'], 'GET',  ['ReportController', 'apiSettlements']],
    'reports/settle'      => [['admin'], 'POST', ['ReportController', 'apiSettle']],

    // Public (no login)
    'public/track' => [null, 'GET', ['TrackingController', 'apiPublicTrack']],
];
