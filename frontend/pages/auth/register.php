<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

/*
|--------------------------------------------------------------------------
| CUSTOMER REGISTRATION
|--------------------------------------------------------------------------
*/

$errorMessage = '';
$successMessage = '';

$nameValue = '';
$emailValue = '';
$phoneValue = '';

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['register_csrf_token'])) {
    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| REGISTRATION SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nameValue = trim($_POST['full_name'] ?? '');
    $emailValue = trim($_POST['email'] ?? '');
    $phoneValue = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['register_csrf_token'] ?? '';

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
    | NAME VALIDATION
    |--------------------------------------------------------------------------
    */

    elseif ($nameValue === '') {

        $errorMessage = 'Please enter your full name.';

    }

    elseif (strlen($nameValue) < 2 || strlen($nameValue) > 100) {

        $errorMessage =
            'Your name must be between 2 and 100 characters.';

    }

    /*
    |--------------------------------------------------------------------------
    | EMAIL VALIDATION
    |--------------------------------------------------------------------------
    */

    elseif ($emailValue === '') {

        $errorMessage = 'Please enter your email address.';

    }

    elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {

        $errorMessage = 'Please enter a valid email address.';

    }

    /*
    |--------------------------------------------------------------------------
    | PHONE VALIDATION (OPTIONAL)
    |--------------------------------------------------------------------------
    */

    elseif (
        $phoneValue !== '' &&
        strlen($phoneValue) > 20
    ) {

        $errorMessage =
            'Phone number must not exceed 20 characters.';

    }

    /*
    |--------------------------------------------------------------------------
    | PASSWORD VALIDATION
    |--------------------------------------------------------------------------
    */

    elseif (strlen($password) < 8) {

        $errorMessage =
            'Password must contain at least 8 characters.';

    }

    elseif ($password !== $confirmPassword) {

        $errorMessage =
            'Passwords do not match. Please try again.';

    }

    /*
    |--------------------------------------------------------------------------
    | CHECK DUPLICATE EMAIL
    |--------------------------------------------------------------------------
    */

    else {

        try {

            $existingUser = AccountService::findByEmail($emailValue);

            if ($existingUser) {

                $errorMessage =
                    'An account with this email address already exists.';

            }

            /*
            |--------------------------------------------------------------------------
            | CREATE CUSTOMER ACCOUNT
            |--------------------------------------------------------------------------
            */

            else {

                $userData = [
                    'full_name'      => $nameValue,
                    'email'          => $emailValue,
                    'phone'          => $phoneValue !== '' ? $phoneValue : null,
                    'password'       => $password,

                    // Public registration can ONLY create customers
                    'role'           => 'customer',

                    // New customer accounts are active by default
                    'account_status' => 'active'
                ];

                $createResult = AccountService::registerCustomer($userData);
                $created = !empty($createResult["success"]);

                if ($created) {

                    $successMessage =
                        'Your Navix customer account has been created successfully. You can now sign in.';

                    // Clear form values after successful registration
                    $nameValue = '';
                    $emailValue = '';
                    $phoneValue = '';

                    // Regenerate CSRF token
                    $_SESSION['register_csrf_token'] =
                        bin2hex(random_bytes(32));

                } else {

                    $errorMessage =
                        'Unable to create your account. Please try again.';

                }

            }

        } catch (Throwable $e) {

            $errorMessage =
                'Something went wrong while creating your account. Please try again.';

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

    <title>Create Account | Navix</title>

    <link rel="icon"
          type="image/jpeg"
          href="../../../assets/images/logo/dark_logo.jpg">

    <link rel="stylesheet"
          href="../../../assets/css/main.css">

    <script src="../../../assets/js/theme.js"></script>
<script src="../../../assets/js/toast.js"></script>
<script src="../../../assets/js/dropdown.js"></script>


    <link rel="stylesheet" href="../../../assets/css/pages/register.css">
</head>

<body>

<div class="register-page">

    <!-- BRANDING -->

    <section class="brand-panel">

        <a href="../../../index.php" class="brand-logo">

            <img src="../../../assets/images/logo/dark_logo.jpg"
                 alt="Navix logo">

            <span>NAVIX</span>

        </a>

        <div class="brand-content">

            <div class="brand-eyebrow">
                Customer Account
            </div>

            <h1>
                Your deliveries.<br>
                <span>One place.</span>
            </h1>

            <p class="brand-description">
                Create your Navix customer account to access your shipment
                information and follow your deliveries through one connected
                logistics platform.
            </p>

        </div>

        <div class="brand-footer">
            &copy; 2026 Navix &nbsp;|&nbsp; Move Smarter. Deliver Better.
        </div>

    </section>


    <!-- REGISTRATION FORM -->

    <section class="register-panel">

        <div class="register-content">

            <h2 class="register-heading">
                Create your account
            </h2>

            <p class="register-subtitle">
                Register as a Navix customer to get started.
            </p>


            <!-- ERROR MESSAGE -->

            <?php if ($errorMessage !== ''): ?>

                <div class="register-alert error-alert"
                     role="alert">

                    <?php
                    echo htmlspecialchars(
                        $errorMessage,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </div>

            <?php endif; ?>


            <!-- SUCCESS MESSAGE -->

            <?php if ($successMessage !== ''): ?>

                <div class="register-alert success-alert"
                     role="status">

                    <?php
                    echo htmlspecialchars(
                        $successMessage,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                    <div style="margin-top: 12px;">

                        <a href="login.php?role=customer"
                           style="color: inherit; font-weight: 700;">

                            Go to Customer Sign In

                        </a>

                    </div>

                </div>

            <?php endif; ?>


            <!-- FORM -->

            <?php if ($successMessage === ''): ?>

                <form method="POST"
                      action=""
                      autocomplete="on">

                    <!-- CSRF TOKEN -->

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php
                           echo htmlspecialchars(
                               $_SESSION['register_csrf_token'],
                               ENT_QUOTES,
                               'UTF-8'
                           );
                           ?>">


                    <!-- FULL NAME -->

                    <div class="form-group">

                        <label for="full_name">
                            Full Name
                        </label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            autocomplete="name"
                            maxlength="100"
                            value="<?php
                            echo htmlspecialchars(
                                $nameValue,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>"
                            required
                        >

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            autocomplete="email"
                            autocapitalize="none"
                            spellcheck="false"
                            value="<?php
                            echo htmlspecialchars(
                                $emailValue,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>"
                            required
                        >

                    </div>


                    <!-- PHONE -->

                    <div class="form-group">

                        <label for="phone">
                            Phone Number <span style="font-weight: 400;">(Optional)</span>
                        </label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            autocomplete="tel"
                            maxlength="20"
                            value="<?php
                            echo htmlspecialchars(
                                $phoneValue,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>"
                        >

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
                                placeholder="Create a password (8+ characters)"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="password"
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

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="password-input"
                                placeholder="Enter your password again"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="confirm_password"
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

                    </div>


                    <!-- SUBMIT -->

                    <button type="submit"
                            class="register-button">

                        Create Customer Account

                    </button>

                </form>

            <?php endif; ?>


            <!-- SIGN IN LINK -->

            <div class="account-link">

                Already have an account?

                <a href="login.php?role=customer">
                    Sign in
                </a>

            </div>


            <!-- HOME LINK -->

            <div class="back-link">

                <a href="../../../index.php">
                    Back to Navix home
                </a>

            </div>

        </div>

    </section>

</div>


<!-- PASSWORD VISIBILITY -->

<script src="../../../assets/js/pages/register.js"></script>

</body>

</html>