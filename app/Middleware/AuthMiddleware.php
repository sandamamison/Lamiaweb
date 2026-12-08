<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\AuthService;
use flight\Engine;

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
        if ($this->auth->user() === null) {
            $this->app->redirect('/login');
            return;
        }
    }
}
