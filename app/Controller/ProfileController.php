<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuthService;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Profil utilisateur : modification du nom/e-mail et du mot de passe.
 * Le rôle n'est jamais modifiable depuis ce contrôleur.
 */
class ProfileController
{
    /** @var Engine<object> */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var AuthService */
    private $auth;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, SimplePdo $db, AuthService $auth)
    {
        $this->app = $app;
        $this->db = $db;
        $this->auth = $auth;
    }

    public function show(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('profile/show', [
            'user' => $user,
            'errors' => [],
            'passwordErrors' => [],
        ]);
    }

    public function update(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $email = strtolower(trim((string) ($data->email ?? '')));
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

        // Vérifier que l'email n'est pas déjà pris par un autre compte
        if ($errors === []) {
            $existingId = $this->db->fetchField(
                'SELECT id FROM users WHERE email = ? AND id != ?',
                [$email, $user['id']]
            );
            if ($existingId !== null && $existingId !== false) {
                $errors[] = 'Cette adresse email est déjà utilisée par un autre compte.';
            }
        }

        if ($errors !== []) {
            $this->app->render('profile/show', [
                'user' => array_merge($user, ['nom' => $nom, 'prenom' => $prenom, 'email' => $email]),
                'errors' => $errors,
                'passwordErrors' => [],
            ]);
            return;
        }

        // Mise à jour sans toucher au rôle
        $this->db->runQuery(
            'UPDATE users SET nom = ?, prenom = ?, email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$nom, $prenom, $email, $user['id']]
        );

        // Rafraîchir la session avec les nouvelles infos
        $user['nom'] = $nom;
        $user['prenom'] = $prenom;
        $user['email'] = $email;

        $this->app->render('profile/show', [
            'user' => $user,
            'errors' => [],
            'passwordErrors' => [],
            'success' => 'Profil mis à jour.',
        ]);
    }

    public function updatePassword(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $current = (string) ($data->current_password ?? '');
        $new = (string) ($data->new_password ?? '');
        $confirmation = (string) ($data->new_password_confirmation ?? '');
        $errors = [];

        // Vérifier l'ancien mot de passe
        $hash = $this->db->fetchField('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!is_string($hash) || !password_verify($current, $hash)) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($new) < 8 || strlen($new) > 72) {
            $errors[] = 'Le nouveau mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($new !== $confirmation) {
            $errors[] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($errors !== []) {
            $this->app->render('profile/show', [
                'user' => $user,
                'errors' => [],
                'passwordErrors' => $errors,
            ]);
            return;
        }

        $this->db->runQuery(
            'UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [password_hash($new, PASSWORD_DEFAULT), $user['id']]
        );

        $this->app->render('profile/show', [
            'user' => $user,
            'errors' => [],
            'passwordErrors' => [],
            'passwordSuccess' => 'Mot de passe modifié.',
        ]);
    }
}
