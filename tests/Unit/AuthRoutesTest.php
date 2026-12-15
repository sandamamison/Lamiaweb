<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Utils\Config;
use flight\net\Router;
use PHPUnit\Framework\TestCase;

class AuthRoutesTest extends TestCase
{
    /** @var Router */
    private $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $config = new Config([
            'database' => [
                'driver' => 'sqlite',
            ],
        ]);
        $router = $this->router;
        require dirname(__DIR__, 2) . '/app/config/routes.php';
    }

    public function testAuthRoutesIncludeCsrfProtection(): void
    {
        $registerRoute = $this->findRoute('/register', 'POST');
        $loginRoute = $this->findRoute('/login', 'POST');
        $logoutRoute = $this->findRoute('/logout', 'POST');
        $forgotRoute = $this->findRoute('/forgot', 'POST');

        foreach ([$registerRoute, $loginRoute, $logoutRoute, $forgotRoute] as $route) {
            $this->assertContains(CsrfMiddleware::class, $route->middleware);
        }
    }

    public function testEmailVerificationRouteUsesAuthController(): void
    {
        $this->assertSame(
            [AuthController::class, 'verifyEmail'],
            $this->findRoute('/verify-email/@token:[a-f0-9]{64}', 'GET')->callback
        );
    }

    public function testPasswordResetHasGetAndPostRoutes(): void
    {
        $this->assertSame(
            [AuthController::class, 'showResetPassword'],
            $this->findRoute('/reset/@token:[a-f0-9]{64}', 'GET')->callback
        );
        $this->assertSame(
            [AuthController::class, 'resetPassword'],
            $this->findRoute('/reset/@token:[a-f0-9]{64}', 'POST')->callback
        );
        $this->assertContains(
            CsrfMiddleware::class,
            $this->findRoute('/reset/@token:[a-f0-9]{64}', 'POST')->middleware
        );
    }

    public function testProtectedRoutesHaveTheRequiredRoleMiddleware(): void
    {
        $customerList = $this->findRoute('/customers', 'GET');
        $customerCreate = $this->findRoute('/customers/create', 'GET');
        $accountList = $this->findRoute('/users', 'GET');

        $this->assertContains(AuthMiddleware::class, $customerList->middleware);
        $this->assertContains(AuthMiddleware::class, $customerCreate->middleware);
        $this->assertContains(ManagerMiddleware::class, $customerCreate->middleware);
        $this->assertContains(AuthMiddleware::class, $accountList->middleware);
        $this->assertContains(AdminMiddleware::class, $accountList->middleware);
    }

    private function findRoute(string $pattern, string $method): \flight\net\Route
    {
        foreach ($this->router->getRoutes() as $route) {
            if ($route->pattern === $pattern && in_array($method, $route->methods, true)) {
                return $route;
            }
        }

        throw new \RuntimeException('Route not found: ' . $method . ' ' . $pattern);
    }
}
