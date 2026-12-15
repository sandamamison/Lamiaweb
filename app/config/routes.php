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
use App\Controller\ProductController;
use App\Controller\OrderController;
use App\Controller\DashboardController;
use App\Controller\ProfileController;
use App\Controller\UserController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\AdminMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Utils\TokenHelper;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Customers CRUD - Protected by AuthMiddleware (require login)
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/register', [AuthController::class, 'showRegister']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/verify-email/@token:[a-f0-9]{64}', [AuthController::class, 'verifyEmail']);
        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/forgot', [AuthController::class, 'showForgotPassword']);
        $router->post('/forgot', [AuthController::class, 'sendreset']);
        $router->get('/reset/@token:[a-f0-9]{64}', [AuthController::class, 'showResetPassword']);
        $router->post('/reset/@token:[a-f0-9]{64}', [AuthController::class, 'resetPassword']);
        $router->post('/resend-verification', [AuthController::class, 'resendVerification']);


        $router->get('/products', [ProductController::class, 'index'], false, 'products')
            ->addMiddleware(AuthMiddleware::class);
        $router->get('/products/@id:[0-9]+', [ProductController::class, 'show'], false, 'product')
            ->addMiddleware(AuthMiddleware::class);
        $router->get('/products/create', [ProductController::class, 'create'])
            ->addMiddleware(AuthMiddleware::class)
            ->addMiddleware(GestionnaireMiddleware::class);
        $router->post('/products', [ProductController::class, 'store'])
            ->addMiddleware(AuthMiddleware::class)
            ->addMiddleware(GestionnaireMiddleware::class);
        $router->get('/products/@id:[0-9]+/edit', [ProductController::class, 'edit'])
            ->addMiddleware(AuthMiddleware::class)
            ->addMiddleware(GestionnaireMiddleware::class);
        $router->post('/products/@id:[0-9]+', [ProductController::class, 'update'])
            ->addMiddleware(AuthMiddleware::class)
            ->addMiddleware(GestionnaireMiddleware::class);

        $router->group('/customers', function (Router $router) {
            $router->get('/', [CustomerController::class, 'index']);
            $router->get('/create', [CustomerController::class, 'create']);
            $router->post('/', [CustomerController::class, 'store']);
            $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
            $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
            $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
            $router->get('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
            $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
            $router->post('/@id:[0-9]+/destroy', [CustomerController::class, 'destroy'])
                ->addMiddleware(AdminMiddleware::class);
        }, [AuthMiddleware::class]);

        // Orders
        $router->group('/orders', function (Router $router) {
            $router->get('/', [OrderController::class, 'index']);
            $router->get('/create', [OrderController::class, 'create']);
            $router->post('/', [OrderController::class, 'store']);
            $router->get('/@id:[0-9]+', [OrderController::class, 'show']);
            $router->post('/@id:[0-9]+/status', [OrderController::class, 'updateStatus']);
        }, [AuthMiddleware::class]);

        // Dashboard (gestionnaire et admin)
        $router->get('/dashboard', [DashboardController::class, 'index'])
            ->addMiddleware(AuthMiddleware::class)
            ->addMiddleware(GestionnaireMiddleware::class);

        // Profile
        $router->get('/profile', [ProfileController::class, 'show'])
            ->addMiddleware(AuthMiddleware::class);
        $router->post('/profile', [ProfileController::class, 'update'])
            ->addMiddleware(AuthMiddleware::class);
        $router->post('/profile/password', [ProfileController::class, 'updatePassword'])
            ->addMiddleware(AuthMiddleware::class);
    }

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
