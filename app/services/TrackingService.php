<?php

/*
|--------------------------------------------------------------------------
| TRACKING SERVICE - live position, progress and ETA
|--------------------------------------------------------------------------
| The optimised route is a polyline (routes.path_json). Each GPS / simulated
| ping is projected onto that polyline to know how far the van has come,
| then remaining road km to every stop is turned into an ETA.
*/

class TrackingService
{
    const LIVE_TIMEOUT_SECONDS = 60;

    /**
     * Full live picture of one route (used by driver, dispatcher, admin, customer).
     */
    public static function buildLiveRoute($route, $stops, $onlyParcelId = null)
    {
        $path = json_decode((string) ($route['path_json'] ?? '[]'), true);

        if (!is_array($path)) {
            $path = [];
        }

        $hasPosition = $route['last_latitude'] !== null && $route['last_longitude'] !== null;
        $isLive = $hasPosition
            && in_array($route['route_status'], ['in_progress'], true)
            && !empty($route['last_seen_at'])
            && (time() - strtotime($route['last_seen_at'])) <= self::LIVE_TIMEOUT_SECONDS;

        $position = null;
        $progress = ['segment' => 0, 'fraction' => 0.0];

        if ($hasPosition && in_array($route['route_status'], ['in_progress', 'completed'], true)) {
            $position = ['lat' => (float) $route['last_latitude'], 'lng' => (float) $route['last_longitude']];
            $progress = self::projectOnPath($path, $position['lat'], $position['lng']);
        }

        $speed = Route::AVERAGE_SPEED_KMH;
        $stopData = [];
        $doneCount = 0;

        foreach ($stops as $stop) {
            $isDone = in_array($stop['stop_status'], ['completed', 'failed'], true);

            if ($isDone) {
                $doneCount++;
            }

            $remainingKm = null;
            $etaMinutes = null;

            if (!$isDone) {
                if ($position !== null) {
                    $remainingKm = self::remainingKm($path, $progress, $position, (int) $stop['path_index']);
                } else {
                    $remainingKm = self::pathLengthKm($path, 0, (int) $stop['path_index']);
                }

                $etaMinutes = (int) ceil(($remainingKm / $speed) * 60);
            }

            $item = [
                'id'              => (int) $stop['id'],
                'order'           => (int) $stop['stop_order'],
                'lat'             => (float) $stop['latitude'],
                'lng'             => (float) $stop['longitude'],
                'hub_name'        => $stop['hub_name'] ?? '',
                'status'          => $stop['stop_status'],
                'path_index'      => (int) $stop['path_index'],
                'remaining_km'    => $remainingKm === null ? null : round($remainingKm, 2),
                'eta_minutes'     => $etaMinutes,
                'parcel_id'       => (int) $stop['parcel_id'],
                'is_mine'         => $onlyParcelId !== null && (int) $stop['parcel_id'] === (int) $onlyParcelId
            ];

            // Customers only see the details of their own stop.
            if ($onlyParcelId === null) {
                $item['tracking_number'] = $stop['tracking_number'];
                $item['receiver_name'] = $stop['receiver_name'];
                $item['receiver_phone'] = $stop['receiver_phone'];
                $item['address'] = $stop['address'];
                $item['priority'] = $stop['priority'];
                $item['cod_amount'] = (float) $stop['cod_amount'];
                $item['otp_required'] = !empty($stop['delivery_otp']);
            }

            $stopData[] = $item;
        }

        return [
            'route' => [
                'id'                => (int) $route['id'],
                'name'              => $route['route_name'],
                'status'            => $route['route_status'],
                'algorithm'         => $route['algorithm'],
                'optimize_by'       => $route['optimize_by'],
                'total_km'          => (float) $route['total_distance'],
                'estimated_minutes' => (int) $route['estimated_minutes'],
                'driver_name'       => $route['driver_name'],
                'vehicle'           => trim(($route['vehicle_type'] ?? '') . ' ' . ($route['vehicle_number'] ?? '')),
                'started_at'        => $route['started_at']
            ],
            'path'       => $path,
            'trail'      => self::formatTrail(DaoFactory::getDriverLocationDao()->findTrailForRoute((int) $route['id'])),
            'position'   => $position,
            'is_live'    => $isLive,
            'last_seen'  => $route['last_seen_at'],
            'progress'   => $progress,
            'stops'      => $stopData,
            'done_count' => $doneCount,
            'server_time'=> date('c')
        ];
    }

    /**
     * Customer view of one of their own parcels (with live data when on a route).
     */
    public static function getCustomerTracking($trackingNumber, $customerId)
    {
        $parcel = DaoFactory::getParcelDao()->findByTrackingNumber($trackingNumber, $customerId);

        if (!$parcel) {
            return null;
        }

        $delivery = DaoFactory::getDeliveryDao()->findLatestByParcel((int) $parcel['id']);
        $live = null;

        if ($delivery && !empty($delivery['route_id'])) {
            $route = DaoFactory::getRouteDao()->findById((int) $delivery['route_id']);

            if ($route && $route['route_status'] !== 'cancelled') {
                $stops = DaoFactory::getRouteStopDao()->findByRoute((int) $route['id']);
                $live = self::buildLiveRoute($route, $stops, (int) $parcel['id']);
            }
        }

        return [
            'parcel'   => $parcel,
            'events'   => DaoFactory::getParcelEventDao()->findByParcel((int) $parcel['id']),
            'delivery' => $delivery,
            'live'     => $live
        ];
    }

    /**
     * Every van currently on the road (admin + dispatcher live map).
     */
    public static function getFleet()
    {
        $fleet = [];

        foreach (DaoFactory::getRouteDao()->findActive() as $route) {
            $stops = DaoFactory::getRouteStopDao()->findByRoute((int) $route['id']);
            $fleet[] = self::buildLiveRoute($route, $stops);
        }

        return $fleet;
    }

    /* |---- GEOMETRY ----| */

    /**
     * Find the path segment closest to a point. Returns segment index + fraction.
     */
    public static function projectOnPath($path, $lat, $lng)
    {
        $best = ['segment' => 0, 'fraction' => 0.0, 'distance' => INF];
        $count = count($path);

        if ($count < 2) {
            return ['segment' => 0, 'fraction' => 0.0];
        }

        for ($index = 0; $index < $count - 1; $index++) {
            $ax = $path[$index][1];
            $ay = $path[$index][0];
            $bx = $path[$index + 1][1];
            $by = $path[$index + 1][0];
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $lengthSquared = $dx * $dx + $dy * $dy;
            $t = 0;

            if ($lengthSquared > 0) {
                $t = (($lng - $ax) * $dx + ($lat - $ay) * $dy) / $lengthSquared;
                $t = max(0, min(1, $t));
            }

            $px = $ax + $t * $dx;
            $py = $ay + $t * $dy;
            $distance = ($lng - $px) * ($lng - $px) + ($lat - $py) * ($lat - $py);

            if ($distance < $best['distance']) {
                $best = ['segment' => $index, 'fraction' => $t, 'distance' => $distance];
            }
        }

        return ['segment' => $best['segment'], 'fraction' => round($best['fraction'], 4)];
    }

    public static function pathLengthKm($path, $fromIndex, $toIndex)
    {
        $total = 0;

        for ($index = $fromIndex + 1; $index <= $toIndex && $index < count($path); $index++) {
            $total += Graph::haversineKm($path[$index - 1][0], $path[$index - 1][1], $path[$index][0], $path[$index][1]);
        }

        return $total * 1.3;   // same road factor the seed network uses
    }

    private static function remainingKm($path, $progress, $position, $stopPathIndex)
    {
        $nextVertex = $progress['segment'] + 1;

        if ($stopPathIndex < $nextVertex) {
            if ($stopPathIndex === $progress['segment'] && isset($path[$stopPathIndex])) {
                return Graph::haversineKm($position['lat'], $position['lng'], $path[$stopPathIndex][0], $path[$stopPathIndex][1]) * 1.3;
            }

            return 0;
        }

        if (!isset($path[$nextVertex])) {
            return 0;
        }

        $toNext = Graph::haversineKm($position['lat'], $position['lng'], $path[$nextVertex][0], $path[$nextVertex][1]) * 1.3;

        return $toNext + self::pathLengthKm($path, $nextVertex, $stopPathIndex);
    }

    private static function formatTrail($rows)
    {
        $trail = [];

        foreach ($rows as $row) {
            $trail[] = [(float) $row['latitude'], (float) $row['longitude']];
        }

        return $trail;
    }

    /**
     * Public (no login) tracking by number. Returns only safe fields:
     * never phone numbers, COD details, the delivery OTP or exact address.
     * Returns null when no parcel has that tracking number.
     */
    public static function getPublicTracking($trackingNumber)
    {
        $parcel = DaoFactory::getParcelDao()->findByTrackingNumber($trackingNumber);

        if (!$parcel) {
            return null;
        }

        $events = [];

        foreach (DaoFactory::getParcelEventDao()->findByParcel((int) $parcel['id']) as $event) {
            $events[] = [
                'status'      => $event['status'],
                'description' => $event['description'],
                'location'    => $event['location'],
                'event_time'  => $event['event_time']
            ];
        }

        return [
            'tracking'     => $parcel['tracking_number'],
            'status'       => $parcel['status'],
            'destination'  => $parcel['delivery_area'] ?? $parcel['delivery_hub_name'] ?? null,
            'promised_at'  => $parcel['promised_at'],
            'delivered_at' => $parcel['delivered_at'],
            'events'       => $events
        ];
    }

    /**
     * Live view of one route for dispatchers / admins, or null.
     */
    public static function getRouteLive($routeId)
    {
        $route = DaoFactory::getRouteDao()->findById((int) $routeId);

        if (!$route) {
            return null;
        }

        return self::buildLiveRoute($route, DaoFactory::getRouteStopDao()->findByRoute((int) $route['id']));
    }
}
