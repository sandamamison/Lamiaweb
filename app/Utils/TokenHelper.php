<?php

namespace App\Utils;

use PDO;

class TokenHelper
{
    public static function generateToken(PDO $pdo, int $expiration = 3600):string
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("INSERT INTO tokens(token, expires_at) VALUES (?, ?)");
        $stmt->execute([$token, time() + $expiration]);
        return $token;
    }

    public static function verify(PDO $pdo, string $token): bool
    {
        $stmt = $pdo->prepare("SELECT expires_at FROM tokens WHERE token = ?");
        $stmt->execute([$token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['expires_at'] >= time();
    }
}