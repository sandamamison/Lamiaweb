<?php

namespace App\Utils;

use flight\database\SimplePdo;

class TokenHelper
{
    public function __construct(private SimplePdo $db)
    {
    }

    public function generate(int $userId, int $expires = 600): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            'INSERT INTO tokens (token, user_id, expires_at) VALUES (?, ?, ?)',
            [$token, $userId, time() + $expires]
        );
        return $token;
    }

    public function verify(string $token): bool
    {
        return $this->userIdForValidToken($token) !== null;
    }

    public function userIdForValidToken(string $token): ?int
    {
        $userId = $this->db->fetchField(
            'SELECT user_id FROM tokens WHERE token = ? AND expires_at >= ?',
            [$token, time()]
        );

        return is_numeric($userId) ? (int) $userId : null;
    }

    public function invalidateForUser(int $userId): void
    {
        $this->db->runQuery('DELETE FROM tokens WHERE user_id = ?', [$userId]);
    }
}
