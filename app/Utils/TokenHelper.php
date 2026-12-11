<?php

namespace App\Utils;

use flight\database\SimplePdo;

class TokenHelper
{
    public function __construct(private SimplePdo $db)
    {
    }

    public function generate(int $expires = 3600): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->run(
            "INSERT INTO tokens (token, expires_at) VALUES (?, ?)",
            [$token, time() + $expires]
        );
        return $token;
    }

    public function verify(string $token): bool
    {
        $row = $this->db->fetchOne(
            "SELECT expires_at FROM tokens WHERE token = ?",
            [$token]
        );
        return $row && $row['expires_at'] >= time();
    }
}