<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProductController;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class ProductControllerTest extends TestCase
{
    public function testIndexRendersProductsWithTheirCategories(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            description TEXT,
            created_at TEXT
        )');
        $db->exec('CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            description TEXT,
            prix_unitaire DECIMAL(5,2) NOT NULL,
            categorie_id INTEGER,
            disponible BOOLEAN DEFAULT 1,
            stock INTEGER NOT NULL DEFAULT 0,
            created_at TEXT,
            updated_at TEXT,
            FOREIGN KEY (categorie_id) REFERENCES categories(id)
        )');
        $db->exec("INSERT INTO categories (nom) VALUES ('Gelato')");
        $db->exec("INSERT INTO products (nom, prix_unitaire, categorie_id) VALUES ('Pistache', 3.00, 1)");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'products/index',
                $this->callback(static function (array $data): bool {
                    if (!isset($data['products']) || count($data['products']) !== 1) {
                        return false;
                    }

                    $product = $data['products'][0];
                    return $product['nom'] === 'Pistache'
                        && $product['category_nom'] === 'Gelato';
                })
            );

        $controller = new ProductController($app, $db);
        $controller->index();
    }

    public function testShowRendersProductSelectedByGetRouteId(): void
    {
        $db = $this->newProductDatabase();
        $db->exec("INSERT INTO categories (nom) VALUES ('Sorbets')");
        $db->exec("INSERT INTO products (nom, description, prix_unitaire, categorie_id, disponible, stock) VALUES ('Citron', 'Sorbet citron', 2.50, 1, 1, 8)");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'products/show',
                $this->callback(static function (array $data): bool {
                    return isset($data['product'])
                        && $data['product']['id'] === 1
                        && $data['product']['nom'] === 'Citron'
                        && $data['product']['category_nom'] === 'Sorbets'
                        && (int) $data['product']['stock'] === 8;
                })
            );
        $app->expects($this->never())->method('halt');

        (new ProductController($app, $db))->show('1');
    }

    public function testShowReturns404WhenProductDoesNotExist(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();
        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Produit non trouvé');

        (new ProductController($app, $this->newProductDatabase()))->show('999');
    }

    public function testCreateRendersAvailableCategories(): void
    {
        $db = $this->newProductDatabase();
        $db->exec("INSERT INTO categories (nom) VALUES ('Sorbets'), ('Gelato')");
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'products/create',
                $this->callback(static function (array $data): bool {
                    return isset($data['categories'])
                        && count($data['categories']) === 2
                        && $data['categories'][0]['nom'] === 'Gelato'
                        && $data['errors'] === [];
                })
            );

        (new ProductController($app, $db))->create();
    }

    public function testStoreCreatesProductWithSubmittedCategoryAndStock(): void
    {
        $db = $this->newProductDatabase();
        $db->exec("INSERT INTO categories (nom) VALUES ('Gelato')");
        $request = (object) [
            'data' => (object) [
                'nom' => 'Pistache',
                'description' => 'Pistaches de Sicile',
                'prix_unitaire' => '3.50',
                'categorie_id' => '1',
                'stock' => '12',
                'disponible' => '1',
            ],
        ];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/products');
        $app->expects($this->never())->method('render');

        (new ProductController($app, $db))->store();

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM products'));
        $this->assertSame('Pistache', $db->fetchField('SELECT nom FROM products'));
        $this->assertSame(1, (int) $db->fetchField('SELECT categorie_id FROM products'));
        $this->assertSame(12, (int) $db->fetchField('SELECT stock FROM products'));
        $this->assertSame(1, (int) $db->fetchField('SELECT disponible FROM products'));
    }

    public function testStoreShowsErrorsForInvalidPriceStockAndCategory(): void
    {
        $db = $this->newProductDatabase();
        $request = (object) [
            'data' => (object) [
                'nom' => 'Pistache',
                'description' => '',
                'prix_unitaire' => '1000',
                'categorie_id' => '99',
                'stock' => '-1',
            ],
        ];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with(
                'products/create',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors'])
                        && count($data['errors']) === 3
                        && $data['data']['nom'] === 'Pistache';
                })
            );

        (new ProductController($app, $db))->store();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM products'));
    }

    private function newProductDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            description TEXT,
            created_at TEXT
        )');
        $db->exec('CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL,
            description TEXT,
            prix_unitaire DECIMAL(5,2) NOT NULL,
            categorie_id INTEGER,
            disponible BOOLEAN DEFAULT 1,
            stock INTEGER NOT NULL DEFAULT 0,
            created_at TEXT,
            updated_at TEXT,
            FOREIGN KEY (categorie_id) REFERENCES categories(id)
        )');

        return $db;
    }
}
