<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

/**
 * Role-based access control middleware.
 * Checks if the authenticated user has the required role.
 */
class RoleMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var array<string> */
    private $allowedRoles;

    /**
     * @param Engine<object> $app
     * @param array<string> $allowedRoles Roles that can access the route
     */
    public function __construct(Engine $app, array $allowedRoles = [])
    {
        $this->app = $app;
        $this->allowedRoles = $allowedRoles;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $userRole = $this->app->get('auth_user_role');

        if ($userRole === null) {
            // User not authenticated - should be caught by AuthMiddleware first
            $this->app->halt(401, 'Non authentifié');
            return;
        }

        // Define role hierarchy (higher roles have access to lower roles)
        $roleHierarchy = [
            'visiteur' => 0,
            'utilisateur' => 1,
            'gestionnaire' => 2,
            'administrateur' => 3,
        ];

        $userLevel = $roleHierarchy[$userRole] ?? 0;

        // Check if user has any of the allowed roles or a higher role
        $hasAccess = false;
        foreach ($this->allowedRoles as $allowedRole) {
            $allowedLevel = $roleHierarchy[$allowedRole] ?? 0;
            if ($userLevel >= $allowedLevel) {
                $hasAccess = true;
                break;
            }
        }

        if (!$hasAccess) {
            $this->app->halt(403, 'Accès refusé : rôle insuffisant');
        }
    }
}
