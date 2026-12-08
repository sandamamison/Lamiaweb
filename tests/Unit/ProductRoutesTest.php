<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Utils\Config;
use flight\net\Router;
use PHPUnit\Framework\TestCase;

class ProductRoutesTest extends TestCase
{
    public function testProductListingRequiresAuthentication(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        foreach ($router->getRoutes() as $route) {
            if ($route->pattern === '/products' && in_array('GET', $route->methods, true)) {
                $this->assertContains(AuthMiddleware::class, $route->middleware);
                $this->assertContains(CsrfMiddleware::class, $route->middleware);
                return;
            }
        }

        $this->fail('Authenticated GET /products route was not registered.');
    }
}
