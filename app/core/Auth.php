<?php

require_once __DIR__ . '/Database.php';

/*
|--------------------------------------------------------------------------
| SESSION CONFIGURATION
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}


class Auth {
    private static $allowedRoles = [
        'admin',
        'dispatcher',
        'driver',
        'customer'
    ];

    private static $rememberCookieName = 'navix_remember';

    private static $rememberDuration = 2592000;


    /*
    |--------------------------------------------------------------------------
    | CHECK LOGIN AND VALIDATE CURRENT SESSION AGAINST DATABASE
    |--------------------------------------------------------------------------
    */

    public static function check()
    {
        // If a session already exists, validate it against the database
        if (
            isset($_SESSION['user']['id']) &&
            isset($_SESSION['user']['role'])
        ) {

            try {

                // Fetch the latest user record from the database
                $user = DaoFactory::getUserDao()->findById(
                    $_SESSION['user']['id']
                );

                // User no longer exists
                if (!$user) {
                    self::logout();
                    return false;
                }

                // Account must currently be active
                if (
                    !isset($user['account_status']) ||
                    $user['account_status'] !== 'active'
                ) {
                    self::logout();
                    return false;
                }

                // Role must currently be valid
                if (
                    !isset($user['role']) ||
                    !in_array(
                        $user['role'],
                        self::$allowedRoles,
                        true
                    )
                ) {
                    self::logout();
                    return false;
                }

                // Refresh session information from database
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? null,
                    'role' => $user['role']
                ];

                return true;

            } catch (Exception $e) {

                // Do not trust the session if validation fails
                self::logout();
                return false;
            }
        }

        // No active session: attempt Remember Me restoration
        return self::restoreRememberedLogin();
    }


    /*
    |--------------------------------------------------------------------------
    | GET CURRENT USER
    |--------------------------------------------------------------------------
    */

    public static function user()
    {
        if (!self::check()) {
            return null;
        }

        return $_SESSION['user'];
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK USER ROLE
    |--------------------------------------------------------------------------
    */

    public static function hasRole($role)
    {
        return self::check() &&
            $_SESSION['user']['role'] === $role;
    }


    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public static function login($user, $remember = false)
    {
        // Validate required user information
        if (
            !isset($user['id']) ||
            !isset($user['full_name']) ||
            !isset($user['email']) ||
            !isset($user['role']) ||
            !in_array(
                $user['role'],
                self::$allowedRoles,
                true
            )
        ) {
            return false;
        }

        // Only active accounts are allowed
        if (
            !isset($user['account_status']) ||
            $user['account_status'] !== 'active'
        ) {
            return false;
        }

        // Prevent session fixation
        session_regenerate_id(true);

        // Store essential user information
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? null,
            'role' => $user['role']
        ];

        // Remove previous persistent login token
        self::revokeCurrentRememberToken();

        // Remove previous Remember Me cookie
        self::clearRememberCookie();

        // Create persistent login if requested
        if ($remember) {
            self::createRememberToken(
                (int)$user['id']
            );
        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE REMEMBER ME TOKEN
    |--------------------------------------------------------------------------
    */

    private static function createRememberToken($userId)
    {
        try {

            $selector = bin2hex(random_bytes(16));
            $validator = bin2hex(random_bytes(32));

            $tokenHash = hash('sha256', $validator);

            $expires = time() + self::$rememberDuration;

            $expiresAt = date(
                'Y-m-d H:i:s',
                $expires
            );

            DaoFactory::getRememberTokenDao()->insert(
                $userId,
                $selector,
                $tokenHash,
                $expiresAt
            );

            $cookieValue = $selector . ':' . $validator;

            self::setRememberCookie(
                $cookieValue,
                $expires
            );

        } catch (Exception $e) {

            self::clearRememberCookie();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | RESTORE REMEMBERED LOGIN
    |--------------------------------------------------------------------------
    */

    public static function restoreRememberedLogin()
    {
        // Don't restore if already logged in
        if (
            isset($_SESSION['user']['id'])
        ) {
            return true;
        }

        // Check Remember Me cookie
        if (
            empty($_COOKIE[self::$rememberCookieName])
        ) {
            return false;
        }

        $cookieValue =
            $_COOKIE[self::$rememberCookieName];

        $parts = explode(':', $cookieValue, 2);

        if (count($parts) !== 2) {
            self::clearRememberCookie();
            return false;
        }

        $selector = $parts[0];
        $validator = $parts[1];

        // Validate token format
        if (
            !preg_match('/^[a-f0-9]{32}$/', $selector) ||
            !preg_match('/^[a-f0-9]{64}$/', $validator)
        ) {
            self::clearRememberCookie();
            return false;
        }

        try {

            $tokenRecord = DaoFactory::getRememberTokenDao()->findBySelector($selector);

            if (!$tokenRecord) {
                self::clearRememberCookie();
                return false;
            }

            // Check token expiration
            if (
                strtotime($tokenRecord['expires_at']) <= time()
            ) {
                self::deleteRememberToken($selector);
                self::clearRememberCookie();
                return false;
            }

            // Verify token hash
            $submittedHash = hash(
                'sha256',
                $validator
            );

            if (
                !hash_equals(
                    $tokenRecord['token_hash'],
                    $submittedHash
                )
            ) {
                self::deleteRememberToken($selector);
                self::clearRememberCookie();
                return false;
            }

            // Retrieve current user
            $user = DaoFactory::getUserDao()->findById(
                $tokenRecord['user_id']
            );

            if (!$user) {
                self::deleteRememberToken($selector);
                self::clearRememberCookie();
                return false;
            }

            // Verify account status
            if (
                !isset($user['account_status']) ||
                $user['account_status'] !== 'active'
            ) {
                self::deleteRememberToken($selector);
                self::clearRememberCookie();
                return false;
            }

            // Verify role
            if (
                !isset($user['role']) ||
                !in_array(
                    $user['role'],
                    self::$allowedRoles,
                    true
                )
            ) {
                self::deleteRememberToken($selector);
                self::clearRememberCookie();
                return false;
            }

            // Regenerate session ID
            session_regenerate_id(true);

            // Restore session using current database information
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'phone' => $user['phone'] ?? null,
                'role' => $user['role']
            ];

            // Rotate Remember Me validator
            $newValidator = bin2hex(
                random_bytes(32)
            );

            $newHash = hash(
                'sha256',
                $newValidator
            );

            DaoFactory::getRememberTokenDao()->updateHash($selector, $newHash);

            // Update cookie with new validator
            self::setRememberCookie(
                $selector . ':' . $newValidator,
                strtotime($tokenRecord['expires_at'])
            );

            return true;

        } catch (Exception $e) {

            self::clearRememberCookie();
            return false;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | SET REMEMBER COOKIE
    |--------------------------------------------------------------------------
    */

    private static function setRememberCookie(
        $value,
        $expires
    )
    {
        setcookie(
            self::$rememberCookieName,
            $value,
            [
                'expires' => $expires,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );

        $_COOKIE[self::$rememberCookieName] = $value;
    }


    /*
    |--------------------------------------------------------------------------
    | CLEAR REMEMBER COOKIE
    |--------------------------------------------------------------------------
    */

    private static function clearRememberCookie()
    {
        setcookie(
            self::$rememberCookieName,
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );

        unset($_COOKIE[self::$rememberCookieName]);
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE TOKEN FROM DATABASE
    |--------------------------------------------------------------------------
    */

    private static function deleteRememberToken($selector)
    {
        DaoFactory::getRememberTokenDao()->deleteBySelector($selector);
    }


    /*
    |--------------------------------------------------------------------------
    | REVOKE CURRENT REMEMBER TOKEN
    |--------------------------------------------------------------------------
    */

    private static function revokeCurrentRememberToken()
    {
        if (
            empty($_COOKIE[self::$rememberCookieName])
        ) {
            return;
        }

        $parts = explode(
            ':',
            $_COOKIE[self::$rememberCookieName],
            2
        );

        if (
            count($parts) === 2 &&
            preg_match('/^[a-f0-9]{32}$/', $parts[0])
        ) {
            try {

                self::deleteRememberToken(
                    $parts[0]
                );

            } catch (Exception $e) {

                // Cookie will still be cleared
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public static function logout()
    {
        // Revoke persistent token
        self::revokeCurrentRememberToken();

        // Clear Remember Me cookie
        self::clearRememberCookie();

        // Clear session data
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {

            // Remove session cookie
            if (ini_get('session.use_cookies')) {

                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => 'Lax'
                    ]
                );
            }

            // Destroy session
            session_destroy();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | REQUIRE LOGIN
    |--------------------------------------------------------------------------
    */

    public static function requireLogin()
    {
        if (!self::check()) {
            http_response_code(401);
            exit('Please log in first.');
        }
    }


    /*
    |--------------------------------------------------------------------------
    | REQUIRE ROLE
    |--------------------------------------------------------------------------
    */

    public static function requireRole($role)
    {
        self::requireLogin();

        if (!self::hasRole($role)) {
            http_response_code(403);
            exit('Access denied.');
        }
    }
}