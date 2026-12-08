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
}
