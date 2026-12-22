<?php

class RouteDao extends BaseDao
{
    private $baseSelect = "SELECT routes.*,
                                  du.full_name AS driver_name, du.phone AS driver_phone,
                                  drivers.last_latitude, drivers.last_longitude, drivers.last_seen_at,
                                  vehicles.vehicle_number, vehicles.vehicle_type,
                                  disp.full_name AS dispatcher_name,
                                  (SELECT COUNT(*) FROM route_stops rs WHERE rs.route_id = routes.id) AS stop_count,
                                  (SELECT COUNT(*) FROM route_stops rs WHERE rs.route_id = routes.id
                                   AND rs.stop_status IN ('completed', 'failed')) AS done_count
                           FROM routes
                           LEFT JOIN drivers ON drivers.id = routes.driver_id
                           LEFT JOIN users du ON du.id = drivers.user_id
                           LEFT JOIN vehicles ON vehicles.id = routes.vehicle_id
                           LEFT JOIN users disp ON disp.id = routes.dispatcher_id";

    public function insert($data)
    {
        $sql = "INSERT INTO routes
                (route_name, dispatcher_id, driver_id, vehicle_id, depot_hub_id, route_status, algorithm,
                 optimize_by, total_distance, estimated_minutes, nodes_explored, compute_ms, path_json, hub_path_json)
                VALUES
                (:route_name, :dispatcher_id, :driver_id, :vehicle_id, :depot_hub_id, 'planned', :algorithm,
                 :optimize_by, :total_distance, :estimated_minutes, :nodes_explored, :compute_ms, :path_json, :hub_path_json)";

        return $this->db->insert($sql, $data);
    }

    public function findById($routeId)
    {
        return $this->db->fetch($this->baseSelect . " WHERE routes.id = :id LIMIT 1", ['id' => $routeId]);
    }

    public function findFiltered($status = '', $limit = 100)
    {
        $sql = $this->baseSelect;
        $params = [];

        if (in_array($status, Route::STATUSES, true)) {
            $sql .= " WHERE routes.route_status = :status";
            $params['status'] = $status;
        }

        return $this->db->fetchAll($sql . " ORDER BY routes.id DESC LIMIT " . (int) $limit, $params);
    }

    public function findActive()
    {
        return $this->db->fetchAll(
            $this->baseSelect . " WHERE routes.route_status IN ('dispatched', 'in_progress') ORDER BY routes.id DESC"
        );
    }

    /**
     * Any route that still holds a vehicle (planned routes reserve it too).
     */
    public function findActiveForVehicle($vehicleId)
    {
        return $this->db->fetch(
            $this->baseSelect . " WHERE routes.vehicle_id = :vehicle_id
                AND routes.route_status IN ('planned', 'dispatched', 'in_progress')
                ORDER BY routes.id DESC LIMIT 1",
            ['vehicle_id' => $vehicleId]
        );
    }

    /**
     * The one route a driver should work on now (in progress first).
     */
    public function findCurrentForDriver($driverId)
    {
        $sql = $this->baseSelect . " WHERE routes.driver_id = :driver_id
                AND routes.route_status IN ('dispatched', 'in_progress')
                ORDER BY FIELD(routes.route_status, 'in_progress', 'dispatched'), routes.id ASC LIMIT 1";

        return $this->db->fetch($sql, ['driver_id' => $driverId]);
    }

    public function findHistoryForDriver($driverId, $limit = 20)
    {
        $sql = $this->baseSelect . " WHERE routes.driver_id = :driver_id
                AND routes.route_status IN ('completed', 'cancelled')
                ORDER BY routes.id DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql, ['driver_id' => $driverId]);
    }

    public function countByStatus()
    {
        $rows = $this->db->fetchAll("SELECT route_status, COUNT(*) AS total FROM routes GROUP BY route_status");
        $counts = [];

        foreach (Route::STATUSES as $status) {
            $counts[$status] = 0;
        }

        foreach ($rows as $row) {
            $counts[$row['route_status']] = (int) $row['total'];
        }

        return $counts;
    }

    public function algorithmStats()
    {
        $sql = "SELECT algorithm, COUNT(*) AS routes, AVG(nodes_explored) AS avg_nodes,
                       AVG(compute_ms) AS avg_ms, SUM(total_distance) AS total_km
                FROM routes WHERE route_status <> 'cancelled' GROUP BY algorithm";

        return $this->db->fetchAll($sql);
    }

    public function nameExists($name)
    {
        return (int) $this->db->fetchColumn("SELECT COUNT(*) FROM routes WHERE route_name = :n", ['n' => $name]) > 0;
    }

    public function setStatus($routeId, $status)
    {
        $extra = '';

        if ($status === 'in_progress') {
            $extra = ", started_at = COALESCE(started_at, NOW())";
        }

        if ($status === 'completed') {
            $extra = ", completed_at = NOW()";
        }

        return $this->db->execute(
            "UPDATE routes SET route_status = :status" . $extra . " WHERE id = :id",
            ['status' => $status, 'id' => $routeId]
        );
    }
}
