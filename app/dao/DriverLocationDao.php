<?php

class DriverLocationDao extends BaseDao
{
    public function insert($driverId, $routeId, $latitude, $longitude, $speed, $source)
    {
        $sql = "INSERT INTO driver_locations (driver_id, route_id, latitude, longitude, speed_kmh, source, recorded_at)
                VALUES (:driver_id, :route_id, :lat, :lng, :speed, :source, NOW())";

        return $this->db->insert($sql, [
            'driver_id' => $driverId,
            'route_id'  => $routeId,
            'lat'       => $latitude,
            'lng'       => $longitude,
            'speed'     => $speed,
            'source'    => $source
        ]);
    }

    /**
     * Breadcrumb trail of where the van has actually been on a route.
     */
    public function findTrailForRoute($routeId, $limit = 300)
    {
        $sql = "SELECT latitude, longitude, recorded_at FROM (
                    SELECT * FROM driver_locations WHERE route_id = :route_id ORDER BY id DESC LIMIT " . (int) $limit . "
                ) recent ORDER BY id ASC";

        return $this->db->fetchAll($sql, ['route_id' => $routeId]);
    }

    public function countToday()
    {
        return (int) $this->db->fetchColumn("SELECT COUNT(*) FROM driver_locations WHERE recorded_at >= CURDATE()");
    }
}
