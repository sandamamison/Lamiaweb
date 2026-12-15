<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuthService;
use App\Utils\Config;
use App\Utils\TokenHelper;
use flight\Engine;

class AuthController
{
    /** @var Engine<object> */
    private $app;

    /** @var AuthService */
    private $auth;

    /** @var TokenHelper */
    private $tokenHelper;

    /** @var Config */
    private $config;

    /**
     * @param Engine<object> $app
     * @param AuthService $auth
     * @param TokenHelper $tokenHelper
     * @param Config $config
     */
    public function __construct(Engine $app, AuthService $auth, TokenHelper $tokenHelper, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->tokenHelper = $tokenHelper;
        $this->config = $config;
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

        $userId = $this->auth->userIdForEmail($email);
        if ($userId === null) {
            throw new \RuntimeException('Le compte inscrit est introuvable après sa création.');
        }

        $token = $this->tokenHelper->generate($userId, 86400, 'email_verification');
        $verifyUrl = $this->config->baseUrl() . "verify-email/{$token}";
        $this->tokenHelper->simulateMail(
            $email,
            'Veuillez vérifier votre adresse email',
            "Merci de votre inscription.\nCliquez sur ce lien pour vérifier votre email :\n{$verifyUrl}",
            __DIR__ . '/../../app/log'
        );

        $this->app->render('auth/register', [
            'success' => 'Inscription créée. Utilisez le lien envoyé pour vérifier votre adresse avant de vous connecter.',
            'debug_verify_url' => $this->config->isDebug() ? $verifyUrl : null,
            'email' => $email,
        ]);
    }

    public function verifyEmail(string $token): void
    {
        $userId = $this->tokenHelper->userIdForValidToken($token, 'email_verification');
        if ($userId === null || !$this->auth->verifyEmail($userId)) {
            $this->app->render('auth/email-verification', [
                'error' => 'Ce lien de vérification est invalide, expiré ou déjà utilisé.',
            ]);
            return;
        }

        $this->tokenHelper->invalidateForUser($userId, 'email_verification');
        $this->app->render('auth/email-verification', ['success' => true]);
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

    public function showForgotPassword(): void
    {
        if ($this->auth->user() !== null) {
            $this->app->redirect('/customers');
            return;
        }

        $this->app->render('auth/forgot');
    }

    public function sendreset(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        if (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->renderForgot(['Veuillez saisir une adresse email valide.'], $email);
            return;
        }

        $userId = $this->auth->activeUserIdForEmail($email);
        if ($userId === null) {
            $this->renderForgot(['Aucun compte actif ne correspond à cette adresse email.'], $email);
            return;
        }

        $cooldown = $this->auth->claimPasswordResetRequest($userId);
        if ($cooldown === null) {
            $this->renderForgot(['Le compte associé à cette adresse n’est plus actif.'], $email);
            return;
        }
        if ($cooldown > 0) {
            $minutes = (int) ceil($cooldown / 60);
            $this->renderForgot([
                "Une demande récente existe déjà. Veuillez réessayer dans {$minutes} minute(s).",
            ], $email);
            return;
        }

        $token = $this->tokenHelper->generate($userId, 600);
        $resetUrl = $this->config->baseUrl() . "reset/{$token}";
        $logFile = __DIR__ . '/../../app/log/mail_simulated.log';
        if (file_put_contents(
            $logFile,
            date('Y-m-d H:i:s') . " Password reset link generated.\n",
            FILE_APPEND
        ) === false) {
            throw new \RuntimeException('Impossible d’enregistrer le lien de réinitialisation simulé.');
        }

        $this->app->render('auth/forgot', [
            'success' => 'Un lien de réinitialisation a été préparé pour cette adresse.',
            'reset_url' => $this->config->isDebug() ? $resetUrl : null,
            'email' => $email,
        ]);
    }

    public function showResetPassword(string $token): void
    {
        if (!$this->tokenHelper->verify($token)) {
            $this->renderForgot(['Ce lien de réinitialisation est invalide ou expiré.']);
            return;
        }

        $this->app->render('auth/reset', ['token' => $token]);
    }

    public function resetPassword(string $token): void
    {
        $userId = $this->tokenHelper->userIdForValidToken($token);
        if ($userId === null) {
            $this->renderForgot(['Ce lien de réinitialisation est invalide ou expiré.']);
            return;
        }

        $data = $this->app->request()->data;
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');
        $errors = [];
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->app->render('auth/reset', [
                'errors' => $errors,
                'token' => $token,
            ]);
            return;
        }

        if (!$this->auth->resetPassword($userId, $password)) {
            $this->renderForgot(['Le compte associé à ce lien n’est plus actif.']);
            return;
        }

        $this->tokenHelper->invalidateForUser($userId);
        $this->app->render('auth/reset', ['success' => true]);
    }

    /**
     * @param array<int,string> $errors
     */
    private function renderForgot(array $errors, string $email = ''): void
    {
        $this->app->render('auth/forgot', [
            'errors' => $errors,
            'email' => $email,
        ]);
    }

    public function resendVerification()
    {
        // Récupérer l'utilisateur connecté (ou via l'email du formulaire)
        $user = $this->session->get('user');
        if (!$user) {
            Flight::halt(401, 'Vous devez être connecté');
        }

        // Vérifier si l'email n'est pas déjà vérifié
        if ($user['email_verified'] ?? false) {
            Flight::redirect('/login?already_verified=1');
        }

        // Supprimer les anciens jetons de vérification pour cet utilisateur (optionnel mais recommandé)
         $this->tokenHelper->deleteByUser($user['id'], 'email_verify');

        // Générer un nouveau jeton (expiration 24h)
        $token = $this->tokenHelper->generate(86400);
        $verifyUrl = $this->config->baseUrl() . "verify-email/{$token}";

        // Simuler l'envoi
        $this->tokenHelper->simulateMail(
            $user['email'],
            'Veuillez vérifier votre adresse email',
            "Cliquez sur ce lien pour vérifier votre email :\n{$verifyUrl}",
            __DIR__ . '/../../app/log'
        );

        if ($this->config->isDebug()) {
            Flight::json([
                'message' => 'Email de vérification renvoyé (simulé)',
                'debug_verify_url' => $verifyUrl
            ]);
        } else {
            Flight::redirect('/login?verification_resent=1');
        }
    }
}
