<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use flight\database\SimplePdo;
use flight\Engine;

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
     * List all customers with pagination.
     */
    public function index(): void
    {
        $page = (int) ($this->app->request()->query->page ?? 1);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        $customer = new Customer($this->db);
        $allCustomers = $customer->orderByColumn('id', 'DESC')->findAll();
        $total = count($allCustomers);

        // Manual pagination (ActiveRecord doesn't have a built-in limit method)
        $customers = array_slice($allCustomers, $offset, $perPage);

        $this->app->render('customers/index', [
            'customers' => $customers,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => (int) ceil($total / $perPage),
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

        if (!$customer->isHydrated()) {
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
        $customer->nom = $data->nom;
        $customer->prenom = $data->prenom;
        $customer->email = $data->email ?? null;
        $customer->telephone = $data->telephone ?? null;
        $customer->adresse = $data->adresse ?? null;
        $customer->notes = $data->notes ?? null;

        if ($customer->insert()) {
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

        if (!$customer->isHydrated()) {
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

        if (!$customer->isHydrated()) {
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
            ]);
            return;
        }

        $customer->nom = $data->nom;
        $customer->prenom = $data->prenom;
        $customer->email = $data->email ?? null;
        $customer->telephone = $data->telephone ?? null;
        $customer->adresse = $data->adresse ?? null;
        $customer->notes = $data->notes ?? null;

        if ($customer->update()) {
            $this->app->redirect('/customers');
        } else {
            $this->app->render('customers/edit', [
                'errors' => ['Erreur lors de la modification du client'],
                'customer' => $customer,
            ]);
        }
    }

    /**
     * Delete customer with confirmation.
     *
     * @param string|int $id
     */
    public function delete($id): void
    {
        $customer = new Customer($this->db);
        $customer->find((int) $id);

        if (!$customer->isHydrated()) {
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

        // Handle POST request for actual deletion
        if ($customer->delete()) {
            $this->app->redirect('/customers');
        } else {
            $this->app->render('customers/delete', [
                'errors' => ['Erreur lors de la suppression du client'],
                'customer' => $customer,
            ]);
        }
    }

    /**
     * Validate customer data.
     *
     * @param mixed $data
     * @return array<string>
     */
    private function validateCustomer($data): array
    {
        $errors = [];

        if (empty($data->nom)) {
            $errors[] = 'Le nom est obligatoire';
        }

        if (empty($data->prenom)) {
            $errors[] = 'Le prénom est obligatoire';
        }

        if (!empty($data->email) && !filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L\'email n\'est pas valide';
        }

        return $errors;
    }
}
