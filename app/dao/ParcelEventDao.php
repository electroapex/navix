<?php

class ParcelEventDao extends BaseDao
{
    public function findByParcel($parcelId)
    {
        return $this->db->fetchAll(
            "SELECT * FROM parcel_events WHERE parcel_id = :id ORDER BY event_time DESC, id DESC",
            ['id' => $parcelId]
        );
    }

    public function insert($parcelId, $status, $description, $location = null)
    {
        $sql = "INSERT INTO parcel_events (parcel_id, status, description, location, event_time)
                VALUES (:parcel_id, :status, :description, :location, NOW())";

        return $this->db->insert($sql, [
            'parcel_id'   => $parcelId,
            'status'      => $status,
            'description' => $description,
            'location'    => $location
        ]);
    }

    public function findRecent($limit = 10)
    {
        $sql = "SELECT parcel_events.*, parcels.tracking_number FROM parcel_events
                INNER JOIN parcels ON parcels.id = parcel_events.parcel_id
                ORDER BY parcel_events.event_time DESC, parcel_events.id DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql);
    }

    public function findRecentForCustomer($customerId, $limit = 8)
    {
        $sql = "SELECT parcel_events.*, parcels.tracking_number FROM parcel_events
                INNER JOIN parcels ON parcels.id = parcel_events.parcel_id
                WHERE parcels.customer_id = :customer_id
                ORDER BY parcel_events.event_time DESC, parcel_events.id DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql, ['customer_id' => $customerId]);
    }
}
