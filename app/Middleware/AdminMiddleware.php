<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\AuthService;
use flight\Engine;

class AdminMiddleware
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
            $this->app->redirect('/login');
            return;
        }

        if ($user['role'] !== 'administrateur') {
            $this->app->halt(403, 'Accès interdit');
        }
    }
}
