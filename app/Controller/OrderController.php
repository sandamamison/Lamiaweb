<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Order;
use App\Model\OrderLine;
use App\Model\Customer;
use App\Model\Product;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class OrderController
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
        $statusFilter = trim((string) ($query->statut ?? ''));
        $sort = trim((string) ($query->sort ?? 'id'));
        $dir = strtoupper(trim((string) ($query->dir ?? 'DESC')));
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = 10;

        $allowedSort = ['id', 'total', 'statut', 'created_at'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'id';
        }
        $dir = $dir === 'ASC' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];

        $userRole = $this->app->get('auth_user_role');
        $userId = (int) $this->app->get('auth_user_id');

        // utilisateur ne voit que ses propres commandes
        if ($userRole === 'utilisateur') {
            $where[] = 'o.user_id = ?';
            $params[] = $userId;
        }

        if ($statusFilter !== '' && in_array($statusFilter, ['en_attente', 'en_preparation', 'prete', 'livree', 'annulee'], true)) {
            $where[] = 'o.statut = ?';
            $params[] = $statusFilter;
        }

        if ($search !== '') {
            $where[] = '(c.nom LIKE ? OR c.prenom LIKE ? OR CAST(o.id AS TEXT) LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $where[] = 'o.deleted_at IS NULL';

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON o.customer_id = c.id $whereSql";
        $total = (int) $this->db->fetchField($countSql, $params);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT o.id, o.statut, o.total, o.created_at, c.nom AS client_nom, c.prenom AS client_prenom, u.prenom AS user_prenom
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN users u ON o.user_id = u.id
                $whereSql
                ORDER BY o.$sort $dir
                LIMIT $perPage OFFSET $offset";

        $stmt = $this->db->runQuery($sql, $params);
        /** @var array<int,array<string,mixed>> $orders */
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('orders/index', [
            'orders' => $orders,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'statut' => $statusFilter,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $id = (int) $id;
        $order = new Order($this->db);
        $order->find($id);
        if (!$order->isHydrated() || $order->deleted_at !== null) {
            $this->app->halt(404, 'Commande non trouvée');
            return;
        }

        // utilisateur ne voit que ses propres commandes
        $userRole = $this->app->get('auth_user_role');
        $userId = (int) $this->app->get('auth_user_id');
        if ($userRole === 'utilisateur' && (int) $order->user_id !== $userId) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $customer = new Customer($this->db);
        $customer->find((int) $order->customer_id);

        $linesSql = "SELECT ol.quantite, ol.prix_unitaire, ol.sous_total, p.nom AS product_nom
                     FROM order_lines ol
                     LEFT JOIN products p ON ol.product_id = p.id
                     WHERE ol.order_id = ?";
        $stmt = $this->db->runQuery($linesSql, [$id]);
        /** @var array<int,array<string,mixed>> $lines */
        $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('orders/show', [
            'order' => [
                'id' => $order->id,
                'statut' => $order->statut,
                'total' => $order->total,
                'notes' => $order->notes,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
            ],
            'customer' => $customer->isHydrated() ? $customer : null,
            'lines' => $lines,
        ]);
    }

    public function create(): void
    {
        $customers = $this->loadCustomers();
        $products = $this->loadProducts();

        $this->app->render('orders/create', [
            'customers' => $customers,
            'products' => $products,
            'errors' => [],
            'data' => [],
        ]);
    }

    public function store(): void
    {
        $requestData = $this->app->request()->data;
        $customerId = trim((string) ($requestData->customer_id ?? ''));
        $notes = trim((string) ($requestData->notes ?? ''));
        /** @var array<int,string> $productIds */
        $productIds = (array) ($requestData->product_id ?? []);
        /** @var array<int,string> $quantites */
        $quantites = (array) ($requestData->quantite ?? []);

        $errors = [];

        if ($customerId === '' || !ctype_digit($customerId)) {
            $errors[] = 'Veuillez sélectionner un client.';
        } else {
            $customer = new Customer($this->db);
            $customer->find((int) $customerId);
            if (!$customer->isHydrated()) {
                $errors[] = 'Le client sélectionné n\'existe pas.';
            }
        }

        // Collecter les lignes valides
        $lines = [];
        $hasLine = false;
        for ($i = 0, $count = count($productIds); $i < $count; $i++) {
            $pid = trim((string) ($productIds[$i] ?? ''));
            $qty = trim((string) ($quantites[$i] ?? ''));
            if ($pid === '' && $qty === '') {
                continue;
            }
            $hasLine = true;
            if (!ctype_digit($pid) || (int) $pid < 1) {
                $errors[] = 'Ligne ' . ($i + 1) . ' : produit invalide.';
                continue;
            }
            $qtyInt = filter_var($qty, FILTER_VALIDATE_INT);
            if ($qtyInt === false || $qtyInt < 1) {
                $errors[] = 'Ligne ' . ($i + 1) . ' : la quantité doit être au moins 1.';
                continue;
            }
            $product = new Product($this->db);
            $product->find((int) $pid);
            if (!$product->isHydrated()) {
                $errors[] = 'Ligne ' . ($i + 1) . ' : le produit n\'existe pas.';
                continue;
            }
            $lines[] = [
                'product_id' => (int) $pid,
                'quantite' => $qtyInt,
                'prix_unitaire' => (float) $product->prix_unitaire,
            ];
        }

        if (!$hasLine) {
            $errors[] = 'La commande doit contenir au moins une ligne.';
        }

        if ($errors !== []) {
            $this->app->render('orders/create', [
                'customers' => $this->loadCustomers(),
                'products' => $this->loadProducts(),
                'errors' => $errors,
                'data' => [
                    'customer_id' => $customerId,
                    'notes' => $notes,
                    'product_id' => $productIds,
                    'quantite' => $quantites,
                ],
            ]);
            return;
        }

        // Calculer le total
        $total = 0.0;
        foreach ($lines as $line) {
            $total += $line['prix_unitaire'] * $line['quantite'];
        }

        $userId = (int) $this->app->get('auth_user_id');

        // Insérer la commande
        $this->db->runQuery(
            'INSERT INTO orders (customer_id, user_id, statut, total, notes) VALUES (?, ?, ?, ?, ?)',
            [(int) $customerId, $userId, 'en_attente', round($total, 2), $notes !== '' ? $notes : null]
        );
        $orderId = (int) $this->db->lastInsertId();

        // Insérer les lignes
        foreach ($lines as $line) {
            $sousTotal = round($line['prix_unitaire'] * $line['quantite'], 2);
            $this->db->runQuery(
                'INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire, sous_total) VALUES (?, ?, ?, ?, ?)',
                [$orderId, $line['product_id'], $line['quantite'], $line['prix_unitaire'], $sousTotal]
            );
        }

        $this->app->flash('success', 'Commande créée.');
        $this->app->redirect('/orders/' . $orderId);
    }

    /**
     * @param string|int $id
     */
    public function updateStatus($id): void
    {
        $id = (int) $id;
        $order = new Order($this->db);
        $order->find($id);
        if (!$order->isHydrated() || $order->deleted_at !== null) {
            $this->app->halt(404, 'Commande non trouvée');
            return;
        }

        $userRole = $this->app->get('auth_user_role');
        $userId = (int) $this->app->get('auth_user_id');

        // utilisateur ne modifie que ses propres commandes
        if ($userRole === 'utilisateur' && (int) $order->user_id !== $userId) {
            $this->app->halt(403, 'Accès refusé');
            return;
        }

        $newStatut = trim((string) ($this->app->request()->data->statut ?? ''));
        $allowed = ['en_attente', 'en_preparation', 'prete', 'livree', 'annulee'];
        if (!in_array($newStatut, $allowed, true)) {
            $this->app->halt(400, 'Statut invalide');
            return;
        }

        // Seul le gestionnaire/admin peut annuler
        if ($newStatut === 'annulee' && $userRole === 'utilisateur') {
            $this->app->halt(403, 'Seul un gestionnaire peut annuler une commande');
            return;
        }

        $order->statut = $newStatut;
        $order->updated_at = date('Y-m-d H:i:s');
        $order->update();

        // Recalcul du total si lignes modifiées
        $this->recalculateTotal($id);

        $this->app->flash('success', 'Statut mis à jour.');
        $this->app->redirect('/orders/' . $id);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadCustomers(): array
    {
        $stmt = $this->db->runQuery('SELECT id, nom, prenom FROM customers WHERE deleted_at IS NULL ORDER BY nom, prenom');
        /** @var array<int,array<string,mixed>> $result */
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadProducts(): array
    {
        $stmt = $this->db->runQuery('SELECT id, nom, prix_unitaire FROM products WHERE disponible = 1 AND deleted_at IS NULL ORDER BY nom');
        /** @var array<int,array<string,mixed>> $result */
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    private function recalculateTotal(int $orderId): void
    {
        $newTotal = $this->db->fetchField(
            'SELECT COALESCE(SUM(sous_total), 0) FROM order_lines WHERE order_id = ?',
            [$orderId]
        );
        $this->db->runQuery(
            'UPDATE orders SET total = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [round((float) $newTotal, 2), $orderId]
        );
    }
}
