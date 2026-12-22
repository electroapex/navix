<?php

class UserDao extends BaseDao
{
    public function findById($userId)
    {
        return $this->db->fetch("SELECT * FROM users WHERE id = :id LIMIT 1", ['id' => $userId]);
    }

    public function findByEmail($email)
    {
        return $this->db->fetch("SELECT * FROM users WHERE email = :email LIMIT 1", ['email' => $email]);
    }

    public function emailTakenByOther($email, $userId)
    {
        $sql = "SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id";

        return (int) $this->db->fetchColumn($sql, ['email' => $email, 'id' => (int) $userId]) > 0;
    }

    /**
     * Users of one role with an optional name/email/phone search.
     */
    public function findAllByRole($role, $search = '')
    {
        $sql = "SELECT id, full_name, email, phone, address, role, account_status, created_at
                FROM users WHERE role = :role";
        $params = ['role' => $role];

        if ($search !== '') {
            $sql .= " AND (full_name LIKE :s1 OR email LIKE :s2 OR phone LIKE :s3)";
            $params['s1'] = '%' . $search . '%';
            $params['s2'] = '%' . $search . '%';
            $params['s3'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function countByRole()
    {
        $rows = $this->db->fetchAll("SELECT role, COUNT(*) AS total FROM users GROUP BY role");
        $counts = ['admin' => 0, 'dispatcher' => 0, 'driver' => 0, 'customer' => 0];

        foreach ($rows as $row) {
            $counts[$row['role']] = (int) $row['total'];
        }

        return $counts;
    }

    public function insert($data)
    {
        $sql = "INSERT INTO users (full_name, email, phone, address, password_hash, role, account_status)
                VALUES (:full_name, :email, :phone, :address, :password_hash, :role, :account_status)";

        return $this->db->insert($sql, [
            'full_name'      => $data['full_name'],
            'email'          => $data['email'],
            'phone'          => $data['phone'] ?? null,
            'address'        => $data['address'] ?? null,
            'password_hash'  => $data['password_hash'],
            'role'           => $data['role'],
            'account_status' => $data['account_status'] ?? 'active'
        ]);
    }

    public function updateProfile($userId, $data)
    {
        $sql = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, address = :address
                WHERE id = :id";

        return $this->db->execute($sql, [
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'address'   => $data['address'] ?? null,
            'id'        => $userId
        ]);
    }

    public function updatePassword($userId, $passwordHash)
    {
        return $this->db->execute(
            "UPDATE users SET password_hash = :hash WHERE id = :id",
            ['hash' => $passwordHash, 'id' => $userId]
        );
    }

    public function setStatus($userId, $status)
    {
        return $this->db->execute(
            "UPDATE users SET account_status = :status WHERE id = :id",
            ['status' => $status, 'id' => $userId]
        );
    }

    public function findIdsByRole($role)
    {
        $rows = $this->db->fetchAll(
            "SELECT id FROM users WHERE role = :role AND account_status = 'active'",
            ['role' => $role]
        );
        $ids = [];

        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }
}
