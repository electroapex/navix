<?php

/*
|--------------------------------------------------------------------------
| TRACKING CONTROLLER - live maps (portals) and public tracking (no login)
|--------------------------------------------------------------------------
*/

class TrackingController
{
    /** GET tracking/parcel - customer, own parcel only. */
    public static function apiParcel($user, $input)
    {
        $trackingNumber = strtoupper(trim((string) ($input['tracking_number'] ?? '')));
        $data = TrackingService::getCustomerTracking($trackingNumber, (int) $user['id']);

        if (!$data) {
            return ['success' => false, 'message' => 'Shipment not found.'];
        }

        return [
            'success' => true,
            'status'  => $data['parcel']['status'],
            'events'  => $data['events'],
            'live'    => $data['live']
        ];
    }

    /** GET tracking/route - dispatcher / admin. */
    public static function apiRoute($user, $input)
    {
        $live = TrackingService::getRouteLive((int) ($input['id'] ?? 0));

        return $live ? ['success' => true, 'data' => $live] : ['success' => false, 'message' => 'Route not found.'];
    }

    /** GET tracking/fleet - dispatcher / admin, all vans on the road. */
    public static function apiFleet($user, $input)
    {
        return ['success' => true, 'data' => TrackingService::getFleet()];
    }

    /** GET public/track - anyone with a tracking number, safe fields only. */
    public static function apiPublicTrack($user, $input)
    {
        $trackingNumber = strtoupper(trim((string) ($input['tracking_number'] ?? '')));

        if ($trackingNumber === '') {
            return ['success' => false, 'message' => 'Enter a tracking number.', '_status' => 422];
        }

        $data = TrackingService::getPublicTracking($trackingNumber);

        if (!$data) {
            return ['success' => false, 'message' => 'No shipment found with that tracking number.', '_status' => 404];
        }

        return ['success' => true] + $data;
    }
}
