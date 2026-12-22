<?php

class DispatchController
{
    private static function readParcelIds($input)
    {
        $ids = [];
        $raw = $input['parcel_ids'] ?? [];

        if (!is_array($raw)) {
            return $ids;
        }

        foreach ($raw as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);

            if ($id && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private static function readAlgorithm($input)
    {
        $algorithm = (string) ($input['algorithm'] ?? 'dijkstra');

        return isset(Route::ALGORITHMS[$algorithm]) ? $algorithm : 'dijkstra';
    }

    private static function readOptimizeBy($input)
    {
        $mode = (string) ($input['optimize_by'] ?? 'distance');

        return isset(Route::OPTIMIZE_BY[$mode]) ? $mode : 'distance';
    }

    public static function preview($input)
    {
        return DispatchService::previewRoute(self::readParcelIds($input), self::readAlgorithm($input), self::readOptimizeBy($input));
    }

    public static function create($dispatcherId, $input)
    {
        $parcelIds = self::readParcelIds($input);
        $driverId = (int) filter_var($input['driver_id'] ?? 0, FILTER_VALIDATE_INT);
        $vehicleId = (int) filter_var($input['vehicle_id'] ?? 0, FILTER_VALIDATE_INT);

        if (count($parcelIds) === 0) {
            return ['success' => false, 'message' => 'Select at least one parcel.'];
        }

        if ($driverId <= 0 || $vehicleId <= 0) {
            return ['success' => false, 'message' => 'Choose a driver and a vehicle.'];
        }

        $dispatchNow = !empty($input['dispatch_now']);

        return DispatchService::createRoute($dispatcherId, $parcelIds, $driverId, $vehicleId, self::readAlgorithm($input), self::readOptimizeBy($input), $dispatchNow);
    }

    /*
    |----------------------------------------------------------------------
    | API ACTIONS  (dispatcher + admin)
    |----------------------------------------------------------------------
    */

    /** POST dispatch/preview - run Dijkstra/A* + optimizer, nothing saved. */
    public static function apiPreview($user, $input)
    {
        return self::preview($input);
    }

    /** POST dispatch/create - save the optimised route (optionally dispatch now). */
    public static function apiCreate($user, $input)
    {
        return self::create((int) $user['id'], $input);
    }

    /** POST dispatch/dispatch - planned -> dispatched. */
    public static function apiDispatch($user, $input)
    {
        return DispatchService::dispatchRoute((int) ($input['route_id'] ?? 0));
    }

    /** POST dispatch/cancel - planned/dispatched -> cancelled. */
    public static function apiCancel($user, $input)
    {
        return DispatchService::cancelRoute((int) ($input['route_id'] ?? 0));
    }
}
