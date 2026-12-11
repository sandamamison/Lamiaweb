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
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $catFilter = trim((string) ($query->cat ?? ''));
        $sort = (string) ($query->sort ?? 'nom');
        $dir = strtoupper((string) ($query->dir ?? 'ASC'));

        $allowedSort = ['nom', 'prix_unitaire', 'stock'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'nom';
        }
        $dir = $dir === 'ASC' ? 'ASC' : 'DESC';

        $where = 'WHERE p.deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (p.nom LIKE ? OR p.description LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($catFilter !== '' && ctype_digit($catFilter)) {
            $where .= ' AND p.categorie_id = ?';
            $params[] = (int) $catFilter;
        }

        $stmt = $this->db->runQuery(
            "SELECT p.id, p.nom, p.description, p.prix_unitaire, p.disponible, p.stock, c.nom AS category_nom
             FROM products p LEFT JOIN categories c ON p.categorie_id = c.id
             $where ORDER BY p.$sort $dir",
            $params
        );
        /** @var array<int,array<string,mixed>> $products */
        $products = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $categories = [];
        foreach ((new Category($this->db))->orderByColumn('nom', 'ASC')->findAll() as $category) {
            if ($category instanceof Category) {
                $categories[] = ['id' => $category->id, 'nom' => $category->nom];
            }
        }

        $this->app->render('products/index', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'cat' => $catFilter,
            'sort' => $sort,
            'dir' => $dir,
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
        $errors = $this->validateProduct($data);
        $stock = filter_var($data['stock'], FILTER_VALIDATE_INT);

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

        $this->app->flash('success', 'Produit créé.');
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
        if (!$product->isHydrated() || $product->deleted_at !== null) {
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
        if (!$product->isHydrated() || $product->deleted_at !== null) {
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
        if (!$product->isHydrated() || $product->deleted_at !== null) {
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
        $errors = $this->validateProduct($data);
        $stock = filter_var($data['stock'], FILTER_VALIDATE_INT);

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
                'product' => array_merge($data, ['id' => (int) $id]),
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

        $this->app->flash('success', 'Produit mis à jour.');
        $this->app->redirect('/products');
    }

    /**
     * Validate product data — errors keyed by field name.
     *
     * @param array<string,mixed> $data
     * @return array<string,string>
     */
    private function validateProduct(array $data): array
    {
        $errors = [];

        if ($data['nom'] === '' || strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($data['description']) > 5000) {
            $errors['description'] = 'La description ne doit pas dépasser 5000 caractères.';
        }
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $data['prix_unitaire'])
            || (float) $data['prix_unitaire'] <= 0
            || (float) $data['prix_unitaire'] > 999.99
        ) {
            $errors['prix_unitaire'] = 'Le prix doit être compris entre 0,01 € et 999,99 € avec deux décimales maximum.';
        }
        if ($data['categorie_id'] !== '' && (!ctype_digit($data['categorie_id']) || (int) $data['categorie_id'] < 1)) {
            $errors['categorie_id'] = 'La catégorie sélectionnée est invalide.';
        }
        $stock = filter_var($data['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
        }

        if (!isset($errors['categorie_id']) && $data['categorie_id'] !== '' && ctype_digit($data['categorie_id'])) {
            $category = new Category($this->db);
            $category->find((int) $data['categorie_id']);
            if (!$category->isHydrated()) {
                $errors['categorie_id'] = 'La catégorie sélectionnée n\'existe pas.';
            }
        }

        return $errors;
    }
}
