<?php

/*
| Shared "My Account" page (customer, driver). Expects $portalUser.
*/

$userId = (int) $portalUser['id'];

handle_portal_post(function ($input) use ($userId) {
    if (($input['form'] ?? '') === 'password') {
        return AccountController::changePassword($userId, $input);
    }

    return AccountController::updateProfile($userId, $input);
});

$account = AccountService::findById($userId);

$activePage = 'account';
$pageTitle = 'My Account';
$pageSubtitle = 'Profile and security';

ob_start();
?>

<section class="grid grid-2">
    <form class="card reveal" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="profile">
        <div class="card__head"><div><h2>Profile</h2><p>Used to pre-fill your bookings</p></div></div>
        <div class="card__body form">
            <div class="field"><label for="full_name">Full name</label><input class="input" id="full_name" name="full_name" required value="<?= e($account['full_name']) ?>"></div>
            <div class="form-row">
                <div class="field"><label for="email">Email</label><input class="input" id="email" type="email" name="email" required value="<?= e($account['email']) ?>"></div>
                <div class="field"><label for="phone">Phone</label><input class="input" id="phone" name="phone" value="<?= e($account['phone']) ?>"></div>
            </div>
            <div class="field"><label for="address">Address</label><input class="input" id="address" name="address" value="<?= e($account['address']) ?>"></div>
            <div><button class="btn btn--primary" type="submit">Save profile</button></div>
        </div>
    </form>

    <form class="card reveal" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="password">
        <div class="card__head"><div><h2>Change password</h2><p>At least <?= User::MIN_PASSWORD ?> characters</p></div></div>
        <div class="card__body form">
            <div class="field"><label for="current_password">Current password</label><input class="input" id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="field"><label for="new_password">New password</label><input class="input" id="new_password" type="password" name="new_password" required autocomplete="new-password"></div>
            <div class="field"><label for="confirm_password">Confirm new password</label><input class="input" id="confirm_password" type="password" name="confirm_password" required autocomplete="new-password"></div>
            <div><button class="btn btn--primary" type="submit">Update password</button></div>
            <dl class="kv">
                <dt>Account type</dt><dd><?= e(portal_role_label($account['role'])) ?></dd>
                <dt>Member since</dt><dd><?= e(formatDate($account['created_at'], 'd M Y')) ?></dd>
            </dl>
        </div>
    </form>
</section>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
