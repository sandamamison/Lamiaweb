<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Gestionnaire and Admin middleware - managers and admins can access.
 */
class GestionnaireMiddleware extends RoleMiddleware
{
    public function __construct(\flight\Engine $app)
    {
        parent::__construct($app, ['gestionnaire', 'administrateur']);
    }
}
