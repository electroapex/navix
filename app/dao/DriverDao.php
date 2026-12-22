<?php

class DriverDao extends BaseDao
{
    private $baseSelect = "SELECT drivers.*, users.full_name, users.email, users.phone, users.account_status,
                                  (SELECT routes.id FROM routes
                                   WHERE routes.driver_id = drivers.id
                                   AND routes.route_status IN ('planned', 'dispatched', 'in_progress')
                                   ORDER BY routes.id DESC LIMIT 1) AS active_route_id
                           FROM drivers
                           INNER JOIN users ON users.id = drivers.user_id";

    public function findAll($search = '')
    {
        $sql = $this->baseSelect;
        $params = [];

        if ($search !== '') {
            $sql .= " WHERE users.full_name LIKE :s1 OR users.email LIKE :s2 OR drivers.license_number LIKE :s3";
            $params = ['s1' => '%' . $search . '%', 's2' => '%' . $search . '%', 's3' => '%' . $search . '%'];
        }

        return $this->db->fetchAll($sql . " ORDER BY users.full_name ASC", $params);
    }

    public function findById($driverId)
    {
        return $this->db->fetch($this->baseSelect . " WHERE drivers.id = :id LIMIT 1", ['id' => $driverId]);
    }

    public function findByUserId($userId)
    {
        return $this->db->fetch($this->baseSelect . " WHERE drivers.user_id = :user_id LIMIT 1", ['user_id' => $userId]);
    }

    public function findAvailable()
    {
        $sql = $this->baseSelect . " WHERE drivers.availability = 'available' AND users.account_status = 'active'
                AND NOT EXISTS (SELECT 1 FROM routes
                                WHERE routes.driver_id = drivers.id
                                AND routes.route_status IN ('planned', 'dispatched', 'in_progress'))
                ORDER BY users.full_name ASC";

        return $this->db->fetchAll($sql);
    }

    public function countByAvailability()
    {
        $rows = $this->db->fetchAll("SELECT availability, COUNT(*) AS total FROM drivers GROUP BY availability");
        $counts = ['available' => 0, 'busy' => 0, 'unavailable' => 0];

        foreach ($rows as $row) {
            $counts[$row['availability']] = (int) $row['total'];
        }

        return $counts;
    }

    public function licenseTaken($license, $exceptDriverId = 0)
    {
        $sql = "SELECT COUNT(*) FROM drivers WHERE license_number = :license AND id <> :id";

        return (int) $this->db->fetchColumn($sql, ['license' => $license, 'id' => (int) $exceptDriverId]) > 0;
    }

    public function insert($userId, $license, $capacity)
    {
        $sql = "INSERT INTO drivers (user_id, license_number, availability, capacity)
                VALUES (:user_id, :license, 'available', :capacity)";

        return $this->db->insert($sql, ['user_id' => $userId, 'license' => $license, 'capacity' => $capacity]);
    }

    public function update($driverId, $license, $capacity, $availability)
    {
        $sql = "UPDATE drivers SET license_number = :license, capacity = :capacity, availability = :availability
                WHERE id = :id";

        return $this->db->execute($sql, [
            'license'      => $license,
            'capacity'     => $capacity,
            'availability' => $availability,
            'id'           => $driverId
        ]);
    }

    public function setAvailability($driverId, $availability)
    {
        return $this->db->execute(
            "UPDATE drivers SET availability = :availability WHERE id = :id",
            ['availability' => $availability, 'id' => $driverId]
        );
    }

    public function updateLocation($driverId, $latitude, $longitude)
    {
        $sql = "UPDATE drivers SET last_latitude = :lat, last_longitude = :lng, last_seen_at = NOW()
                WHERE id = :id";

        return $this->db->execute($sql, ['lat' => $latitude, 'lng' => $longitude, 'id' => $driverId]);
    }
}
