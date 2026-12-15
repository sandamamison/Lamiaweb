<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AuthService;
use App\Utils\Config;
use App\Utils\CsrfToken;
use App\Utils\DatabaseFactory;
use App\Utils\TokenHelper;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/lamia_auth_' . uniqid('', true) . '.sqlite';
        $config = new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]);
        $this->db = DatabaseFactory::create($config);
        $this->db->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email VARCHAR(255) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                nom VARCHAR(100) NOT NULL,
                prenom VARCHAR(100) NOT NULL,
                role VARCHAR(20) NOT NULL,
                actif BOOLEAN DEFAULT 1,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                password_reset_requested_at INTEGER,
                verified_at DATETIME
            )"
        );
        $this->db->exec(
            'CREATE TABLE tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                token VARCHAR(64) NOT NULL UNIQUE,
                user_id INTEGER,
                expires_at INTEGER NOT NULL,
                purpose VARCHAR(32) NOT NULL DEFAULT \'password_reset\',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testRegistrationHashesPasswordAndAssignsLeastPrivilegeRole(): void
    {
        $session = $this->newSession('register');
        $csrfToken = new CsrfToken($session);
        $previousToken = $csrfToken->token();
        $this->assertTrue($csrfToken->isValid($previousToken));
        $auth = new AuthService($this->db, $session, $csrfToken);

        $this->assertTrue($auth->register('Martin', 'Léa', ' LEA@example.com ', 'motdepasse8'));

        $user = $this->db->runQuery('SELECT * FROM users WHERE email = ?', ['lea@example.com'])
            ->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($user);
        $this->assertNotSame('motdepasse8', $user['password_hash']);
        $this->assertTrue(password_verify('motdepasse8', (string) $user['password_hash']));
        $this->assertSame('utilisateur', $user['role']);
        $this->assertTrue($csrfToken->isValid($previousToken));
        $this->assertNull($auth->user());
        $this->assertSame(0, (int) $user['actif']);

        $userId = $auth->userIdForEmail('lea@example.com');
        $this->assertIsInt($userId);
        $this->assertTrue($auth->verifyEmail($userId));
        $this->assertFalse($auth->verifyEmail($userId));
        $verifiedAt = $this->db->fetchField('SELECT verified_at FROM users WHERE id = ?', [$userId]);
        $this->assertIsString($verifiedAt);
        $this->assertNotSame('', trim($verifiedAt));
        $this->assertTrue($auth->authenticate('lea@example.com', 'motdepasse8'));
        $registeredUser = $auth->user();
        $this->assertIsArray($registeredUser);
        $this->assertSame('utilisateur', $registeredUser['role']);
        $this->assertNotSame($previousToken, $csrfToken->token());
    }

    public function testLoginRejectsInvalidPasswordAndInactiveAccounts(): void
    {
        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['staff@example.com', password_hash('correct-password', PASSWORD_DEFAULT), 'Staff', 'Test', 'gestionnaire', 1]
        );
        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['disabled@example.com', password_hash('correct-password', PASSWORD_DEFAULT), 'Disabled', 'Test', 'utilisateur', 0]
        );

        $session = $this->newSession('login');
        $auth = new AuthService($this->db, $session, new CsrfToken($session));

        $this->assertFalse($auth->authenticate('staff@example.com', 'incorrect-password'));
        $this->assertFalse($auth->authenticate('disabled@example.com', 'correct-password'));
        $this->assertNull($auth->user());
        $this->assertTrue($auth->authenticate(' STAFF@example.com ', 'correct-password'));
        $authenticatedUser = $auth->user();
        $this->assertIsArray($authenticatedUser);
        $this->assertSame('gestionnaire', $authenticatedUser['role']);
    }

    public function testDuplicateRegistrationAndLogout(): void
    {
        $session = $this->newSession('duplicate');
        $csrfToken = new CsrfToken($session);
        $auth = new AuthService($this->db, $session, $csrfToken);

        $this->assertTrue($auth->register('Dupont', 'Camille', 'camille@example.com', 'motdepasse8'));
        $this->assertFalse($auth->register('Dupont', 'Camille', 'CAMILLE@example.com', 'motdepasse8'));

        $userId = $auth->userIdForEmail('camille@example.com');
        $this->assertIsInt($userId);
        $this->assertTrue($auth->verifyEmail($userId));
        $this->assertTrue($auth->authenticate('camille@example.com', 'motdepasse8'));
        $oldToken = $csrfToken->token();
        $auth->logout();

        $this->assertNull($auth->user());
        $this->assertNotSame($oldToken, $csrfToken->token());
    }

    public function testPasswordResetRequiresAnActiveMatchingAccountAndHashesTheNewPassword(): void
    {
        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['reset@example.com', password_hash('old-password', PASSWORD_DEFAULT), 'Reset', 'User', 'utilisateur', 1]
        );
        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['inactive@example.com', password_hash('old-password', PASSWORD_DEFAULT), 'Inactive', 'User', 'utilisateur', 0]
        );

        $session = $this->newSession('password-reset');
        $auth = new AuthService($this->db, $session, new CsrfToken($session));
        $userId = $auth->activeUserIdForEmail(' RESET@example.com ');

        $this->assertIsInt($userId);
        $this->assertNull($auth->activeUserIdForEmail('missing@example.com'));
        $this->assertNull($auth->activeUserIdForEmail('inactive@example.com'));
        $this->assertTrue($auth->resetPassword($userId, 'new-password'));
        $this->assertFalse($auth->resetPassword($userId + 1, 'new-password'));

        $passwordHash = $this->db->fetchField('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        $this->assertIsString($passwordHash);
        $this->assertTrue(password_verify('new-password', $passwordHash));
        $this->assertFalse(password_verify('old-password', $passwordHash));
    }

    public function testPasswordResetRequestsHaveAFiveMinuteCooldownPerAccount(): void
    {
        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['cooldown@example.com', password_hash('old-password', PASSWORD_DEFAULT), 'Cooldown', 'User', 'utilisateur', 1]
        );
        $session = $this->newSession('password-reset-cooldown');
        $auth = new AuthService($this->db, $session, new CsrfToken($session));
        $userId = $auth->activeUserIdForEmail('cooldown@example.com');

        $this->assertIsInt($userId);
        $this->assertSame(0, $auth->claimPasswordResetRequest($userId));
        $this->assertSame(300, $auth->claimPasswordResetRequest($userId));

        $this->db->runQuery(
            'UPDATE users SET password_reset_requested_at = ? WHERE id = ?',
            [time() - 299, $userId]
        );
        $this->assertSame(1, $auth->claimPasswordResetRequest($userId));

        $this->db->runQuery(
            'UPDATE users SET password_reset_requested_at = ? WHERE id = ?',
            [time() - 301, $userId]
        );
        $this->assertSame(0, $auth->claimPasswordResetRequest($userId));
        $this->assertNull($auth->claimPasswordResetRequest($userId + 1));
    }

    public function testResetTokensAreUserBoundExpiringAndInvalidatedAfterReset(): void
    {
        $tokenHelper = new TokenHelper($this->db);
        $token = $tokenHelper->generate(12);

        $this->assertTrue($tokenHelper->verify($token));
        $this->assertSame(12, $tokenHelper->userIdForValidToken($token));

        $expiredToken = $tokenHelper->generate(12, -1);
        $this->assertFalse($tokenHelper->verify($expiredToken));

        $verificationToken = $tokenHelper->generate(12, 600, 'email_verification');
        $this->assertFalse($tokenHelper->verify($verificationToken));
        $this->assertTrue($tokenHelper->verify($verificationToken, 'email_verification'));

        $tokenHelper->invalidateForUser(12);
        $this->assertFalse($tokenHelper->verify($token));
        $this->assertFalse($tokenHelper->verify($expiredToken));
        $this->assertTrue($tokenHelper->verify($verificationToken, 'email_verification'));
        $tokenHelper->invalidateForUser(12, 'email_verification');
        $this->assertFalse($tokenHelper->verify($verificationToken, 'email_verification'));
    }

    public function testRoleChangesRequireAdminAndPreventSelfDemotion(): void
    {
        $session = $this->newSession('roles');
        $csrfToken = new CsrfToken($session);
        $auth = new AuthService($this->db, $session, $csrfToken);
        $this->assertTrue($auth->register('Admin', 'Principal', 'admin@example.com', 'motdepasse8'));
        $adminId = $auth->userIdForEmail('admin@example.com');
        $this->assertIsInt($adminId);
        $this->assertTrue($auth->verifyEmail($adminId));
        $this->assertTrue($auth->authenticate('admin@example.com', 'motdepasse8'));

        $admin = $auth->user();
        $this->assertIsArray($admin);
        $this->assertFalse($auth->updateRole((int) $admin['id'], 'gestionnaire'));
        $this->db->runQuery('UPDATE users SET role = ? WHERE id = ?', ['administrateur', $admin['id']]);
        $authenticatedAdmin = $auth->user();
        $this->assertIsArray($authenticatedAdmin);
        $this->assertSame('administrateur', $authenticatedAdmin['role']);
        $this->assertFalse($auth->updateRole((int) $admin['id'], 'gestionnaire'));

        $this->db->runQuery(
            'INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES (?, ?, ?, ?, ?, ?)',
            ['new@example.com', password_hash('correct-password', PASSWORD_DEFAULT), 'New', 'User', 'utilisateur', 1]
        );
        $targetId = (int) $admin['id'] + 1;
        $this->assertTrue($auth->updateRole($targetId, 'gestionnaire'));
        $this->assertFalse($auth->updateRole((int) $admin['id'] + 1, 'owner'));

        $memberSession = $this->newSession('role-refresh');
        $memberCsrf = new CsrfToken($memberSession);
        $memberAuth = new AuthService($this->db, $memberSession, $memberCsrf);
        $this->assertTrue($memberAuth->authenticate('new@example.com', 'correct-password'));
        $oldToken = $memberCsrf->token();

        $this->assertTrue($auth->updateRole($targetId, 'utilisateur'));
        $updatedMember = $memberAuth->user();
        $this->assertIsArray($updatedMember);
        $this->assertSame('utilisateur', $updatedMember['role']);
        $this->assertNotSame($oldToken, $memberCsrf->token());
    }

    private function newSession(string $id): Session
    {
        return new Session([
            'test_mode' => true,
            'test_session_id' => $id,
            'start_session' => false,
        ]);
    }
}
