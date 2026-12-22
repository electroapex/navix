<?php

class DriverController
{
    public static function ping($driverId, $input)
    {
        $latitude = filter_var($input['lat'] ?? null, FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($input['lng'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($latitude === false || $longitude === false || abs($latitude) > 90 || abs($longitude) > 180) {
            return ['success' => false, 'message' => 'Invalid coordinates.'];
        }

        $speed = filter_var($input['speed'] ?? 0, FILTER_VALIDATE_FLOAT);
        $source = ($input['source'] ?? '') === 'simulation' ? 'simulation' : 'gps';

        return DriverService::recordLocation($driverId, $latitude, $longitude, $speed === false ? 0 : $speed, $source);
    }

    public static function completeStop($driverId, $input)
    {
        $recipient = trim((string) ($input['recipient_name'] ?? ''));

        if ($recipient === '' || mb_strlen($recipient) > 100) {
            return ['success' => false, 'message' => 'Enter the name of the person who received the parcel.'];
        }

        $otp = trim((string) ($input['otp'] ?? ''));
        $codCollected = !empty($input['cod_collected']);

        return DriverService::completeStop($driverId, (int) ($input['stop_id'] ?? 0), $recipient, $otp, $codCollected);
    }

    public static function failStop($driverId, $input)
    {
        $reason = trim((string) ($input['reason'] ?? ''));

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            return ['success' => false, 'message' => 'Please give a short reason (3–255 characters).'];
        }

        return DriverService::failStop($driverId, (int) ($input['stop_id'] ?? 0), $reason);
    }

    /*
    |----------------------------------------------------------------------
    | API ACTIONS  (driver role, always scoped to the logged-in driver)
    |----------------------------------------------------------------------
    */

    /**
     * Driver id linked to the signed-in user, or null.
     */
    private static function driverIdFor($user)
    {
        $driver = DriverService::getDriverForUser((int) $user['id']);

        return $driver ? (int) $driver['id'] : null;
    }

    private static function noProfile()
    {
        return ['success' => false, 'message' => 'No driver profile is linked to this account.', '_status' => 404];
    }

    /** GET driver/current - current route with live progress. */
    public static function apiCurrent($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? ['success' => true, 'data' => DriverService::getCurrentRoute($id)] : self::noProfile();
    }

    /** POST driver/start - start the dispatched route. */
    public static function apiStart($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? DriverService::startRoute($id, (int) ($input['route_id'] ?? 0)) : self::noProfile();
    }

    /** POST driver/ping - GPS / simulated location ping. */
    public static function apiPing($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? self::ping($id, $input) : self::noProfile();
    }

    /** POST driver/complete - close a stop as delivered. */
    public static function apiComplete($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? self::completeStop($id, $input) : self::noProfile();
    }

    /** POST driver/fail - close a stop as failed. */
    public static function apiFail($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? self::failStop($id, $input) : self::noProfile();
    }

    /** POST driver/availability - available / unavailable. */
    public static function apiAvailability($user, $input)
    {
        $id = self::driverIdFor($user);

        return $id ? DriverService::setAvailability($id, (string) ($input['availability'] ?? '')) : self::noProfile();
    }
}
