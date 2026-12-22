<?php

/*
|--------------------------------------------------------------------------
| ACCOUNT SERVICE - registration, profiles, passwords, staff accounts
|--------------------------------------------------------------------------
*/

class AccountService
{
    public static function findByEmail($email)
    {
        return DaoFactory::getUserDao()->findByEmail($email);
    }

    public static function findById($userId)
    {
        return DaoFactory::getUserDao()->findById($userId);
    }

    /**
     * Create any account. Passwords are ALWAYS hashed here.
     */
    public static function createUser($data, $role)
    {
        if (!in_array($role, User::ROLES, true)) {
            return ['success' => false, 'message' => 'Invalid role.'];
        }

        if (DaoFactory::getUserDao()->findByEmail($data['email'])) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $userId = DaoFactory::getUserDao()->insert([
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'phone'         => $data['phone'] ?? null,
            'address'       => $data['address'] ?? null,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'          => $role
        ]);

        return ['success' => true, 'message' => ucfirst($role) . ' account created.', 'user_id' => $userId];
    }

    public static function registerCustomer($data)
    {
        $result = self::createUser($data, 'customer');

        if ($result['success']) {
            NotificationService::notify($result['user_id'], 'Welcome to Navix', 'Book your first parcel and follow it live on the map.', 'book.php');
        }

        return $result;
    }

    public static function updateProfile($userId, $data)
    {
        if (DaoFactory::getUserDao()->emailTakenByOther($data['email'], $userId)) {
            return ['success' => false, 'message' => 'That email is used by another account.'];
        }

        DaoFactory::getUserDao()->updateProfile($userId, $data);

        return ['success' => true, 'message' => 'Profile updated.'];
    }

    public static function changePassword($userId, $currentPassword, $newPassword)
    {
        $user = DaoFactory::getUserDao()->findById($userId);

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Your current password is incorrect.'];
        }

        DaoFactory::getUserDao()->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        DaoFactory::getRememberTokenDao()->deleteByUser($userId);

        return ['success' => true, 'message' => 'Password changed. Other remembered devices were signed out.'];
    }

    public static function resetPassword($userId, $newPassword)
    {
        DaoFactory::getUserDao()->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        DaoFactory::getRememberTokenDao()->deleteByUser($userId);

        return ['success' => true, 'message' => 'Password reset.'];
    }

    public static function getUsersByRole($role, $search = '')
    {
        return DaoFactory::getUserDao()->findAllByRole($role, $search);
    }

    /**
     * Suspend / re-activate. A driver on an active route cannot be suspended.
     */
    public static function toggleStatus($userId, $actingAdminId)
    {
        $user = DaoFactory::getUserDao()->findById($userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        if ((int) $userId === (int) $actingAdminId) {
            return ['success' => false, 'message' => 'You cannot suspend your own account.'];
        }

        $newStatus = $user['account_status'] === 'active' ? 'suspended' : 'active';

        if ($newStatus === 'suspended' && $user['role'] === 'driver') {
            $driver = DaoFactory::getDriverDao()->findByUserId($userId);

            if ($driver && !empty($driver['active_route_id'])) {
                return ['success' => false, 'message' => 'This driver has an active route. Cancel or finish it first.'];
            }
        }

        DaoFactory::getUserDao()->setStatus($userId, $newStatus);

        if ($newStatus === 'suspended') {
            DaoFactory::getRememberTokenDao()->deleteByUser($userId);
        }

        return ['success' => true, 'message' => $user['full_name'] . ' is now ' . $newStatus . '.'];
    }
}
