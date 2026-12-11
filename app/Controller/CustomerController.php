<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Customer controller for CRUD operations on customers.
 */
class CustomerController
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

    /**
     * List customers with server-side search, sort and pagination.
     */
    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = trim((string) ($query->q ?? ''));
        $sort = (string) ($query->sort ?? 'id');
        $dir = strtoupper((string) ($query->dir ?? 'DESC'));
        $page = max(1, (int) ($query->page ?? 1));
        $perPage = 10;

        $allowedSort = ['id', 'nom', 'prenom', 'email'];
        if (!in_array($sort, $allowedSort, true)) {
            $sort = 'id';
        }
        $dir = $dir === 'ASC' ? 'ASC' : 'DESC';

        $where = 'WHERE deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $total = (int) $this->db->fetchField("SELECT COUNT(*) FROM customers $where", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->runQuery(
            "SELECT id, nom, prenom, email, telephone FROM customers $where ORDER BY $sort $dir LIMIT $perPage OFFSET $offset",
            $params
        );
        /** @var array<int,array<string,mixed>> $customers */
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('customers/index', [
            'customers' => $customers,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /**
     * Show customer details.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client non trouvé');
            return;
        }

        $this->app->render('customers/show', [
            'customer' => $customer,
        ]);
    }

    /**
     * Show create customer form.
     */
    public function create(): void
    {
        $this->app->render('customers/create');
    }

    /**
     * Store new customer.
     */
    public function store(): void
    {
        $data = $this->app->request()->data;

        // Validation
        $errors = $this->validateCustomer($data);

        if (!empty($errors)) {
            $this->app->render('customers/create', [
                'errors' => $errors,
                'data' => $data,
            ]);
            return;
        }

        $customer = new Customer($this->db);
        $customer->nom = trim((string) $data->nom);
        $customer->prenom = trim((string) $data->prenom);
        $customer->email = !empty($data->email) ? trim((string) $data->email) : null;
        $customer->telephone = !empty($data->telephone) ? trim((string) $data->telephone) : null;
        $customer->adresse = !empty($data->adresse) ? trim((string) $data->adresse) : null;
        $customer->notes = !empty($data->notes) ? trim((string) $data->notes) : null;

        if ($customer->insert()) {
            $this->app->flash('success', 'Client créé.');
            $this->app->redirect('/customers');
        } else {
            $this->app->render('customers/create', [
                'errors' => ['Erreur lors de la création du client'],
                'data' => $data,
            ]);
        }
    }

    /**
     * Show edit customer form.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client non trouvé');
            return;
        }

        $this->app->render('customers/edit', [
            'customer' => $customer,
        ]);
    }

    /**
     * Update customer.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client non trouvé');
            return;
        }

        $data = $this->app->request()->data;

        // Validation
        $errors = $this->validateCustomer($data);

        if (!empty($errors)) {
            $this->app->render('customers/edit', [
                'errors' => $errors,
                'customer' => $customer,
                'data' => [
                    'nom' => trim((string) ($data->nom ?? '')),
                    'prenom' => trim((string) ($data->prenom ?? '')),
                    'email' => trim((string) ($data->email ?? '')),
                    'telephone' => trim((string) ($data->telephone ?? '')),
                ],
            ]);
            return;
        }

        $customer->nom = trim((string) $data->nom);
        $customer->prenom = trim((string) $data->prenom);
        $customer->email = !empty($data->email) ? trim((string) $data->email) : null;
        $customer->telephone = !empty($data->telephone) ? trim((string) $data->telephone) : null;
        $customer->adresse = !empty($data->adresse) ? trim((string) $data->adresse) : null;
        $customer->notes = !empty($data->notes) ? trim((string) $data->notes) : null;

        if ($customer->update()) {
            $this->app->flash('success', 'Client mis à jour.');
            $this->app->redirect('/customers');
        } else {
            $this->app->render('customers/edit', [
                'errors' => ['Erreur lors de la modification du client'],
                'customer' => $customer,
            ]);
        }
    }

    /**
     * Soft delete customer (fills deleted_at) after a GET confirmation page.
     *
     * @param string|int $id
     */
    public function delete($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client non trouvé');
            return;
        }

        // Show confirmation page for GET request
        if ($this->app->request()->method === 'GET') {
            $this->app->render('customers/delete', [
                'customer' => $customer,
            ]);
            return;
        }

        // Suppression logique : on marque la ligne au lieu de l'effacer
        $this->db->runQuery(
            'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?',
            [(int) $id]
        );
        $this->app->flash('success', 'Client archivé (suppression logique).');
        $this->app->redirect('/customers');
    }

    /**
     * Suppression définitive — réservée à l'administrateur.
     *
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated()) {
            $this->app->halt(404, 'Client non trouvé');
            return;
        }

        $customer->delete();
        $this->app->flash('success', 'Client supprimé définitivement.');
        $this->app->redirect('/customers');
    }

    /**
     * Validate customer data — errors keyed by field name.
     *
     * @param mixed $data
     * @return array<string,string>
     */
    private function validateCustomer($data): array
    {
        $errors = [];

        if (empty($data->nom) || strlen(trim((string) $data->nom)) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères max).';
        }

        if (empty($data->prenom) || strlen(trim((string) $data->prenom)) > 100) {
            $errors['prenom'] = 'Le prénom est obligatoire (100 caractères max).';
        }

        if (!empty($data->email) && !filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'L\'email n\'est pas valide.';
        }

        if (!empty($data->telephone) && strlen((string) $data->telephone) > 20) {
            $errors['telephone'] = 'Le téléphone ne doit pas dépasser 20 caractères.';
        }

        return $errors;
    }
}
