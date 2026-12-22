
<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

/*
|--------------------------------------------------------------------------
| NAVIX PORTAL CONFIGURATION
|--------------------------------------------------------------------------
*/

$roles = [
    'admin'      => 'Admin Portal',
    'dispatcher' => 'Dispatcher Portal',
    'driver'     => 'Driver Portal',
    'customer'   => 'Customer Portal'
];

$role = $_GET['role'] ?? 'admin';

if (!array_key_exists($role, $roles)) {
    $role = 'admin';
}

$portalName = $roles[$role];

/*
|--------------------------------------------------------------------------
| LOGIN VARIABLES
|--------------------------------------------------------------------------
*/

$errorMessage = '';
$emailValue = '';

/*
|--------------------------------------------------------------------------
| DASHBOARD PATHS
|--------------------------------------------------------------------------
*/

$dashboardPaths = [
    'admin'      => '../admin/dashboard.php',
    'dispatcher' => '../dispatcher/dashboard.php',
    'driver'     => '../driver/dashboard.php',
    'customer'   => '../customer/dashboard.php'
];

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| ALREADY AUTHENTICATED USER
|--------------------------------------------------------------------------
*/

if (Auth::check()) {

    $loggedInUser = Auth::user();

    if (
        isset($loggedInUser['role']) &&
        isset($dashboardPaths[$loggedInUser['role']])
    ) {
        header(
            'Location: ' . $dashboardPaths[$loggedInUser['role']]
        );
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| LOGIN FORM SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $remember = isset($_POST['remember']) &&
                $_POST['remember'] === '1';

    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['login_csrf_token'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | CSRF VALIDATION
    |--------------------------------------------------------------------------
    */

    if (
        empty($submittedToken) ||
        empty($sessionToken) ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        $errorMessage =
            'Your request could not be verified. Please refresh the page and try again.';

    }

    /*
    |--------------------------------------------------------------------------
    | INPUT VALIDATION
    |--------------------------------------------------------------------------
    */

    elseif ($emailValue === '' || $password === '') {

        $errorMessage =
            'Please enter your email address and password.';

    }

    elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {

        $errorMessage =
            'Please enter a valid email address.';

    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    else {

        // Find the user using their email address.
        $user = AccountService::findByEmail($emailValue);

        // Verify the credentials.
        if (
            !$user ||
            !isset($user['password_hash']) ||
            !password_verify($password, $user['password_hash'])
        ) {

            $errorMessage =
                'Invalid email address or password.';

        }

        /*
        |--------------------------------------------------------------------------
        | ACCOUNT STATUS
        |--------------------------------------------------------------------------
        */

        elseif (
            !isset($user['account_status']) ||
            $user['account_status'] !== 'active'
        ) {

            $errorMessage =
                'Your account is not active. Please contact the administrator.';

        }

        /*
        |--------------------------------------------------------------------------
        | ROLE VERIFICATION
        |--------------------------------------------------------------------------
        */

        elseif (!isset($user['role']) || $user['role'] !== $role) {

            $errorMessage =
                'This account does not belong to the selected portal. Please select the correct portal.';

        }

        /*
        |--------------------------------------------------------------------------
        | ROLE VALIDATION
        |--------------------------------------------------------------------------
        */

        elseif (!isset($dashboardPaths[$user['role']])) {

            $errorMessage =
                'Your account role is not recognized. Please contact the administrator.';

        }

        /*
        |--------------------------------------------------------------------------
        | CREATE AUTHENTICATED SESSION
        |--------------------------------------------------------------------------
        */

        else {

            // Login user and optionally create Remember Me token.
            $loginSuccessful = Auth::login($user, $remember);

            if ($loginSuccessful) {

                // Generate a new CSRF token after authentication.
                $_SESSION['login_csrf_token'] =
                    bin2hex(random_bytes(32));

                // Redirect to the dashboard belonging to the user's role.
                header(
                    'Location: ' . $dashboardPaths[$user['role']]
                );
                exit;

            } else {

                $errorMessage =
                    'Unable to sign in. Please try again.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sign In | Navix</title>

    <link rel="icon"
          type="image/jpeg"
          href="../../../assets/images/logo/dark_logo.jpg">

    <link rel="stylesheet"
          href="../../../assets/css/main.css">

    <!-- Apply the saved global theme -->
    <script src="../../../assets/js/theme.js"></script>
<script src="../../../assets/js/toast.js"></script>
<script src="../../../assets/js/dropdown.js"></script>


    <link rel="stylesheet" href="../../../assets/css/pages/login.css">
</head>

<body>

<div class="login-page">

    <!-- LEFT: BRANDING -->

    <section class="brand-panel">

        <a href="../../../index.php" class="brand-logo">

            <img src="../../../assets/images/logo/dark_logo.jpg"
                 alt="Navix logo">

            <span>NAVIX</span>

        </a>

        <div class="brand-content">

            <div class="brand-eyebrow">
                Intelligent Logistics Management
            </div>

            <h1>
                Move Smarter.<br>
                Deliver <span>Better.</span>
            </h1>

            <p class="brand-description">
                Manage shipments, coordinate deliveries and optimize routes
                with one connected logistics platform.
            </p>

        </div>

        <div class="brand-footer">
            &copy; 2026 Navix &nbsp;|&nbsp; Move Smarter. Deliver Better.
        </div>

    </section>


    <!-- RIGHT: LOGIN -->

    <section class="login-panel">

        <div class="login-content">

            <!-- PORTAL BADGE -->

            <div class="portal-badge">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path>

                    <path d="m9 12 2 2 4-4"></path>

                </svg>

                <?php
                echo htmlspecialchars(
                    $portalName,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

            </div>


            <h2 class="login-heading">
                Welcome back
            </h2>

            <p class="login-subtitle">
                Sign in to continue to your Navix workspace.
            </p>


            <!-- GENERAL LOGIN ERROR -->

            <div class="login-alert
                <?php echo $errorMessage !== '' ? 'visible' : ''; ?>"
                id="loginAlert"
                role="alert"
                aria-live="polite">

                <?php
                echo htmlspecialchars(
                    $errorMessage,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

            </div>


            <!-- LOGIN FORM -->

            <form id="loginForm"
                  method="POST"
                  action=""
                  autocomplete="on"
                  novalidate>

                <!-- CSRF TOKEN -->

                <input type="hidden"
                       name="csrf_token"
                       value="<?php
                       echo htmlspecialchars(
                           $_SESSION['login_csrf_token'],
                           ENT_QUOTES,
                           'UTF-8'
                       );
                       ?>">


                <!-- EMAIL -->

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            value="<?php
                            echo htmlspecialchars(
                                $emailValue,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>"
                            aria-describedby="emailError"
                        >

                    </div>

                    <div class="field-error"
                         id="emailError">
                    </div>

                </div>


                <!-- PASSWORD -->

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="password-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            aria-describedby="passwordError"
                        >

                        <!-- SHOW / HIDE PASSWORD BUTTON -->

                        <button
                            type="button"
                            class="password-toggle"
                            id="passwordToggle"
                            aria-label="Show password"
                            title="Show password">

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">

                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>

                                <circle cx="12" cy="12" r="3"></circle>

                            </svg>

                        </button>

                    </div>

                    <div class="field-error"
                         id="passwordError">
                    </div>

                </div>


                <!-- KEEP ME SIGNED IN -->

                <div class="remember-option">

                    <label for="remember">

                        <input
                            type="checkbox"
                            id="remember"
                            name="remember"
                            value="1"
                        >

                        <span>Keep me signed in</span>

                    </label>

                    <small>
                        Stay signed in for up to 30 days
                    </small>

                </div>


                <!-- SIGN IN BUTTON -->

                <button type="submit"
                        class="login-button">

                    Sign in to Navix

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="M5 12h14"></path>

                        <path d="m12 5 7 7-7 7"></path>

                    </svg>

                </button>

            </form>


            <!-- BACK TO PORTAL SELECTION -->

            <div class="back-link">

                <a href="../../../index.php#portals">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="m12 19-7-7 7-7"></path>

                        <path d="M19 12H5"></path>

                    </svg>

                    Back to portal selection

                </a>

            </div>

        </div>

    </section>

</div>


<!-- FORM VALIDATION AND PASSWORD VISIBILITY -->

<script src="../../../assets/js/pages/login.js"></script>

</body>

</html>
