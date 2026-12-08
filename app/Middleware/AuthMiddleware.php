<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use App\Utils\AuthService;

/**
 * Authentication middleware - checks if user is logged in.
 */
class AuthMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var AuthService */
    private $auth;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, AuthService $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            // User not logged in, redirect to login
            $this->app->redirect('/login');
            return;
        }

        // Store user data in app for use in controllers
        $this->app->set('auth_user_id', $user['id']);
        $this->app->set('auth_user_role', $user['role']);
    }
}
