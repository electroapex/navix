<?php

/*
|--------------------------------------------------------------------------
| DISPATCH SERVICE - plan, dispatch and cancel optimised routes
|--------------------------------------------------------------------------
| Lifecycle:  planned -> dispatched -> in_progress -> completed
|                   \-> cancelled (parcels go back to pending)
*/

class DispatchService
{
    /**
     * Run the optimizer for a set of pending parcels without saving anything.
     */
    public static function previewRoute($parcelIds, $algorithm, $optimizeBy)
    {
        $parcels = DaoFactory::getParcelDao()->findPendingByIds($parcelIds);

        if (count($parcels) === 0) {
            return ['success' => false, 'message' => 'Select at least one pending parcel.'];
        }

        $depot = NetworkService::getDepot();

        if (!$depot) {
            return ['success' => false, 'message' => 'No depot hub is configured.'];
        }

        $stops = [];

        foreach ($parcels as $parcel) {
            if (empty($parcel['delivery_hub_id'])) {
                return ['success' => false, 'message' => $parcel['tracking_number'] . ' has no delivery hub.'];
            }

            $stops[] = ['key' => (int) $parcel['id'], 'hub_id' => (int) $parcel['delivery_hub_id'], 'parcel' => $parcel];
        }

        $optimizer = NetworkService::buildOptimizer($algorithm, $optimizeBy);
        $plan = $optimizer->optimize((int) $depot['id'], $stops);
        $plan['depot'] = $depot;

        $stopList = [];

        foreach ($plan['stops'] as $index => $stop) {
            $hub = $optimizer->getGraph()->getVertex((int) $stop['hub_id']);
            $stopList[] = [
                'order'           => $index + 1,
                'parcel_id'       => (int) $stop['parcel']['id'],
                'tracking_number' => $stop['parcel']['tracking_number'],
                'receiver_name'   => $stop['parcel']['receiver_name'],
                'address'         => $stop['parcel']['receiver_address'],
                'priority'        => $stop['parcel']['priority'],
                'cod_amount'      => (float) ($stop['parcel']['cod_amount'] ?? 0),
                'weight'          => (float) ($stop['parcel']['weight'] ?? 0),
                'hub_id'          => (int) $stop['hub_id'],
                'hub_name'        => $hub['name'],
                'lat'             => $hub['latitude'],
                'lng'             => $hub['longitude'],
                'path_index'      => $stop['path_index'],
                'leg_distance_km' => $stop['leg_distance_km']
            ];
        }

        $plan['stop_list'] = $stopList;
        $plan['parcel_count'] = count($stopList);
        $plan['total_weight'] = round(array_sum(array_column($stopList, 'weight')), 2);
        $plan['total_cod'] = round(array_sum(array_column($stopList, 'cod_amount')), 2);
        $plan['success'] = true;

        return $plan;
    }

    /**
     * Save a planned route: deliveries + stops + parcel events, reserve resources.
     */
    public static function createRoute($dispatcherId, $parcelIds, $driverId, $vehicleId, $algorithm, $optimizeBy, $dispatchNow)
    {
        $driver = DaoFactory::getDriverDao()->findById($driverId);
        $vehicle = DaoFactory::getVehicleDao()->findById($vehicleId);

        if (!$driver) {
            return ['success' => false, 'message' => 'Choose a valid driver.'];
        }

        if ($driver['account_status'] !== 'active') {
            return ['success' => false, 'message' => 'The selected driver account is not active.'];
        }

        if ($driver['availability'] !== 'available' || !empty($driver['active_route_id'])) {
            return ['success' => false, 'message' => 'The selected driver is already on a route.'];
        }

        if (!$vehicle) {
            return ['success' => false, 'message' => 'Choose a valid vehicle.'];
        }

        if ($vehicle['status'] !== 'available') {
            return ['success' => false, 'message' => 'The selected vehicle is not available (' . formatStatus($vehicle['status']) . ').'];
        }

        $vehicleRoute = DaoFactory::getRouteDao()->findActiveForVehicle($vehicleId);

        if ($vehicleRoute) {
            return ['success' => false, 'message' => 'The selected vehicle is already assigned to route ' . $vehicleRoute['route_name'] . '.'];
        }

        $plan = self::previewRoute($parcelIds, $algorithm, $optimizeBy);

        if (!$plan['success']) {
            return $plan;
        }

        $stopCount = count($plan['stop_list']);

        if ($stopCount > (int) $vehicle['capacity'] || $stopCount > (int) $driver['capacity']) {
            return ['success' => false, 'message' => 'Too many parcels: vehicle capacity ' . $vehicle['capacity'] . ', driver capacity ' . $driver['capacity'] . '.'];
        }

        $routeName = 'RT-' . date('ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $routeId = AppDB::getInstance()->transaction(function () use ($plan, $dispatcherId, $driverId, $vehicleId, $routeName, $driver) {
            $routeId = DaoFactory::getRouteDao()->insert([
                'route_name'        => $routeName,
                'dispatcher_id'     => $dispatcherId,
                'driver_id'         => $driverId,
                'vehicle_id'        => $vehicleId,
                'depot_hub_id'      => (int) $plan['depot']['id'],
                'algorithm'         => $plan['algorithm'],
                'optimize_by'       => $plan['optimize_by'],
                'total_distance'    => $plan['total_km'],
                'estimated_minutes' => $plan['estimated_minutes'],
                'nodes_explored'    => $plan['nodes_explored'],
                'compute_ms'        => $plan['compute_ms'],
                'path_json'         => json_encode($plan['path']),
                'hub_path_json'     => json_encode($plan['hub_path'])
            ]);

            foreach ($plan['stop_list'] as $stop) {
                $deliveryId = DaoFactory::getDeliveryDao()->insert($stop['parcel_id'], $driverId, $vehicleId, $stop['cod_amount'] ?? 0);

                DaoFactory::getRouteStopDao()->insert([
                    'route_id'        => $routeId,
                    'delivery_id'     => $deliveryId,
                    'hub_id'          => $stop['hub_id'],
                    'stop_order'      => $stop['order'],
                    'address'         => $stop['address'],
                    'latitude'        => $stop['lat'],
                    'longitude'       => $stop['lng'],
                    'path_index'      => $stop['path_index'],
                    'leg_distance_km' => $stop['leg_distance_km']
                ]);

                DaoFactory::getParcelDao()->setStatus($stop['parcel_id'], 'assigned');
                DaoFactory::getParcelEventDao()->insert(
                    $stop['parcel_id'],
                    'assigned',
                    'Assigned to route ' . $routeName . ' (stop ' . $stop['order'] . ') with driver ' . $driver['full_name'] . '.',
                    'Navix Central Depot'
                );
            }

            DaoFactory::getDriverDao()->setAvailability($driverId, 'busy');
            DaoFactory::getVehicleDao()->setStatus($vehicleId, 'in_use');

            return $routeId;
        });

        NotificationService::notify($driver['user_id'], 'New route assigned', $routeName . ' with ' . $stopCount . ' stops (' . $plan['total_km'] . ' km).', 'dashboard.php');

        if ($dispatchNow) {
            self::dispatchRoute($routeId);
        }

        return ['success' => true, 'message' => 'Route ' . $routeName . ' created with ' . $stopCount . ' stops.', 'route_id' => $routeId];
    }

    /**
     * Hand the route to the driver: parcels become "out for delivery".
     */
    public static function dispatchRoute($routeId)
    {
        $route = DaoFactory::getRouteDao()->findById($routeId);

        if (!$route || $route['route_status'] !== 'planned') {
            return ['success' => false, 'message' => 'Only planned routes can be dispatched.'];
        }

        $stops = DaoFactory::getRouteStopDao()->findByRoute($routeId);

        AppDB::getInstance()->transaction(function () use ($routeId, $stops, $route) {
            DaoFactory::getRouteDao()->setStatus($routeId, 'dispatched');
            DaoFactory::getDeliveryDao()->setStatusForRoute($routeId, ['assigned'], 'dispatched');

            foreach ($stops as $stop) {
                DaoFactory::getParcelDao()->setStatus($stop['parcel_id'], 'dispatched');
                DaoFactory::getParcelEventDao()->insert(
                    $stop['parcel_id'],
                    'dispatched',
                    'Loaded on vehicle ' . $route['vehicle_number'] . '. Driver ' . $route['driver_name'] . ' will start the run shortly.',
                    'Navix Central Depot'
                );
            }
        });

        foreach ($stops as $stop) {
            NotificationService::notify($stop['customer_id'], 'Parcel dispatched', $stop['tracking_number'] . ' has left the depot.', 'track.php?tracking_number=' . $stop['tracking_number']);
        }

        return ['success' => true, 'message' => 'Route dispatched to ' . $route['driver_name'] . '.'];
    }

    /**
     * Cancel a route that has not started yet; its parcels return to the queue.
     */
    public static function cancelRoute($routeId)
    {
        $route = DaoFactory::getRouteDao()->findById($routeId);

        if (!$route || !in_array($route['route_status'], ['planned', 'dispatched'], true)) {
            return ['success' => false, 'message' => 'Only routes that have not started can be cancelled.'];
        }

        $stops = DaoFactory::getRouteStopDao()->findByRoute($routeId);

        AppDB::getInstance()->transaction(function () use ($routeId, $stops, $route) {
            DaoFactory::getRouteDao()->setStatus($routeId, 'cancelled');
            DaoFactory::getDeliveryDao()->failOpenForRoute($routeId, 'Route cancelled by dispatcher.');

            foreach ($stops as $stop) {
                DaoFactory::getRouteStopDao()->setStatus($stop['id'], 'failed');
                DaoFactory::getParcelDao()->setStatus($stop['parcel_id'], 'pending');
                DaoFactory::getParcelEventDao()->insert($stop['parcel_id'], 'pending', 'Route cancelled. Parcel returned to the planning queue.', 'Navix Central Depot');
            }

            if (!empty($route['driver_id'])) {
                DaoFactory::getDriverDao()->setAvailability((int) $route['driver_id'], 'available');
            }

            if (!empty($route['vehicle_id'])) {
                DaoFactory::getVehicleDao()->setStatus((int) $route['vehicle_id'], 'available');
            }
        });

        return ['success' => true, 'message' => 'Route cancelled and parcels returned to the queue.'];
    }

    public static function getRoutes($status = '')
    {
        return DaoFactory::getRouteDao()->findFiltered($status);
    }

    public static function getRouteDetail($routeId)
    {
        $route = DaoFactory::getRouteDao()->findById($routeId);

        if (!$route) {
            return null;
        }

        return ['route' => $route, 'stops' => DaoFactory::getRouteStopDao()->findByRoute($routeId)];
    }
}
