<?php

class FleetController
{
    public static function saveDriver($input)
    {
        $driverId = (int) ($input['driver_id'] ?? 0);
        $v = new Validator($input);
        $data = [
            'full_name'      => $v->text('full_name', 'Full name', 2, 100),
            'email'          => $v->email('email'),
            'phone'          => $v->phone('phone', 'Phone', true),
            'license_number' => $v->text('license_number', 'License number', 4, 100),
            'capacity'       => (int) $v->integer('capacity', 'Capacity', 1, 100),
            'availability'   => $driverId > 0 ? $v->choice('availability', 'Availability', ['available', 'unavailable', 'busy']) : 'available'
        ];

        if ($driverId === 0) {
            $data['password'] = $v->password('password');
        }

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError()];
        }

        if ($driverId > 0) {
            return FleetService::updateDriver($driverId, $data);
        }

        return FleetService::createDriver($data);
    }

    public static function saveVehicle($input)
    {
        $v = new Validator($input);
        $data = [
            'vehicle_number' => strtoupper($v->text('vehicle_number', 'Vehicle number', 3, 50)),
            'vehicle_type'   => $v->choice('vehicle_type', 'Vehicle type', Vehicle::TYPES),
            'capacity'       => (int) $v->integer('capacity', 'Capacity', 1, 500),
            'status'         => $v->choice('status', 'Status', Vehicle::STATUSES)
        ];

        if ($v->fails()) {
            return ['success' => false, 'message' => $v->firstError()];
        }

        return FleetService::saveVehicle((int) ($input['vehicle_id'] ?? 0), $data);
    }
}
