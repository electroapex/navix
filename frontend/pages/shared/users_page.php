<?php

/*
| Admin user list for one role (dispatchers, customers).
| Expects $portalUser, $userRole, $activePage, $pageTitle, $pageSubtitle.
*/

handle_portal_post(function ($input) use ($portalUser, $userRole) {
    $action = $input['action'] ?? '';

    if ($action === 'toggle') {
        return AccountService::toggleStatus((int) ($input['user_id'] ?? 0), (int) $portalUser['id']);
    }

    if ($action === 'reset') {
        return AccountController::resetPassword($input);
    }

    if ($action === 'create') {
        return AccountController::createStaff($input, $userRole);
    }

    return ['success' => false, 'message' => 'Unknown action.'];
});

$search = trim((string) ($_GET['search'] ?? ''));
$users = AccountService::getUsersByRole($userRole, $search);
$pageScripts = ['pages/admin-forms.js'];

ob_start();
?>

<section class="card reveal">
    <div class="card__head">
        <form class="toolbar" method="get"><input class="input input--search" type="search" name="search" value="<?= e($search) ?>" placeholder="Name, email or phone"><button class="btn btn--ghost" type="submit">Search</button></form>
        <button class="btn btn--primary" type="button" data-new-form="user-form"><?= navix_icon('plus') ?> Add <?= e($userRole) ?></button>
    </div>
    <div class="card__body--flush">
        <?php if (count($users) === 0): ?>
            <?= empty_state('user', 'No accounts found', 'Try another search.') ?>
        <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><strong><?= e($user['full_name']) ?></strong></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['phone'] ?? '—') ?></td>
                    <td class="muted"><?= e(formatDate($user['created_at'], 'd M Y')) ?></td>
                    <td><?= statusPill($user['account_status']) ?></td>
                    <td>
                        <div class="actions">
                            <button class="btn btn--ghost btn--sm" type="button" data-fill-form="reset-form" data-record='<?= e(json_encode(['user_id' => $user['id'], 'reset_name' => $user['full_name']])) ?>'>Reset password</button>
                            <form method="post" data-confirm="Change the account status of <?= e($user['full_name']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                <button class="btn btn--sm <?= $user['account_status'] === 'active' ? 'btn--danger' : 'btn--success' ?>" type="submit"><?= $user['account_status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</section>

<dialog class="modal" id="user-modal">
    <form method="post" id="user-form" data-modal="user-modal">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="modal__head"><h2>Add <?= e($userRole) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="field"><label>Full name</label><input class="input" name="full_name" required></div>
            <div class="form-row">
                <div class="field"><label>Email (login)</label><input class="input" type="email" name="email" required></div>
                <div class="field"><label>Phone</label><input class="input" name="phone"></div>
            </div>
            <div class="field"><label>Initial password</label><input class="input" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit">Create account</button></div>
    </form>
</dialog>

<dialog class="modal" id="reset-modal">
    <form method="post" id="reset-form" data-modal="reset-modal">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="user_id">
        <div class="modal__head"><h2>Reset password</h2><button class="icon-btn" type="button" data-modal-close aria-label="Close"><?= navix_icon('close') ?></button></div>
        <div class="modal__body form">
            <div class="field"><label>Account</label><input class="input" name="reset_name" readonly></div>
            <div class="field"><label>New password</label><input class="input" type="password" name="password" minlength="8" required autocomplete="new-password"><small>Remembered devices for this user will be signed out.</small></div>
        </div>
        <div class="modal__foot"><button class="btn btn--ghost" type="button" data-modal-close>Close</button><button class="btn btn--primary" type="submit">Reset password</button></div>
    </form>
</dialog>

<?php
$content = ob_get_clean();
include PROJECT_ROOT . '/frontend/layouts/portal_layout.php';
