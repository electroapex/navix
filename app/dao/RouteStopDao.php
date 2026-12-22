<?php

class RouteStopDao extends BaseDao
{
    public function insert($data)
    {
        $sql = "INSERT INTO route_stops
                (route_id, delivery_id, hub_id, stop_order, address, latitude, longitude, path_index, leg_distance_km)
                VALUES
                (:route_id, :delivery_id, :hub_id, :stop_order, :address, :latitude, :longitude, :path_index, :leg_distance_km)";

        return $this->db->insert($sql, $data);
    }

    /**
     * All stops of a route with the parcel and receiver details.
     */
    public function findByRoute($routeId)
    {
        $sql = "SELECT route_stops.*, deliveries.parcel_id, deliveries.delivery_status, deliveries.failure_reason,
                       parcels.tracking_number, parcels.receiver_name, parcels.receiver_phone,
                       parcels.receiver_address, parcels.priority, parcels.package_type, parcels.weight,
                       parcels.customer_id, parcels.cod_amount, parcels.delivery_otp,
                       hubs.name AS hub_name
                FROM route_stops
                INNER JOIN deliveries ON deliveries.id = route_stops.delivery_id
                INNER JOIN parcels ON parcels.id = deliveries.parcel_id
                LEFT JOIN hubs ON hubs.id = route_stops.hub_id
                WHERE route_stops.route_id = :route_id
                ORDER BY route_stops.stop_order ASC";

        return $this->db->fetchAll($sql, ['route_id' => $routeId]);
    }

    public function findById($stopId)
    {
        $sql = "SELECT route_stops.*, deliveries.parcel_id, parcels.tracking_number, parcels.customer_id,
                       parcels.receiver_name, parcels.delivery_otp, parcels.cod_amount, parcels.cod_collected,
                       parcels.attempt_count, parcels.max_attempts, parcels.delivery_hub_id,
                       deliveries.cod_amount AS delivery_cod,
                       routes.driver_id, routes.route_status
                FROM route_stops
                INNER JOIN deliveries ON deliveries.id = route_stops.delivery_id
                INNER JOIN parcels ON parcels.id = deliveries.parcel_id
                INNER JOIN routes ON routes.id = route_stops.route_id
                WHERE route_stops.id = :id LIMIT 1";

        return $this->db->fetch($sql, ['id' => $stopId]);
    }

    public function setStatus($stopId, $status)
    {
        $extra = '';

        if ($status === 'arrived') {
            $extra = ", arrived_at = COALESCE(arrived_at, NOW())";
        }

        if ($status === 'completed' || $status === 'failed') {
            $extra = ", completed_at = NOW()";
        }

        return $this->db->execute(
            "UPDATE route_stops SET stop_status = :status" . $extra . " WHERE id = :id",
            ['status' => $status, 'id' => $stopId]
        );
    }

    public function countOpen($routeId)
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM route_stops WHERE route_id = :id AND stop_status IN ('pending', 'arrived')",
            ['id' => $routeId]
        );
    }
}
