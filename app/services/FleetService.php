<?php

/*
|--------------------------------------------------------------------------
| FLEET SERVICE - drivers and vehicles
|--------------------------------------------------------------------------
*/

class FleetService
{
    public static function getDrivers($search = '')
    {
        return DaoFactory::getDriverDao()->findAll($search);
    }

    public static function getAvailableDrivers()
    {
        return DaoFactory::getDriverDao()->findAvailable();
    }

    public static function getVehicles()
    {
        return DaoFactory::getVehicleDao()->findAll();
    }

    public static function getAvailableVehicles()
    {
        return DaoFactory::getVehicleDao()->findAvailable();
    }

    /**
     * Driver = users row (role driver) + drivers row, created together.
     */
    public static function createDriver($data)
    {
        if (DaoFactory::getUserDao()->findByEmail($data['email'])) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        if (DaoFactory::getDriverDao()->licenseTaken($data['license_number'])) {
            return ['success' => false, 'message' => 'That license number is already registered.'];
        }

        AppDB::getInstance()->transaction(function () use ($data) {
            $userId = DaoFactory::getUserDao()->insert([
                'full_name'     => $data['full_name'],
                'email'         => $data['email'],
                'phone'         => $data['phone'],
                'address'       => null,
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role'          => 'driver'
            ]);
            DaoFactory::getDriverDao()->insert($userId, $data['license_number'], $data['capacity']);
        });

        return ['success' => true, 'message' => 'Driver ' . $data['full_name'] . ' added.'];
    }

    public static function updateDriver($driverId, $data)
    {
        $driver = DaoFactory::getDriverDao()->findById($driverId);

        if (!$driver) {
            return ['success' => false, 'message' => 'Driver not found.'];
        }

        if (DaoFactory::getUserDao()->emailTakenByOther($data['email'], $driver['user_id'])) {
            return ['success' => false, 'message' => 'That email is used by another account.'];
        }

        if (DaoFactory::getDriverDao()->licenseTaken($data['license_number'], $driverId)) {
            return ['success' => false, 'message' => 'That license number is already registered.'];
        }

        // "busy" belongs to dispatch; admins may only toggle available/unavailable.
        $availability = $driver['availability'] === 'busy' ? 'busy' : $data['availability'];

        AppDB::getInstance()->transaction(function () use ($driver, $driverId, $data, $availability) {
            DaoFactory::getUserDao()->updateProfile((int) $driver['user_id'], [
                'full_name' => $data['full_name'],
                'email'     => $data['email'],
                'phone'     => $data['phone'],
                'address'   => null
            ]);
            DaoFactory::getDriverDao()->update($driverId, $data['license_number'], $data['capacity'], $availability);
        });

        return ['success' => true, 'message' => 'Driver updated.'];
    }

    public static function saveVehicle($vehicleId, $data)
    {
        $vehicleDao = DaoFactory::getVehicleDao();

        if ($vehicleDao->numberTaken($data['vehicle_number'], $vehicleId)) {
            return ['success' => false, 'message' => 'That vehicle number already exists.'];
        }

        if ($vehicleId > 0) {
            $vehicle = $vehicleDao->findById($vehicleId);

            if (!$vehicle) {
                return ['success' => false, 'message' => 'Vehicle not found.'];
            }

            if ($vehicle['status'] === 'in_use') {
                $data['status'] = 'in_use';     // dispatch controls in_use
            }

            $vehicleDao->update($vehicleId, $data);

            return ['success' => true, 'message' => 'Vehicle updated.'];
        }

        if ($data['status'] === 'in_use') {
            $data['status'] = 'available';
        }

        $vehicleDao->insert($data);

        return ['success' => true, 'message' => 'Vehicle ' . $data['vehicle_number'] . ' added.'];
    }
}
