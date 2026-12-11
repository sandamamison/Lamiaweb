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

    public function create(): void
    {
        $this->renderCreateForm([], []);
    }

    public function store(): void
    {
        $requestData = $this->app->request()->data;
        $data = [
            'nom' => trim((string) ($requestData->nom ?? '')),
            'description' => trim((string) ($requestData->description ?? '')),
            'prix_unitaire' => trim((string) ($requestData->prix_unitaire ?? '')),
            'categorie_id' => trim((string) ($requestData->categorie_id ?? '')),
            'stock' => trim((string) ($requestData->stock ?? '')),
            'disponible' => !empty($requestData->disponible),
        ];
        $errors = [];

        if ($data['nom'] === '' || strlen($data['nom']) > 100) {
            $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($data['description']) > 5000) {
            $errors[] = 'La description ne doit pas dépasser 5000 caractères.';
        }
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $data['prix_unitaire'])
            || (float) $data['prix_unitaire'] <= 0
            || (float) $data['prix_unitaire'] > 999.99
        ) {
            $errors[] = 'Le prix doit être compris entre 0,01 € et 999,99 € avec deux décimales maximum.';
        }
        if ($data['categorie_id'] !== '' && (!ctype_digit($data['categorie_id']) || (int) $data['categorie_id'] < 1)) {
            $errors[] = 'La catégorie sélectionnée est invalide.';
        }
        $stock = filter_var($data['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors[] = 'Le stock doit être un nombre entier positif ou nul.';
        }

        if ($data['categorie_id'] !== '' && ctype_digit($data['categorie_id'])) {
            $category = new Category($this->db);
            $category->find((int) $data['categorie_id']);
            if (!$category->isHydrated()) {
                $errors[] = 'La catégorie sélectionnée n’existe pas.';
            }
        }

        if ($errors !== []) {
            $this->renderCreateForm($errors, $data);
            return;
        }

        $product = new Product($this->db);
        $product->nom = $data['nom'];
        $product->description = $data['description'] !== '' ? $data['description'] : null;
        $product->prix_unitaire = (float) $data['prix_unitaire'];
        $product->categorie_id = $data['categorie_id'] !== '' ? (int) $data['categorie_id'] : null;
        $product->stock = $stock;
        $product->disponible = $data['disponible'] ? 1 : 0;
        $product->insert();

        $this->app->redirect('/products');
    }

    /**
     * Show product details using the ID from the GET route parameter.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $id = (string) $id;
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $product = new Product($this->db);
        $product->with('category')->find((int) $id);
        if (!$product->isHydrated()) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $category = $product->category;
        $this->app->render('products/show', [
            'product' => [
                'id' => $product->id,
                'nom' => $product->nom,
                'description' => $product->description,
                'prix_unitaire' => $product->prix_unitaire,
                'disponible' => $product->disponible,
                'stock' => $product->stock,
                'category_nom' => $category instanceof Category ? $category->nom : null,
                'created_at' => $product->created_at,
                'updated_at' => $product->updated_at,
            ],
        ]);
    }

    /**
     * @param array<int,string> $errors
     * @param array<string,mixed> $data
     */
    private function renderCreateForm(array $errors, array $data): void
    {
        $categoryModel = new Category($this->db);
        $categories = [];
        foreach ($categoryModel->orderByColumn('nom', 'ASC')->findAll() as $category) {
            if ($category instanceof Category) {
                $categories[] = [
                    'id' => $category->id,
                    'nom' => $category->nom,
                ];
            }
        }

        $this->app->render('products/create', [
            'categories' => $categories,
            'errors' => $errors,
            'data' => $data,
        ]);
    }

    /**
     * Show edit form for a product.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        $id = (string) $id;
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $product = new Product($this->db);
        $product->find((int) $id);
        if (!$product->isHydrated()) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $categoryModel = new Category($this->db);
        $categories = [];
        foreach ($categoryModel->orderByColumn('nom', 'ASC')->findAll() as $category) {
            if ($category instanceof Category) {
                $categories[] = [
                    'id' => $category->id,
                    'nom' => $category->nom,
                ];
            }
        }

        $this->app->render('products/edit', [
            'product' => [
                'id' => $product->id,
                'nom' => $product->nom,
                'description' => $product->description,
                'prix_unitaire' => $product->prix_unitaire,
                'categorie_id' => $product->categorie_id,
                'stock' => $product->stock,
                'disponible' => $product->disponible,
            ],
            'categories' => $categories,
            'errors' => [],
        ]);
    }

    /**
     * Update a product.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        $id = (string) $id;
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $product = new Product($this->db);
        $product->find((int) $id);
        if (!$product->isHydrated()) {
            $this->app->halt(404, 'Produit non trouvé');
            return;
        }

        $requestData = $this->app->request()->data;
        $data = [
            'nom' => trim((string) ($requestData->nom ?? '')),
            'description' => trim((string) ($requestData->description ?? '')),
            'prix_unitaire' => trim((string) ($requestData->prix_unitaire ?? '')),
            'categorie_id' => trim((string) ($requestData->categorie_id ?? '')),
            'stock' => trim((string) ($requestData->stock ?? '')),
            'disponible' => !empty($requestData->disponible),
        ];
        $errors = [];

        if ($data['nom'] === '' || strlen($data['nom']) > 100) {
            $errors[] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($data['description']) > 5000) {
            $errors[] = 'La description ne doit pas dépasser 5000 caractères.';
        }
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $data['prix_unitaire'])
            || (float) $data['prix_unitaire'] <= 0
            || (float) $data['prix_unitaire'] > 999.99
        ) {
            $errors[] = 'Le prix doit être compris entre 0,01 € et 999,99 € avec deux décimales maximum.';
        }
        if ($data['categorie_id'] !== '' && (!ctype_digit($data['categorie_id']) || (int) $data['categorie_id'] < 1)) {
            $errors[] = 'La catégorie sélectionnée est invalide.';
        }
        $stock = filter_var($data['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors[] = 'Le stock doit être un nombre entier positif ou nul.';
        }

        if ($data['categorie_id'] !== '' && ctype_digit($data['categorie_id'])) {
            $category = new Category($this->db);
            $category->find((int) $data['categorie_id']);
            if (!$category->isHydrated()) {
                $errors[] = 'La catégorie sélectionnée n'existe pas.';
            }
        }

        if ($errors !== []) {
            $categoryModel = new Category($this->db);
            $categories = [];
            foreach ($categoryModel->orderByColumn('nom', 'ASC')->findAll() as $category) {
                if ($category instanceof Category) {
                    $categories[] = [
                        'id' => $category->id,
                        'nom' => $category->nom,
                    ];
                }
            }

            $this->app->render('products/edit', [
                'product' => $data,
                'categories' => $categories,
                'errors' => $errors,
            ]);
            return;
        }

        $product->nom = $data['nom'];
        $product->description = $data['description'] !== '' ? $data['description'] : null;
        $product->prix_unitaire = (float) $data['prix_unitaire'];
        $product->categorie_id = $data['categorie_id'] !== '' ? (int) $data['categorie_id'] : null;
        $product->stock = $stock;
        $product->disponible = $data['disponible'] ? 1 : 0;
        $product->update();

        $this->app->redirect('/products');
    }
}
