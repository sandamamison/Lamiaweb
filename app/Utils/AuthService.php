<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use flight\Session;
use PDO;

class AuthService
{
    private const ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var CsrfToken */
    private $csrfToken;

    public function __construct(SimplePdo $db, Session $session, CsrfToken $csrfToken)
    {
        $this->db = $db;
        $this->session = $session;
        $this->csrfToken = $csrfToken;
    }

    public function register(string $nom, string $prenom, string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        $existingId = $this->db->fetchField('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existingId !== null && $existingId !== false) {
            return false;
        }

        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            [$email, password_hash($password, PASSWORD_DEFAULT), trim($nom), trim($prenom), 'utilisateur', 0]
        );

        return true;
    }

    public function authenticate(string $email, string $password): bool
    {
        $statement = $this->db->runQuery(
            'SELECT id, email, password_hash, nom, prenom, role, actif FROM users WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        );
        /** @var array{id:mixed,email:mixed,password_hash:mixed,nom:mixed,prenom:mixed,role:mixed,actif:mixed}|false $user */
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($user)
            || (int) $user['actif'] !== 1
            || !in_array((string) $user['role'], self::ROLES, true)
            || !password_verify($password, (string) $user['password_hash'])
        ) {
            return false;
        }

        $this->establishSession([
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'nom' => (string) $user['nom'],
            'prenom' => (string) $user['prenom'],
            'role' => (string) $user['role'],
        ]);

        return true;
    }

    public function activeUserIdForEmail(string $email): ?int
    {
        $userId = $this->db->fetchField(
            'SELECT id FROM users WHERE email = ? AND actif = 1 LIMIT 1',
            [strtolower(trim($email))]
        );

        return is_numeric($userId) ? (int) $userId : null;
    }

    public function userIdForEmail(string $email): ?int
    {
        $userId = $this->db->fetchField(
            'SELECT id FROM users WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        );

        return is_numeric($userId) ? (int) $userId : null;
    }

    public function verifyEmail(int $userId): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE users
             SET actif = 1,
                 verified_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND actif = 0',
            [$userId]
        );

        return $statement->rowCount() > 0;
    }

    public function claimPasswordResetRequest(int $userId, int $cooldown = 300): ?int
    {
        $now = time();
        $statement = $this->db->runQuery(
            'UPDATE users
             SET password_reset_requested_at = ?
             WHERE id = ? AND actif = 1
               AND (password_reset_requested_at IS NULL OR password_reset_requested_at <= ?)',
            [$now, $userId, $now - $cooldown]
        );

        if ($statement->rowCount() > 0) {
            return 0;
        }

        $lastRequest = $this->db->fetchField(
            'SELECT password_reset_requested_at FROM users WHERE id = ? AND actif = 1 LIMIT 1',
            [$userId]
        );
        if (!is_numeric($lastRequest)) {
            return null;
        }

        return max(1, (int) $lastRequest + $cooldown - $now);
    }

    public function resetPassword(int $userId, string $password): bool
    {
        if ($this->activeUserIdForId($userId) === null) {
            return false;
        }

        $this->db->runQuery(
            'UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $userId]
        );

        return true;
    }

    /**
     * @return array<string,int|string>|null
     */
    public function user(): ?array
    {
        $user = $this->session->get('user');
        if (!is_array($user)
            || !isset($user['id'])
            || !is_numeric($user['id'])
        ) {
            return null;
        }

        $statement = $this->db->runQuery(
            'SELECT id, email, nom, prenom, role, actif FROM users WHERE id = ? LIMIT 1',
            [(int) $user['id']]
        );
        /** @var array{id:mixed,email:mixed,nom:mixed,prenom:mixed,role:mixed,actif:mixed}|false $currentUser */
        $currentUser = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($currentUser)
            || (int) $currentUser['actif'] !== 1
            || !in_array((string) $currentUser['role'], self::ROLES, true)
        ) {
            $this->session->delete('user');
            $this->session->regenerate(true);
            $this->csrfToken->rotate();
            return null;
        }

        $currentUser = [
            'id' => (int) $currentUser['id'],
            'email' => (string) $currentUser['email'],
            'nom' => (string) $currentUser['nom'],
            'prenom' => (string) $currentUser['prenom'],
            'role' => (string) $currentUser['role'],
        ];
        if (($user['role'] ?? null) !== $currentUser['role']) {
            $this->session->regenerate(true);
            $this->csrfToken->rotate();
        }
        $this->session->set('user', $currentUser);

        return $currentUser;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function users(): array
    {
        $statement = $this->db->runQuery('SELECT id, email, nom, prenom, role, actif FROM users ORDER BY id');
        /** @var array<int,array<string,mixed>> $users */
        $users = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $users;
    }

    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, self::ROLES, true)) {
            return false;
        }

        $actor = $this->user();
        if ($actor === null || $actor['role'] !== 'administrateur') {
            return false;
        }

        $statement = $this->db->runQuery(
            'SELECT role FROM users WHERE id = ? LIMIT 1',
            [$id]
        );
        /** @var array{role:mixed}|false $target */
        $target = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($target)) {
            return false;
        }

        $isSelf = (int) $actor['id'] === $id;
        if ($isSelf && $role !== 'administrateur') {
            return false;
        }

        $this->db->runQuery('UPDATE users SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$role, $id]);
        return true;
    }

    public function logout(): void
    {
        $this->session->delete('user');
        $this->session->regenerate(true);
        $this->csrfToken->rotate();
    }

    /**
     * @param array<string,int|string> $user
     */
    private function establishSession(array $user): void
    {
        $this->session->regenerate(true);
        $this->csrfToken->rotate();
        $this->session->set('user', $user);
    }

    private function activeUserIdForId(int $userId): ?int
    {
        $activeUserId = $this->db->fetchField(
            'SELECT id FROM users WHERE id = ? AND actif = 1 LIMIT 1',
            [$userId]
        );

        return is_numeric($activeUserId) ? (int) $activeUserId : null;
    }
}
