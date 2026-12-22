<?php

/*
|--------------------------------------------------------------------------
| DRIVER SERVICE - everything the driver app does on the road
|--------------------------------------------------------------------------
*/

class DriverService
{
    const ARRIVAL_RADIUS_KM = 0.15;

    public static function getDriverForUser($userId)
    {
        return DaoFactory::getDriverDao()->findByUserId($userId);
    }

    public static function getCurrentRoute($driverId)
    {
        $route = DaoFactory::getRouteDao()->findCurrentForDriver($driverId);

        if (!$route) {
            return null;
        }

        return TrackingService::buildLiveRoute($route, DaoFactory::getRouteStopDao()->findByRoute((int) $route['id']));
    }

    public static function getHistory($driverId)
    {
        return DaoFactory::getRouteDao()->findHistoryForDriver($driverId);
    }

    /**
     * Driver presses "Start route": parcels go in transit, customers can watch live.
     */
    public static function startRoute($driverId, $routeId)
    {
        $route = DaoFactory::getRouteDao()->findById($routeId);

        if (!$route || (int) $route['driver_id'] !== (int) $driverId) {
            return ['success' => false, 'message' => 'Route not found.'];
        }

        if ($route['route_status'] === 'in_progress') {
            return ['success' => true, 'message' => 'Route already in progress.'];
        }

        if ($route['route_status'] !== 'dispatched') {
            return ['success' => false, 'message' => 'This route has not been dispatched yet.'];
        }

        $stops = DaoFactory::getRouteStopDao()->findByRoute($routeId);
        $depot = DaoFactory::getHubDao()->findById((int) $route['depot_hub_id']);

        AppDB::getInstance()->transaction(function () use ($routeId, $stops, $driverId, $depot) {
            DaoFactory::getRouteDao()->setStatus($routeId, 'in_progress');
            DaoFactory::getDeliveryDao()->setStatusForRoute($routeId, ['assigned', 'dispatched'], 'in_transit');

            if ($depot) {
                DaoFactory::getDriverDao()->updateLocation($driverId, $depot['latitude'], $depot['longitude']);
                DaoFactory::getDriverLocationDao()->insert($driverId, $routeId, $depot['latitude'], $depot['longitude'], 0, 'gps');
            }

            foreach ($stops as $stop) {
                DaoFactory::getParcelDao()->setStatus($stop['parcel_id'], 'in_transit');
                DaoFactory::getParcelEventDao()->insert($stop['parcel_id'], 'in_transit', 'Out for delivery. You are stop ' . $stop['stop_order'] . ' of ' . count($stops) . '. Live tracking is on.', 'On the road');
            }
        });

        foreach ($stops as $stop) {
            NotificationService::notify($stop['customer_id'], 'Out for delivery', $stop['tracking_number'] . ' is on the way. Watch the van live on the map.', 'track.php?tracking_number=' . $stop['tracking_number']);
        }

        return ['success' => true, 'message' => 'Route started. Live tracking is now on.'];
    }

    /**
     * A GPS or simulated position ping from the driver app.
     */
    public static function recordLocation($driverId, $latitude, $longitude, $speed, $source)
    {
        $route = DaoFactory::getRouteDao()->findCurrentForDriver($driverId);
        $routeId = $route ? (int) $route['id'] : null;

        DaoFactory::getDriverDao()->updateLocation($driverId, $latitude, $longitude);
        DaoFactory::getDriverLocationDao()->insert($driverId, $routeId, $latitude, $longitude, $speed, $source);

        $arrivedStop = null;

        if ($route && $route['route_status'] === 'in_progress') {
            foreach (DaoFactory::getRouteStopDao()->findByRoute($routeId) as $stop) {
                if ($stop['stop_status'] !== 'pending') {
                    continue;
                }

                $distance = Graph::haversineKm($latitude, $longitude, (float) $stop['latitude'], (float) $stop['longitude']);

                if ($distance <= self::ARRIVAL_RADIUS_KM) {
                    DaoFactory::getRouteStopDao()->setStatus((int) $stop['id'], 'arrived');
                    DaoFactory::getParcelEventDao()->insert($stop['parcel_id'], 'in_transit', 'Driver has arrived near ' . $stop['hub_name'] . '.', $stop['hub_name']);
                    NotificationService::notify($stop['customer_id'], 'Driver nearby', 'The Navix van has arrived at ' . $stop['hub_name'] . ' with ' . $stop['tracking_number'] . '.', 'track.php?tracking_number=' . $stop['tracking_number']);
                    $arrivedStop = (int) $stop['id'];
                }

                break;     // only the next pending stop can be reached
            }
        }

        return ['success' => true, 'route_id' => $routeId, 'arrived_stop_id' => $arrivedStop];
    }

    public static function completeStop($driverId, $stopId, $recipientName, $otp = '', $codCollected = false)
    {
        return self::closeStop($driverId, $stopId, 'completed', $recipientName, null, $otp, $codCollected);
    }

    public static function failStop($driverId, $stopId, $reason)
    {
        return self::closeStop($driverId, $stopId, 'failed', null, $reason, '', false);
    }

    private static function closeStop($driverId, $stopId, $result, $recipientName, $reason, $otp = '', $codCollected = false)
    {
        $stop = DaoFactory::getRouteStopDao()->findById($stopId);

        if (!$stop || (int) $stop['driver_id'] !== (int) $driverId) {
            return ['success' => false, 'message' => 'Stop not found.'];
        }

        if ($stop['route_status'] !== 'in_progress') {
            return ['success' => false, 'message' => 'Start the route first.'];
        }

        if (in_array($stop['stop_status'], ['completed', 'failed'], true)) {
            return ['success' => false, 'message' => 'This stop is already closed.'];
        }

        $codDue = (float) $stop['cod_amount'] > 0;

        // On delivery: verify the customer's OTP and require COD to be collected.
        if ($result === 'completed') {
            if (!empty($stop['delivery_otp']) && trim((string) $otp) !== (string) $stop['delivery_otp']) {
                return ['success' => false, 'message' => 'Incorrect delivery code. Ask the customer for the 6-digit code shown in their tracking page.'];
            }
            if ($codDue && !$codCollected) {
                return ['success' => false, 'message' => 'Confirm you collected the COD of ' . money($stop['cod_amount']) . ' before completing.'];
            }
        }

        $routeId = (int) $stop['route_id'];
        $routeFinished = false;
        $returned = false;
        $requeued = false;

        AppDB::getInstance()->transaction(function () use ($stop, $stopId, $result, $recipientName, $reason, $routeId, $codDue, $codCollected, &$routeFinished, &$returned, &$requeued) {
            DaoFactory::getRouteStopDao()->setStatus($stopId, $result);

            if ($result === 'completed') {
                DaoFactory::getDeliveryDao()->setStatus((int) $stop['delivery_id'], 'delivered', null, $recipientName);
                if ($codDue) {
                    DaoFactory::getDeliveryDao()->markCodCollected((int) $stop['delivery_id'], true);
                    DaoFactory::getParcelDao()->setCodCollected((int) $stop['parcel_id'], true);
                }
                DaoFactory::getParcelDao()->setStatus((int) $stop['parcel_id'], 'delivered');
                $codNote = $codDue ? ' COD of ' . money($stop['cod_amount']) . ' collected.' : '';
                DaoFactory::getParcelEventDao()->insert((int) $stop['parcel_id'], 'delivered', 'Delivered and received by ' . ($recipientName ?: $stop['receiver_name']) . '.' . $codNote, $stop['address']);
            } else {
                DaoFactory::getDeliveryDao()->setStatus((int) $stop['delivery_id'], 'failed', $reason, null);
                DaoFactory::getParcelDao()->incrementAttempt((int) $stop['parcel_id']);
                $attempts = (int) $stop['attempt_count'] + 1;

                if ($attempts >= (int) $stop['max_attempts']) {
                    // Out of attempts -> return to origin.
                    DaoFactory::getParcelDao()->markReturned((int) $stop['parcel_id']);
                    DaoFactory::getParcelEventDao()->insert((int) $stop['parcel_id'], 'returned', 'Attempt ' . $attempts . ' failed (' . $reason . '). Max attempts reached - returning to origin.', $stop['address']);
                    $returned = true;
                } else {
                    // Attempts remain -> back to the planning queue for re-attempt.
                    DaoFactory::getParcelDao()->setStatus((int) $stop['parcel_id'], 'pending');
                    DaoFactory::getParcelEventDao()->insert((int) $stop['parcel_id'], 'pending', 'Attempt ' . $attempts . ' of ' . (int) $stop['max_attempts'] . ' failed (' . $reason . '). Re-queued for another attempt.', $stop['address']);
                    $requeued = true;
                }
            }

            if (DaoFactory::getRouteStopDao()->countOpen($routeId) === 0) {
                self::finishRoute($routeId);
                $routeFinished = true;
            }
        });

        if ($result === 'completed') {
            NotificationService::notify($stop['customer_id'], 'Parcel delivered', $stop['tracking_number'] . ' was delivered. Thank you for shipping with Navix!', 'track.php?tracking_number=' . $stop['tracking_number']);
        } elseif ($returned) {
            NotificationService::notify($stop['customer_id'], 'Parcel returned', $stop['tracking_number'] . ' could not be delivered after ' . (int) $stop['max_attempts'] . ' attempts and is being returned.', 'track.php?tracking_number=' . $stop['tracking_number']);
        } else {
            NotificationService::notify($stop['customer_id'], 'Delivery attempt failed', $stop['tracking_number'] . ': ' . $reason . '. We will try again.', 'track.php?tracking_number=' . $stop['tracking_number']);
        }

        $message = $result === 'completed'
            ? 'Delivered' . ($codDue ? ' + COD collected.' : '.')
            : ($returned ? 'Marked failed - parcel will be returned (max attempts reached).' : 'Marked failed - parcel re-queued for another attempt.');

        if ($routeFinished) {
            $message .= ' All stops done - route completed!';
        }

        return ['success' => true, 'message' => $message, 'route_finished' => $routeFinished];
    }

    /**
     * Called inside the closing transaction when no open stops remain.
     */
    private static function finishRoute($routeId)
    {
        $route = DaoFactory::getRouteDao()->findById($routeId);
        DaoFactory::getRouteDao()->setStatus($routeId, 'completed');
        DaoFactory::getDriverDao()->setAvailability((int) $route['driver_id'], 'available');
        DaoFactory::getVehicleDao()->setStatus((int) $route['vehicle_id'], 'available');
        NotificationService::notify($route['dispatcher_id'], 'Route completed', $route['route_name'] . ' finished by ' . $route['driver_name'] . '.', 'routes.php?id=' . $routeId);
    }

    public static function setAvailability($driverId, $availability)
    {
        $driver = DaoFactory::getDriverDao()->findById($driverId);

        if (!$driver) {
            return ['success' => false, 'message' => 'Driver not found.'];
        }

        if ($driver['availability'] === 'busy' || !in_array($availability, ['available', 'unavailable'], true)) {
            return ['success' => false, 'message' => 'You cannot change availability while a route is assigned.'];
        }

        DaoFactory::getDriverDao()->setAvailability($driverId, $availability);

        return ['success' => true, 'message' => 'You are now ' . $availability . '.'];
    }
}
