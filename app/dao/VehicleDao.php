<?php

class VehicleDao extends BaseDao
{
    public function findAll()
    {
        $sql = "SELECT vehicles.*,
                       (SELECT COUNT(*) FROM routes WHERE routes.vehicle_id = vehicles.id) AS trip_count,
                       (SELECT routes.id FROM routes
                        WHERE routes.vehicle_id = vehicles.id
                        AND routes.route_status IN ('planned', 'dispatched', 'in_progress')
                        ORDER BY routes.id DESC LIMIT 1) AS active_route_id
                FROM vehicles ORDER BY vehicle_number ASC";

        return $this->db->fetchAll($sql);
    }

    public function findById($vehicleId)
    {
        return $this->db->fetch("SELECT * FROM vehicles WHERE id = :id LIMIT 1", ['id' => $vehicleId]);
    }

    public function findAvailable()
    {
        $sql = "SELECT * FROM vehicles
                WHERE status = 'available'
                AND NOT EXISTS (SELECT 1 FROM routes
                                WHERE routes.vehicle_id = vehicles.id
                                AND routes.route_status IN ('planned', 'dispatched', 'in_progress'))
                ORDER BY capacity DESC";

        return $this->db->fetchAll($sql);
    }

    public function countByStatus()
    {
        $rows = $this->db->fetchAll("SELECT status, COUNT(*) AS total FROM vehicles GROUP BY status");
        $counts = ['available' => 0, 'in_use' => 0, 'maintenance' => 0];

        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    public function numberTaken($number, $exceptId = 0)
    {
        $sql = "SELECT COUNT(*) FROM vehicles WHERE vehicle_number = :number AND id <> :id";

        return (int) $this->db->fetchColumn($sql, ['number' => $number, 'id' => (int) $exceptId]) > 0;
    }

    public function insert($data)
    {
        $sql = "INSERT INTO vehicles (vehicle_number, vehicle_type, capacity, status)
                VALUES (:number, :type, :capacity, :status)";

        return $this->db->insert($sql, [
            'number'   => $data['vehicle_number'],
            'type'     => $data['vehicle_type'],
            'capacity' => $data['capacity'],
            'status'   => $data['status']
        ]);
    }

    public function update($vehicleId, $data)
    {
        $sql = "UPDATE vehicles SET vehicle_number = :number, vehicle_type = :type, capacity = :capacity, status = :status
                WHERE id = :id";

        return $this->db->execute($sql, [
            'number'   => $data['vehicle_number'],
            'type'     => $data['vehicle_type'],
            'capacity' => $data['capacity'],
            'status'   => $data['status'],
            'id'       => $vehicleId
        ]);
    }

    public function setStatus($vehicleId, $status)
    {
        return $this->db->execute("UPDATE vehicles SET status = :status WHERE id = :id", ['status' => $status, 'id' => $vehicleId]);
    }
}
