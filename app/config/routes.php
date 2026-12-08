<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\CustomerController;
use App\Controller\AuthController;
use App\Controller\UserController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Customers CRUD
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/register', [AuthController::class, 'showRegister']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);

        $router->group('/users', function (Router $router) {
            $router->get('', [UserController::class, 'index']);
            $router->post('/@id:[0-9]+/role', [UserController::class, 'updateRole']);
        }, [AuthMiddleware::class, AdminMiddleware::class]);

        $router->group('/customers', function (Router $router) {
            $router->get('', [CustomerController::class, 'index']);
            $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);

            $router->group('', function (Router $router) {
                $router->get('/create', [CustomerController::class, 'create']);
                $router->post('', [CustomerController::class, 'store']);
                $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
                $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
                $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
                $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
            }, [ManagerMiddleware::class]);
        }, [AuthMiddleware::class]);
    }

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->group('/posts', function (Router $router) {
            $router->get('', [PostController::class, 'index']);
            $router->get('/@id:[0-9]+', [PostController::class, 'show']);
        }, [AuthMiddleware::class]);

        $router->group('/api/posts', function (Router $router) {
            $router->get('', [PostController::class, 'apiIndex']);
            $router->get('/@id:[0-9]+', [PostController::class, 'apiShow']);
        }, [AuthMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
