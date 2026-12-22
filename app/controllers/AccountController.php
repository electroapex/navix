<?php

class AccountController
{
    public static function register($input)
    {
        $v = new Validator($input);
        $data = [
            'full_name' => $v->text('full_name', 'Full name', 2, 100),
            'email'     => $v->email('email'),
            'phone'     => $v->phone('phone'),
            'password'  => $v->password('password', 'confirm_password')
        ];

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError(), 'errors' => $v->errors()];
        }

        return AccountService::registerCustomer($data);
    }

    public static function updateProfile($userId, $input)
    {
        $v = new Validator($input);
        $data = [
            'full_name' => $v->text('full_name', 'Full name', 2, 100),
            'email'     => $v->email('email'),
            'phone'     => $v->phone('phone'),
            'address'   => $v->text('address', 'Address', 0, 255, false)
        ];

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError()];
        }

        return AccountService::updateProfile($userId, $data);
    }

    public static function changePassword($userId, $input)
    {
        $v = new Validator($input);
        $newPassword = $v->password('new_password', 'confirm_password');

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError()];
        }

        return AccountService::changePassword($userId, (string) ($input['current_password'] ?? ''), $newPassword);
    }

    /**
     * Admin creates a dispatcher (drivers go through FleetController).
     */
    public static function createStaff($input, $role)
    {
        $v = new Validator($input);
        $data = [
            'full_name' => $v->text('full_name', 'Full name', 2, 100),
            'email'     => $v->email('email'),
            'phone'     => $v->phone('phone'),
            'password'  => $v->password('password')
        ];

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError()];
        }

        return AccountService::createUser($data, $role);
    }

    public static function resetPassword($input)
    {
        $v = new Validator($input);
        $password = $v->password('password');
        $userId = (int) ($input['user_id'] ?? 0);

        if ($v->fails() || $userId <= 0) {
            return ['success' => false, 'message' => $v->firstError() ?: 'User not found.'];
        }

        return AccountService::resetPassword($userId, $password);
    }
}
