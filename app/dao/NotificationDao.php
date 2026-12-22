<?php

class NotificationDao extends BaseDao
{
    public function findByUser($userId, $limit = 20)
    {
        $sql = "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY id DESC LIMIT " . (int) $limit;

        return $this->db->fetchAll($sql, ['user_id' => $userId]);
    }

    public function countUnread($userId)
    {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0",
            ['user_id' => $userId]
        );
    }

    public function insert($userId, $title, $message, $link = null)
    {
        $sql = "INSERT INTO notifications (user_id, title, message, link) VALUES (:user_id, :title, :message, :link)";

        return $this->db->insert($sql, ['user_id' => $userId, 'title' => $title, 'message' => $message, 'link' => $link]);
    }

    public function markAllRead($userId)
    {
        return $this->db->execute("UPDATE notifications SET is_read = 1 WHERE user_id = :user_id", ['user_id' => $userId]);
    }
}
