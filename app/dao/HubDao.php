<?php

/*
| Road-network graph storage: hubs (vertices) and hub_edges (edges).
*/

class HubDao extends BaseDao
{
    public function findAll()
    {
        return $this->db->fetchAll("SELECT * FROM hubs ORDER BY is_depot DESC, name ASC");
    }

    public function findById($hubId)
    {
        return $this->db->fetch("SELECT * FROM hubs WHERE id = :id LIMIT 1", ['id' => $hubId]);
    }

    public function findDepot()
    {
        return $this->db->fetch("SELECT * FROM hubs WHERE is_depot = 1 ORDER BY id ASC LIMIT 1");
    }

    public function findActiveEdges()
    {
        return $this->db->fetchAll("SELECT * FROM hub_edges WHERE is_active = 1");
    }

    public function findAllEdgesWithNames()
    {
        $sql = "SELECT hub_edges.*, a.name AS from_name, b.name AS to_name
                FROM hub_edges
                INNER JOIN hubs a ON a.id = hub_edges.from_hub_id
                INNER JOIN hubs b ON b.id = hub_edges.to_hub_id
                ORDER BY a.name, b.name";

        return $this->db->fetchAll($sql);
    }

    public function updateEdge($edgeId, $trafficLevel, $speedKmh, $isActive)
    {
        $sql = "UPDATE hub_edges SET traffic_level = :traffic, speed_kmh = :speed, is_active = :active WHERE id = :id";

        return $this->db->execute($sql, [
            'traffic' => $trafficLevel,
            'speed'   => $speedKmh,
            'active'  => $isActive,
            'id'      => $edgeId
        ]);
    }
}
