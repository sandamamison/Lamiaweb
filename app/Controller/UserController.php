<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuthService;
use flight\Engine;

class UserController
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

    public function index(): void
    {
        $this->app->render('users/index', [
            'users' => $this->auth->users(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function updateRole($id): void
    {
        $data = $this->app->request()->data;
        $role = (string) ($data->role ?? '');

        if (!$this->auth->updateRole((int) $id, $role)) {
            $this->app->render('users/index', [
                'users' => $this->auth->users(),
                'errors' => ['Rôle invalide, compte introuvable ou modification de votre propre rôle administrateur.'],
            ]);
            return;
        }

        $this->app->redirect('/users');
    }
}
