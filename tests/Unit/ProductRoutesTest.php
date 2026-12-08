<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Utils\Config;
use flight\net\Router;
use PHPUnit\Framework\TestCase;

class ProductRoutesTest extends TestCase
{
    public function testProductListingAndDetailsRequireAuthentication(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $listingFound = false;
        $detailFound = false;
        foreach ($router->getRoutes() as $route) {
            if ($route->pattern === '/products' && in_array('GET', $route->methods, true)) {
                $listingFound = true;
                $this->assertContains(AuthMiddleware::class, $route->middleware);
                $this->assertContains(CsrfMiddleware::class, $route->middleware);
            }
            if ($route->pattern === '/products/@id:[0-9]+' && in_array('GET', $route->methods, true)) {
                $detailFound = true;
                $this->assertContains(AuthMiddleware::class, $route->middleware);
                $this->assertContains(CsrfMiddleware::class, $route->middleware);
            }
        }

        $this->assertTrue($listingFound, 'Authenticated GET /products route was not registered.');
        $this->assertTrue($detailFound, 'Authenticated GET /products/{id} route was not registered.');
    }

    public function testProductCreationRequiresManagerRoleAndCsrfOnPost(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $getFound = false;
        $postFound = false;
        foreach ($router->getRoutes() as $route) {
            if ($route->pattern === '/products/create' && in_array('GET', $route->methods, true)) {
                $getFound = true;
                $this->assertContains(AuthMiddleware::class, $route->middleware);
                $this->assertContains(GestionnaireMiddleware::class, $route->middleware);
            }
            if ($route->pattern === '/products' && in_array('POST', $route->methods, true)) {
                $postFound = true;
                $this->assertContains(AuthMiddleware::class, $route->middleware);
                $this->assertContains(GestionnaireMiddleware::class, $route->middleware);
                $this->assertContains(CsrfMiddleware::class, $route->middleware);
            }
        }

        $this->assertTrue($getFound, 'GET /products/create route is not registered.');
        $this->assertTrue($postFound, 'POST /products route is not registered.');
    }
}
