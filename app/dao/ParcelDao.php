<?php

class ParcelDao extends BaseDao
{
    private $baseSelect = "SELECT parcels.*,
                                  users.full_name AS customer_name, users.email AS customer_email,
                                  ph.name AS pickup_hub_name, ph.latitude AS pickup_lat, ph.longitude AS pickup_lng,
                                  dh.name AS delivery_hub_name, dh.area AS delivery_area,
                                  dh.latitude AS delivery_lat, dh.longitude AS delivery_lng
                           FROM parcels
                           LEFT JOIN users ON users.id = parcels.customer_id
                           LEFT JOIN hubs ph ON ph.id = parcels.pickup_hub_id
                           LEFT JOIN hubs dh ON dh.id = parcels.delivery_hub_id";

    public function findById($parcelId)
    {
        return $this->db->fetch($this->baseSelect . " WHERE parcels.id = :id LIMIT 1", ['id' => $parcelId]);
    }

    /**
     * Customer lookups are ALWAYS scoped by customer id.
     */
    public function findByTrackingNumber($trackingNumber, $customerId = null)
    {
        $sql = $this->baseSelect . " WHERE parcels.tracking_number = :tn";
        $params = ['tn' => $trackingNumber];

        if ($customerId !== null) {
            $sql .= " AND parcels.customer_id = :customer_id";
            $params['customer_id'] = $customerId;
        }

        return $this->db->fetch($sql . " LIMIT 1", $params);
    }

    /**
     * Shared filtered list. $customerId = null means "all customers" (admin).
     */
    public function findFiltered($customerId, $search = '', $status = '', $limit = 200)
    {
        $sql = $this->baseSelect . " WHERE 1 = 1";
        $params = [];

        if ($customerId !== null) {
            $sql .= " AND parcels.customer_id = :customer_id";
            $params['customer_id'] = $customerId;
        }

        if ($search !== '') {
            $sql .= " AND (parcels.tracking_number LIKE :s1 OR parcels.sender_name LIKE :s2
                      OR parcels.receiver_name LIKE :s3 OR users.full_name LIKE :s4)";
            $params['s1'] = '%' . $search . '%';
            $params['s2'] = '%' . $search . '%';
            $params['s3'] = '%' . $search . '%';
            $params['s4'] = '%' . $search . '%';
        }

        if (in_array($status, Parcel::STATUSES, true)) {
            $sql .= " AND parcels.status = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY parcels.created_at DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql, $params);
    }

    public function findPending()
    {
        $sql = $this->baseSelect . " WHERE parcels.status = 'pending'
                ORDER BY FIELD(parcels.priority, 'urgent', 'high', 'normal'), parcels.created_at ASC";

        return $this->db->fetchAll($sql);
    }

    public function findPendingByIds($ids)
    {
        if (count($ids) === 0) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = $this->baseSelect . " WHERE parcels.status = 'pending' AND parcels.id IN ($placeholders)
                ORDER BY FIELD(parcels.priority, 'urgent', 'high', 'normal'), parcels.created_at ASC";

        return $this->db->fetchAll($sql, array_values($ids));
    }

    public function countByStatus($customerId = null)
    {
        $sql = "SELECT status, COUNT(*) AS total FROM parcels";
        $params = [];

        if ($customerId !== null) {
            $sql .= " WHERE customer_id = :customer_id";
            $params['customer_id'] = $customerId;
        }

        $rows = $this->db->fetchAll($sql . " GROUP BY status", $params);
        $counts = [];

        foreach (Parcel::STATUSES as $status) {
            $counts[$status] = 0;
        }

        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    public function countByDay($days = 14)
    {
        $sql = "SELECT DATE(created_at) AS day, COUNT(*) AS total, SUM(shipping_cost) AS revenue
                FROM parcels WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                GROUP BY DATE(created_at) ORDER BY day ASC";

        return $this->db->fetchAll($sql, ['days' => (int) $days]);
    }

    public function revenueTotals()
    {
        $sql = "SELECT COALESCE(SUM(shipping_cost), 0) AS total_revenue,
                       COALESCE(SUM(CASE WHEN status = 'delivered' THEN shipping_cost ELSE 0 END), 0) AS earned,
                       COALESCE(AVG(weight), 0) AS avg_weight
                FROM parcels WHERE status <> 'cancelled'";

        return $this->db->fetch($sql);
    }

    public function topDestinations($limit = 6)
    {
        $sql = "SELECT hubs.name, COUNT(*) AS total FROM parcels
                INNER JOIN hubs ON hubs.id = parcels.delivery_hub_id
                GROUP BY hubs.id ORDER BY total DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql);
    }

    public function trackingNumberExists($trackingNumber)
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM parcels WHERE tracking_number = :tn",
            ['tn' => $trackingNumber]
        ) > 0;
    }

    public function insert($data)
    {
        $sql = "INSERT INTO parcels
                (tracking_number, customer_id, sender_name, sender_phone, sender_address, pickup_hub_id,
                 receiver_name, receiver_phone, receiver_address, delivery_hub_id,
                 package_type, description, weight, priority, shipping_cost,
                 cod_amount, delivery_otp, promised_at, max_attempts, status)
                VALUES
                (:tracking_number, :customer_id, :sender_name, :sender_phone, :sender_address, :pickup_hub_id,
                 :receiver_name, :receiver_phone, :receiver_address, :delivery_hub_id,
                 :package_type, :description, :weight, :priority, :shipping_cost,
                 :cod_amount, :delivery_otp, :promised_at, :max_attempts, 'pending')";

        return $this->db->insert($sql, [
            'tracking_number'  => $data['tracking_number'],
            'customer_id'      => $data['customer_id'],
            'sender_name'      => $data['sender_name'],
            'sender_phone'     => $data['sender_phone'],
            'sender_address'   => $data['sender_address'],
            'pickup_hub_id'    => $data['pickup_hub_id'],
            'receiver_name'    => $data['receiver_name'],
            'receiver_phone'   => $data['receiver_phone'],
            'receiver_address' => $data['receiver_address'],
            'delivery_hub_id'  => $data['delivery_hub_id'],
            'package_type'     => $data['package_type'],
            'description'      => $data['description'],
            'weight'           => $data['weight'],
            'priority'         => $data['priority'],
            'shipping_cost'    => $data['shipping_cost'],
            'cod_amount'       => $data['cod_amount'] ?? 0,
            'delivery_otp'     => $data['delivery_otp'] ?? null,
            'promised_at'      => $data['promised_at'] ?? null,
            'max_attempts'     => $data['max_attempts'] ?? Parcel::DEFAULT_MAX_ATTEMPTS
        ]);
    }

    /* |---- COD, SLA, re-attempt / RTO ----| */

    public function setCodCollected($parcelId, $collected)
    {
        return $this->db->execute(
            "UPDATE parcels SET cod_collected = :c WHERE id = :id",
            ['c' => $collected ? 1 : 0, 'id' => $parcelId]
        );
    }

    public function incrementAttempt($parcelId)
    {
        return $this->db->execute(
            "UPDATE parcels SET attempt_count = attempt_count + 1 WHERE id = :id",
            ['id' => $parcelId]
        );
    }

    public function markReturned($parcelId)
    {
        return $this->db->execute(
            "UPDATE parcels SET status = 'returned', is_return = 1 WHERE id = :id",
            ['id' => $parcelId]
        );
    }

    /** Parcels that are overdue or about to breach their promised time. */
    public function findSlaRisk($limit = 50)
    {
        $sql = $this->baseSelect . " WHERE parcels.status IN ('pending','assigned','dispatched','in_transit')
                AND parcels.promised_at IS NOT NULL
                AND parcels.promised_at <= DATE_ADD(NOW(), INTERVAL 3 HOUR)
                ORDER BY parcels.promised_at ASC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql);
    }

    public function slaSummary()
    {
        $sql = "SELECT
                    SUM(status IN ('pending','assigned','dispatched','in_transit') AND promised_at < NOW()) AS overdue,
                    SUM(status IN ('pending','assigned','dispatched','in_transit') AND promised_at >= NOW()
                        AND promised_at <= DATE_ADD(NOW(), INTERVAL 3 HOUR)) AS due_soon,
                    SUM(status='delivered' AND delivered_at <= promised_at) AS on_time,
                    SUM(status='delivered' AND delivered_at > promised_at) AS late,
                    SUM(status='returned') AS returned
                FROM parcels WHERE promised_at IS NOT NULL";

        return $this->db->fetch($sql) ?: [];
    }

    public function codSummary()
    {
        $sql = "SELECT
                    COALESCE(SUM(cod_amount),0) AS cod_booked,
                    COALESCE(SUM(CASE WHEN cod_collected=1 THEN cod_amount ELSE 0 END),0) AS cod_collected,
                    COALESCE(SUM(CASE WHEN status IN ('pending','assigned','dispatched','in_transit') THEN cod_amount ELSE 0 END),0) AS cod_outstanding
                FROM parcels WHERE cod_amount > 0 AND status <> 'cancelled'";

        return $this->db->fetch($sql) ?: [];
    }

    /** Rows for CSV export, respecting the same filters as the list. */
    public function findForExport($customerId, $search = '', $status = '')
    {
        return $this->findFiltered($customerId, $search, $status, 5000);
    }

    public function updateDetails($parcelId, $data)
    {
        $sql = "UPDATE parcels SET
                    sender_name = :sender_name, sender_phone = :sender_phone, sender_address = :sender_address,
                    receiver_name = :receiver_name, receiver_phone = :receiver_phone,
                    receiver_address = :receiver_address, delivery_hub_id = :delivery_hub_id,
                    package_type = :package_type, weight = :weight, priority = :priority
                WHERE id = :id";

        return $this->db->execute($sql, [
            'sender_name'      => $data['sender_name'],
            'sender_phone'     => $data['sender_phone'],
            'sender_address'   => $data['sender_address'],
            'receiver_name'    => $data['receiver_name'],
            'receiver_phone'   => $data['receiver_phone'],
            'receiver_address' => $data['receiver_address'],
            'delivery_hub_id'  => $data['delivery_hub_id'],
            'package_type'     => $data['package_type'],
            'weight'           => $data['weight'],
            'priority'         => $data['priority'],
            'id'               => $parcelId
        ]);
    }

    public function setStatus($parcelId, $status)
    {
        $deliveredSql = $status === 'delivered' ? ", delivered_at = NOW()" : "";

        return $this->db->execute(
            "UPDATE parcels SET status = :status" . $deliveredSql . " WHERE id = :id",
            ['status' => $status, 'id' => $parcelId]
        );
    }

    /**
     * Manual admin status override: keep delivered_at / is_return consistent
     * when moving in or out of those two special stages.
     */
    public function setStatusByAdmin($parcelId, $status)
    {
        $deliveredAt = $status === 'delivered' ? 'NOW()' : 'NULL';
        $isReturn = $status === 'returned' ? 1 : 0;

        return $this->db->execute(
            "UPDATE parcels SET status = :status, delivered_at = $deliveredAt, is_return = :is_return WHERE id = :id",
            ['status' => $status, 'is_return' => $isReturn, 'id' => $parcelId]
        );
    }
}
