<?php

class DeliveryDao extends BaseDao
{
    public function insert($parcelId, $driverId, $vehicleId, $codAmount = 0)
    {
        $sql = "INSERT INTO deliveries (parcel_id, driver_id, vehicle_id, cod_amount, delivery_status, assigned_at)
                VALUES (:parcel_id, :driver_id, :vehicle_id, :cod_amount, 'assigned', NOW())";

        return $this->db->insert($sql, [
            'parcel_id' => $parcelId, 'driver_id' => $driverId,
            'vehicle_id' => $vehicleId, 'cod_amount' => $codAmount
        ]);
    }

    public function markCodCollected($deliveryId, $collected)
    {
        return $this->db->execute(
            "UPDATE deliveries SET cod_collected = :c WHERE id = :id",
            ['c' => $collected ? 1 : 0, 'id' => $deliveryId]
        );
    }

    /** Delivered COD parcels for a driver not yet in a settlement batch. */
    public function findUnsettledCod($driverId)
    {
        $sql = "SELECT deliveries.id, deliveries.cod_amount, deliveries.cod_collected,
                       parcels.tracking_number, parcels.receiver_name
                FROM deliveries
                INNER JOIN parcels ON parcels.id = deliveries.parcel_id
                WHERE deliveries.driver_id = :driver_id
                  AND deliveries.delivery_status = 'delivered'
                  AND deliveries.cod_amount > 0
                  AND deliveries.settlement_id IS NULL
                ORDER BY deliveries.completed_at ASC";

        return $this->db->fetchAll($sql, ['driver_id' => $driverId]);
    }

    public function attachToSettlement($driverId, $settlementId)
    {
        return $this->db->execute(
            "UPDATE deliveries SET settlement_id = :sid
             WHERE driver_id = :did AND delivery_status = 'delivered'
               AND cod_amount > 0 AND settlement_id IS NULL",
            ['sid' => $settlementId, 'did' => $driverId]
        );
    }

    /** Drivers who have collected COD that is not yet settled. */
    public function driversWithOpenCod()
    {
        $sql = "SELECT drivers.id AS driver_id, users.full_name,
                       COUNT(*) AS parcel_count,
                       SUM(deliveries.cod_amount) AS total_expected,
                       SUM(CASE WHEN deliveries.cod_collected=1 THEN deliveries.cod_amount ELSE 0 END) AS total_collected
                FROM deliveries
                INNER JOIN drivers ON drivers.id = deliveries.driver_id
                INNER JOIN users ON users.id = drivers.user_id
                WHERE deliveries.delivery_status='delivered' AND deliveries.cod_amount>0
                  AND deliveries.settlement_id IS NULL
                GROUP BY drivers.id ORDER BY total_collected DESC";

        return $this->db->fetchAll($sql);
    }

    /**
     * Latest delivery attempt for a parcel, with driver and vehicle names.
     */
    public function findLatestByParcel($parcelId)
    {
        $sql = "SELECT deliveries.*, users.full_name AS driver_name, users.phone AS driver_phone,
                       vehicles.vehicle_number, vehicles.vehicle_type,
                       route_stops.route_id, route_stops.id AS stop_id
                FROM deliveries
                INNER JOIN drivers ON drivers.id = deliveries.driver_id
                INNER JOIN users ON users.id = drivers.user_id
                INNER JOIN vehicles ON vehicles.id = deliveries.vehicle_id
                LEFT JOIN route_stops ON route_stops.delivery_id = deliveries.id
                WHERE deliveries.parcel_id = :parcel_id
                ORDER BY deliveries.id DESC LIMIT 1";

        return $this->db->fetch($sql, ['parcel_id' => $parcelId]);
    }

    public function setStatus($deliveryId, $status, $reason = null, $recipient = null)
    {
        $completed = in_array($status, ['delivered', 'failed'], true) ? ", completed_at = NOW()" : "";
        $sql = "UPDATE deliveries SET delivery_status = :status, failure_reason = :reason,
                recipient_name = :recipient" . $completed . " WHERE id = :id";

        return $this->db->execute($sql, ['status' => $status, 'reason' => $reason, 'recipient' => $recipient, 'id' => $deliveryId]);
    }

    public function setStatusForRoute($routeId, $fromStatuses, $toStatus)
    {
        $placeholders = implode(',', array_fill(0, count($fromStatuses), '?'));
        $sql = "UPDATE deliveries SET delivery_status = ?
                WHERE delivery_status IN ($placeholders)
                AND id IN (SELECT delivery_id FROM route_stops WHERE route_id = ?)";
        $params = array_merge([$toStatus], $fromStatuses, [$routeId]);

        return $this->db->execute($sql, $params);
    }

    public function failOpenForRoute($routeId, $reason)
    {
        $sql = "UPDATE deliveries SET delivery_status = 'failed', failure_reason = :reason, completed_at = NOW()
                WHERE delivery_status NOT IN ('delivered', 'failed')
                AND id IN (SELECT delivery_id FROM route_stops WHERE route_id = :route_id)";

        return $this->db->execute($sql, ['reason' => $reason, 'route_id' => $routeId]);
    }

    public function hasBlockingDelivery($parcelId)
    {
        $sql = "SELECT COUNT(*) FROM deliveries
                WHERE parcel_id = :id AND delivery_status IN ('assigned', 'dispatched', 'in_transit', 'delivered')";

        return (int) $this->db->fetchColumn($sql, ['id' => $parcelId]) > 0;
    }

    public function driverPerformance()
    {
        $sql = "SELECT users.full_name,
                       SUM(deliveries.delivery_status = 'delivered') AS delivered,
                       SUM(deliveries.delivery_status = 'failed') AS failed,
                       COUNT(*) AS total
                FROM deliveries
                INNER JOIN drivers ON drivers.id = deliveries.driver_id
                INNER JOIN users ON users.id = drivers.user_id
                GROUP BY drivers.id ORDER BY delivered DESC";

        return $this->db->fetchAll($sql);
    }
}
