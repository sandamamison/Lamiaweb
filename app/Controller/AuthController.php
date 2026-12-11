<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuthService;
use flight\Engine;
use App\Utils\TokenHelper;

class AuthController
{
    /** @var Engine<object> */
    private $app;

    /** @var AuthService */
    private $auth;

    /**
     * @param Engine<object> $app
     * @param AuthService $auth
     * @param TokenHelper $tokenHelper
     */
    public function __construct(Engine $app, AuthService $auth, TokenHelper $tokenHelper)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->tokenHelper = $tokenHelper;
    }

    public function showRegister(): void
    {
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $this->app->render('auth/register');
    }

    public function register(): void
    {
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $data = $this->app->request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $email = strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');
        $errors = [];

        if ($nom === '' || strlen($nom) > 100) {
            $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if ($prenom === '' || strlen($prenom) > 100) {
            $errors[] = 'Le prénom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Veuillez saisir une adresse email valide.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->renderRegister($errors, $nom, $prenom, $email);
            return;
        }

        if (!$this->auth->register($nom, $prenom, $email, $password)) {
            $this->renderRegister(['Cette adresse email est déjà utilisée.'], $nom, $prenom, $email);
            return;
        }

        $this->app->redirect('/customers');
    }

    public function showLogin(): void
    {
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $this->app->render('auth/login');
    }

    public function login(): void
    {
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $data = $this->app->request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');

        if ($this->auth->authenticate($email, $password)) {
            $this->app->redirect('/customers');
            return;
        }

        $this->app->render('auth/login', [
            'errors' => ['Email ou mot de passe invalide.'],
            'email' => $email,
        ]);
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->app->redirect('/login');
    }

    /**
     * @param array<int,string> $errors
     */
    private function renderRegister(array $errors, string $nom, string $prenom, string $email): void
    {
        $this->app->render('auth/register', [
            'errors' => $errors,
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
        ]);
    }

    public function showForgotPassword(){
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $this->app->render('auth/forgot');
    }

    public function sendreset(){
        $token = $this->tokenHelper->generate(3600);
    }
}
