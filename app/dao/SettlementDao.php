<?php

class SettlementDao extends BaseDao
{
    public function insert($data)
    {
        $sql = "INSERT INTO settlements
                (driver_id, reference, parcel_count, total_expected, total_collected, settled_by, note)
                VALUES (:driver_id, :reference, :parcel_count, :total_expected, :total_collected, :settled_by, :note)";

        return $this->db->insert($sql, $data);
    }

    public function findAll($limit = 100)
    {
        $sql = "SELECT settlements.*, users.full_name AS driver_name, admin.full_name AS settled_by_name
                FROM settlements
                INNER JOIN drivers ON drivers.id = settlements.driver_id
                INNER JOIN users ON users.id = drivers.user_id
                LEFT JOIN users admin ON admin.id = settlements.settled_by
                ORDER BY settlements.id DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql);
    }

    public function totals()
    {
        return $this->db->fetch(
            "SELECT COALESCE(SUM(total_collected),0) AS collected, COUNT(*) AS batches FROM settlements"
        ) ?: ['collected' => 0, 'batches' => 0];
    }
}
