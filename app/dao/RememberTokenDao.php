<?php

class RememberTokenDao extends BaseDao
{
    public function findBySelector($selector)
    {
        return $this->db->fetch(
            "SELECT * FROM remember_tokens WHERE selector = :selector LIMIT 1",
            ['selector' => $selector]
        );
    }

    public function insert($userId, $selector, $tokenHash, $expiresAt)
    {
        $sql = "INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
                VALUES (:user_id, :selector, :token_hash, :expires_at)";

        return $this->db->execute($sql, [
            'user_id'    => $userId,
            'selector'   => $selector,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt
        ]);
    }

    public function updateHash($selector, $tokenHash)
    {
        return $this->db->execute(
            "UPDATE remember_tokens SET token_hash = :token_hash, last_used_at = NOW() WHERE selector = :selector",
            ['token_hash' => $tokenHash, 'selector' => $selector]
        );
    }

    public function deleteBySelector($selector)
    {
        return $this->db->execute("DELETE FROM remember_tokens WHERE selector = :selector", ['selector' => $selector]);
    }

    public function deleteByUser($userId)
    {
        return $this->db->execute("DELETE FROM remember_tokens WHERE user_id = :user_id", ['user_id' => $userId]);
    }
}
