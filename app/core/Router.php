<?php

/*
|--------------------------------------------------------------------------
| API ROUTER
|--------------------------------------------------------------------------
| Resolves ?route=resource/action against app/config/api_routes.php,
| applies the auth / role / method / CSRF guard, then runs the controller
| action and sends its result as JSON.
*/

class Router
{
    public static function dispatch($route)
    {
        $routes = require PROJECT_ROOT . '/app/config/api_routes.php';
        $route = trim((string) $route, '/');

        if (!isset($routes[$route])) {
            Response::json(['success' => false, 'message' => 'Unknown action.'], 404);
        }

        [$roles, $method, $handler] = $routes[$route];

        if ($roles === null) {
            if (Request::method() !== $method) {
                Response::json(['success' => false, 'message' => 'Method not allowed.'], 405);
            }
            $user = null;
        } else {
            $user = api_guard($roles, $method);
        }

        $input = $method === 'GET' ? $_GET : api_input();

        api_run(function () use ($handler, $user, $input) {
            return call_user_func($handler, $user, $input);
        });
    }
}
