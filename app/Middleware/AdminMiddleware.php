<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Admin-only middleware - only administrators can access.
 */
class AdminMiddleware extends RoleMiddleware
{
    public function __construct(\flight\Engine $app)
    {
        parent::__construct($app, ['administrateur']);
    }
}
