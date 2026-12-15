<?php

namespace App\Utils;

use flight\database\SimplePdo;

class TokenHelper
{
    public function __construct(private SimplePdo $db)
    {
    }

    public function generate(int $userId, int $expires = 600, string $purpose = 'password_reset'): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            'INSERT INTO tokens (token, user_id, expires_at, purpose) VALUES (?, ?, ?, ?)',
            [$token, $userId, time() + $expires, $purpose]
        );
        return $token;
    }

    public function verify(string $token, string $purpose = 'password_reset'): bool
    {
        return $this->userIdForValidToken($token, $purpose) !== null;
    }

    public function userIdForValidToken(string $token, string $purpose = 'password_reset'): ?int
    {
        $userId = $this->db->fetchField(
            'SELECT user_id FROM tokens WHERE token = ? AND expires_at >= ? AND purpose = ?',
            [$token, time(), $purpose]
        );

        return is_numeric($userId) ? (int) $userId : null;
    }

    public function invalidateForUser(int $userId, string $purpose = 'password_reset'): void
    {
        $this->db->runQuery('DELETE FROM tokens WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    }

    public function simulateMail(string $to, string $subject, string $body, string $logDir): void
    {
        $line = sprintf(
            "[%s] To: %s | Subject: %s\n%s\n---\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body
        );

        if (!is_dir($logDir) && !mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            throw new \RuntimeException('Impossible de créer le répertoire des courriels simulés.');
        }

        if (file_put_contents(
            rtrim($logDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'mail_simulated.log',
            $line,
            FILE_APPEND
        ) === false) {
            throw new \RuntimeException('Impossible d’écrire le courriel simulé.');
        }
    }
}
