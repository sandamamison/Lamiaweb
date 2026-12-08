<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

/**
 * Authentication middleware - checks if user is logged in.
 */
class AuthMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $userId = $this->session->get('user_id');

        if ($userId === null) {
            // User not logged in, redirect to login
            $this->app->redirect('/login');
            return;
        }

        // Store user data in app for use in controllers
        $this->app->set('auth_user_id', $userId);
        $this->app->set('auth_user_role', $this->session->get('user_role'));
    }
}
