<?php

/*
|--------------------------------------------------------------------------
| PARCEL SERVICE - booking, editing, cancelling shipments
|--------------------------------------------------------------------------
*/

class ParcelService
{
    public static function generateTrackingNumber()
    {
        $parcelDao = DaoFactory::getParcelDao();

        do {
            $trackingNumber = 'NVX' . date('ymd') . strtoupper(bin2hex(random_bytes(4)));
        } while ($parcelDao->trackingNumberExists($trackingNumber));

        return $trackingNumber;
    }

    /**
     * Price + distance + rough ETA before the customer confirms a booking.
     */
    public static function quote($pickupHubId, $deliveryHubId, $packageType, $weight, $priority)
    {
        $road = NetworkService::roadPath($pickupHubId, $deliveryHubId);
        $distanceKm = $road['distance_km'];
        $cost = Parcel::calculateCost($packageType, $weight, $priority, $distanceKm);
        $hoursByPriority = ['urgent' => 'Same day', 'high' => 'Within 24 hours', 'normal' => '1–2 days'];

        return [
            'distance_km' => $distanceKm,
            'cost'        => $cost,
            'eta_label'   => $hoursByPriority[$priority] ?? '1–2 days',
            'path'        => $road['path']
        ];
    }

    /**
     * Create a parcel (customer booking or admin entry) in one transaction.
     */
    public static function create($data, $createdByLabel)
    {
        $quote = self::quote($data['pickup_hub_id'], $data['delivery_hub_id'], $data['package_type'], $data['weight'], $data['priority']);
        $data['shipping_cost'] = $quote['cost'];
        $data['tracking_number'] = self::generateTrackingNumber();

        // COD, promised-delivery SLA and a delivery confirmation code.
        $data['cod_amount'] = max(0, min(Parcel::MAX_COD, (float) ($data['cod_amount'] ?? 0)));
        $data['promised_at'] = Parcel::promisedAt($data['priority']);
        $data['delivery_otp'] = Parcel::generateOtp();
        $data['max_attempts'] = Parcel::DEFAULT_MAX_ATTEMPTS;

        $parcelId = AppDB::getInstance()->transaction(function () use ($data, $createdByLabel) {
            $parcelId = DaoFactory::getParcelDao()->insert($data);
            DaoFactory::getParcelEventDao()->insert(
                $parcelId,
                'pending',
                'Order placed (' . $createdByLabel . '). Awaiting route planning at Navix Central Depot.',
                'Navix Central Depot'
            );

            return $parcelId;
        });

        NotificationService::notify(
            $data['customer_id'],
            'Parcel booked',
            'Your parcel ' . $data['tracking_number'] . ' has been booked. Shipping cost: ' . money($quote['cost']) . '.',
            'track.php?tracking_number=' . $data['tracking_number']
        );
        NotificationService::notifyRole(
            'dispatcher',
            'New parcel to plan',
            $data['tracking_number'] . ' (' . $data['priority'] . ' priority) is waiting for a route.',
            'planning.php'
        );

        return [
            'success'         => true,
            'message'         => 'Parcel booked successfully.',
            'parcel_id'       => $parcelId,
            'tracking_number' => $data['tracking_number'],
            'shipping_cost'   => $quote['cost'],
            'cod_amount'      => $data['cod_amount'],
            'delivery_otp'    => $data['delivery_otp']
        ];
    }

    /**
     * Admin edit. Only pending parcels can change route-relevant details.
     */
    public static function updateDetails($parcelId, $data)
    {
        $parcelDao = DaoFactory::getParcelDao();
        $parcel = $parcelDao->findById($parcelId);

        if (!$parcel) {
            return ['success' => false, 'message' => 'Parcel not found.'];
        }

        if ($parcel['status'] !== 'pending') {
            return ['success' => false, 'message' => 'Only pending parcels can be edited. This one is ' . formatStatus($parcel['status']) . '.'];
        }

        AppDB::getInstance()->transaction(function () use ($parcelDao, $parcelId, $data) {
            $parcelDao->updateDetails($parcelId, $data);
            DaoFactory::getParcelEventDao()->insert($parcelId, 'pending', 'Shipment details updated by Navix operations.', null);
        });

        return ['success' => true, 'message' => 'Parcel updated.'];
    }

    /**
     * Soft cancel. $customerId limits the action to the owner (null = admin).
     */
    public static function cancel($parcelId, $customerId = null)
    {
        $parcel = DaoFactory::getParcelDao()->findById($parcelId);

        if (!$parcel || ($customerId !== null && (int) $parcel['customer_id'] !== (int) $customerId)) {
            return ['success' => false, 'message' => 'Parcel not found.'];
        }

        if ($parcel['status'] === 'cancelled') {
            return ['success' => true, 'message' => 'Parcel was already cancelled.'];
        }

        if (!Parcel::isCancellable($parcel['status']) || DaoFactory::getDeliveryDao()->hasBlockingDelivery($parcelId)) {
            return ['success' => false, 'message' => 'This parcel is already on a route and can no longer be cancelled.'];
        }

        AppDB::getInstance()->transaction(function () use ($parcelId, $customerId) {
            DaoFactory::getParcelDao()->setStatus($parcelId, 'cancelled');
            DaoFactory::getParcelEventDao()->insert(
                $parcelId,
                'cancelled',
                $customerId === null ? 'Cancelled by Navix operations.' : 'Cancelled by the customer.',
                null
            );
        });

        NotificationService::notify($parcel['customer_id'], 'Parcel cancelled', $parcel['tracking_number'] . ' has been cancelled.', 'shipments.php');

        return ['success' => true, 'message' => 'Parcel cancelled.'];
    }

    /**
     * Admin override: move a parcel into any status/stage. Normal deliveries
     * advance through DispatchService and DriverService; this is the manual path.
     */
    public static function setStatusByAdmin($parcelId, $status)
    {
        $parcelDao = DaoFactory::getParcelDao();
        $parcel = $parcelDao->findById($parcelId);

        if (!$parcel) {
            return ['success' => false, 'message' => 'Parcel not found.'];
        }

        if ($parcel['status'] === $status) {
            return ['success' => true, 'message' => 'Parcel is already ' . formatStatus($status) . '.'];
        }

        $from = formatStatus($parcel['status']);
        $to = formatStatus($status);

        AppDB::getInstance()->transaction(function () use ($parcelDao, $parcelId, $status, $from, $to) {
            $parcelDao->setStatusByAdmin($parcelId, $status);
            DaoFactory::getParcelEventDao()->insert(
                $parcelId,
                $status,
                'Status changed from ' . $from . ' to ' . $to . ' by Navix operations.',
                null
            );
        });

        NotificationService::notify(
            $parcel['customer_id'],
            'Shipment status updated',
            $parcel['tracking_number'] . ' is now ' . $to . '.',
            'shipments.php'
        );

        return ['success' => true, 'message' => 'Parcel moved to ' . $to . '.'];
    }
}
