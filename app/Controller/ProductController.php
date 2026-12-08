<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use App\Model\Category;
use flight\database\SimplePdo;
use flight\Engine;

class ProductController
{
    /** @var Engine<object> */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $productModel = new Product($this->db);
        $products = [];

        foreach ($productModel->with('category')->orderByColumn('nom', 'ASC')->findAll() as $product) {
            if ($product instanceof Product) {
                $category = $product->category;
                $products[] = [
                    'id' => $product->id,
                    'nom' => $product->nom,
                    'description' => $product->description,
                    'prix_unitaire' => $product->prix_unitaire,
                    'disponible' => $product->disponible,
                    'category_nom' => $category instanceof Category ? $category->nom : null,
                ];
            }
        }

        $this->app->render('products/index', [
            'products' => $products,
        ]);
    }
}
