<?php

/*
|--------------------------------------------------------------------------
| PORTAL + API GUARDS AND NAVIGATION
|--------------------------------------------------------------------------
*/

/**
 * Top of every portal page: log-in check, then role check. Returns the user.
 */
function portal_guard($role)
{
    if (!Auth::check()) {
        header('Location: ../auth/login.php?role=' . urlencode($role));
        exit;
    }

    Auth::requireRole($role);

    return Auth::user();
}

/**
 * Top of every API action. $roles = one role or a list.
 */
function api_guard($roles, $method = 'GET')
{
    $roles = is_array($roles) ? $roles : [$roles];

    if (!Auth::check()) {
        Response::json(['success' => false, 'message' => 'Please log in again.'], 401);
    }

    $user = Auth::user();

    if (!in_array($user['role'] ?? '', $roles, true)) {
        Response::json(['success' => false, 'message' => 'Access denied.'], 403);
    }

    if (Request::method() !== $method) {
        Response::json(['success' => false, 'message' => 'Method not allowed.'], 405);
    }

    if ($method === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');

        if (!csrf_valid($token)) {
            Response::json(['success' => false, 'message' => 'Your session expired. Refresh the page and try again.'], 419);
        }
    }

    return $user;
}

/**
 * JSON body (fetch) or classic form post.
 */
function api_input()
{
    $json = Request::jsonBody();

    return is_array($json) ? $json : $_POST;
}

/**
 * Run an API action and turn unexpected errors into a safe JSON message.
 */
function api_run($callback)
{
    try {
        $result = $callback();
        $status = (!empty($result['success']) || !isset($result['success'])) ? 200 : 422;

        // A controller may set an exact HTTP status (e.g. 404) with '_status'.
        if (is_array($result) && isset($result['_status'])) {
            $status = (int) $result['_status'];
            unset($result['_status']);
        }
        Response::json($result, $status);
    } catch (Throwable $e) {
        error_log('[Navix API] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        Response::json(['success' => false, 'message' => 'Something went wrong on the server. Please try again.'], 500);
    }
}

/**
 * Handle a classic portal form POST with CSRF + PRG redirect.
 * $handler returns ['success' => bool, 'message' => string].
 */
function handle_portal_post($handler, $redirectTo = null)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    if (!csrf_valid($_POST['csrf_token'] ?? '')) {
        flash('error', 'Your session expired. Please try again.');
    } else {
        try {
            $result = $handler($_POST);
            flash(!empty($result['success']) ? 'success' : 'error', $result['message'] ?? 'Done.');
        } catch (Throwable $e) {
            error_log('[Navix] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            flash('error', 'Something went wrong. Please try again.');
        }
    }

    header('Location: ' . ($redirectTo ?? ($_SERVER['REQUEST_URI'] ?? '')));
    exit;
}

/**
 * Sidebar links per portal: key => [file, icon, label].
 */
function portal_nav($role)
{
    $nav = [
        'admin' => [
            'Overview' => [
                'dashboard' => ['dashboard.php', 'dashboard', 'Dashboard'],
                'live'      => ['live.php', 'map', 'Live Fleet Map'],
                'analytics' => ['analytics.php', 'layers', 'Analytics']
            ],
            'Operations' => [
                'parcels'   => ['parcels.php', 'parcel', 'Parcels'],
                'routes'    => ['routes.php', 'route', 'Routes'],
                'network'   => ['network.php', 'map-pin', 'Road Network']
            ],
            'People & Fleet' => [
                'drivers'     => ['drivers.php', 'truck', 'Drivers'],
                'vehicles'    => ['vehicles.php', 'box', 'Vehicles'],
                'dispatchers' => ['dispatchers.php', 'user', 'Dispatchers'],
                'customers'   => ['customers.php', 'home', 'Customers']
            ]
        ],
        'dispatcher' => [
            'Overview' => [
                'dashboard' => ['dashboard.php', 'dashboard', 'Dashboard'],
                'live'      => ['live.php', 'map', 'Live Fleet Map']
            ],
            'Routing' => [
                'planning' => ['planning.php', 'route', 'Plan a Route'],
                'routes'   => ['routes.php', 'layers', 'All Routes'],
                'lab'      => ['lab.php', 'search', 'Algorithm Lab']
            ]
        ],
        'driver' => [
            'On the road' => [
                'dashboard' => ['dashboard.php', 'truck', 'Today\'s Route'],
                'history'   => ['history.php', 'calendar', 'Trip History']
            ],
            'Account' => [
                'account' => ['account.php', 'user', 'My Account']
            ]
        ],
        'customer' => [
            'Shipping' => [
                'dashboard' => ['dashboard.php', 'dashboard', 'Dashboard'],
                'book'      => ['book.php', 'plus', 'Book a Parcel'],
                'shipments' => ['shipments.php', 'parcel', 'My Shipments'],
                'track'     => ['track.php', 'map-pin', 'Live Tracking']
            ],
            'Account' => [
                'account' => ['account.php', 'user', 'My Account']
            ]
        ]
    ];

    return $nav[$role] ?? [];
}

function portal_role_label($role)
{
    $labels = ['admin' => 'Administrator', 'dispatcher' => 'Dispatcher', 'driver' => 'Driver', 'customer' => 'Customer'];

    return $labels[$role] ?? 'User';
}

/*
| Small reusable view pieces.
*/
function portal_banner($eyebrow, $title, $text, $actionsHtml = '')
{
    $base = '../../../assets/images/illustrations/';

    return '<section class="banner reveal">'
        . '<img class="banner__img" src="' . $base . 'dark_truck.jpg" data-theme-image data-light-src="' . $base . 'light_truck.jpg" data-dark-src="' . $base . 'dark_truck.jpg" alt="">'
        . '<span class="eyebrow">' . e($eyebrow) . '</span>'
        . '<h2>' . e($title) . '</h2>'
        . '<p>' . e($text) . '</p>'
        . ($actionsHtml !== '' ? '<div class="banner__actions">' . $actionsHtml . '</div>' : '')
        . '</section>';
}

function stat_card($icon, $tone, $label, $value, $hint = '')
{
    return '<div class="card stat reveal">'
        . '<div class="stat__icon' . ($tone !== '' ? ' stat__icon--' . e($tone) : '') . '">' . navix_icon($icon) . '</div>'
        . '<div><div class="stat__label">' . e($label) . '</div>'
        . '<div class="stat__value">' . e($value) . '</div>'
        . ($hint !== '' ? '<div class="stat__hint">' . e($hint) . '</div>' : '')
        . '</div></div>';
}

function empty_state($icon, $title, $text, $actionHtml = '')
{
    return '<div class="empty">' . navix_icon($icon) . '<strong>' . e($title) . '</strong><span>' . e($text) . '</span>' . $actionHtml . '</div>';
}

function hub_options($hubs, $selectedId = 0)
{
    $html = '<option value="">Choose an area…</option>';

    foreach ($hubs as $hub) {
        $selected = (int) $hub['id'] === (int) $selectedId ? ' selected' : '';
        $html .= '<option value="' . (int) $hub['id'] . '"' . $selected . '>' . e($hub['area'] . ' — ' . $hub['name']) . '</option>';
    }

    return $html;
}
