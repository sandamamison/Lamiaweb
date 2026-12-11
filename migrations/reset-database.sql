-- DESTRUCTIVE: drops and recreates the LaMia SQLite database contents.
-- Run only against the intended database after making a backup.

PRAGMA foreign_keys = OFF;
BEGIN IMMEDIATE;

DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS _migrations;

CREATE TABLE _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);

CREATE TABLE posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK(role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif BOOLEAN DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    telephone VARCHAR(20),
    adresse TEXT,
    notes TEXT,
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    prix_unitaire DECIMAL(5,2) NOT NULL,
    categorie_id INTEGER,
    disponible BOOLEAN DEFAULT 1,
    stock INTEGER NOT NULL CHECK(stock >= 0),
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente' CHECK(statut IN ('en_attente', 'en_preparation', 'prete', 'livree', 'annulee')),
    total DECIMAL(10,2) NOT NULL,
    notes TEXT,
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK(quantite > 0),
    prix_unitaire DECIMAL(5,2) NOT NULL,
    sous_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES
('admin@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Principal', 'administrateur', 1),
('gestionnaire@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestionnaire', 'Vente', 'gestionnaire', 1),
('employe@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Employé', 'Caisse', 'utilisateur', 1);

INSERT INTO categories (nom, description) VALUES
('Gelato', 'Glaces artisanales de style italien'),
('Sorbets', 'Sorbets rafraîchissants sans crème'),
('Crème glacée', 'Glaces onctueuses à base de crème');

INSERT INTO products (nom, description, prix_unitaire, categorie_id, disponible, stock) VALUES
('Fraise', 'Fraises fraîches du jardin', 2.50, 1, 1, 10),
('Vanille', 'Vanille de Madagascar', 2.00, 3, 1, 10),
('Chocolat noir', 'Chocolat noir 70%', 2.50, 3, 1, 10),
('Pistache', 'Pistaches de Sicile', 3.00, 1, 1, 10),
('Citron', 'Sorbet au citron de Sicile', 2.00, 2, 1, 10),
('Caramel beurre salé', 'Caramel au beurre salé breton', 2.80, 3, 1, 10),
('Mangue', 'Mangue des Antilles', 2.50, 2, 1, 10),
('Chocolat blanc', 'Chocolat blanc et noisettes', 2.50, 3, 1, 10),
('Framboise', 'Framboises sauvages', 2.50, 2, 1, 10),
('Noisette', 'Crème de noisettes', 2.80, 3, 1, 10);

INSERT INTO customers (nom, prenom, email, telephone, adresse, notes) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com', '0612345678', '12 rue de la Paix, Paris', 'Client fidèle'),
('Martin', 'Marie', 'marie.martin@email.com', '0623456789', '45 avenue des Champs, Paris', 'Allergique aux noix'),
('Bernard', 'Pierre', 'pierre.bernard@email.com', '0634567890', '8 boulevard Haussmann, Paris', NULL),
('Petit', 'Sophie', 'sophie.petit@email.com', '0645678901', '23 rue de Rivoli, Paris', 'Préfère les sorbets'),
('Robert', 'Luc', 'luc.robert@email.com', '0656789012', '56 place de la Concorde, Paris', NULL);

INSERT INTO orders (customer_id, user_id, statut, total, notes) VALUES
(1, 1, 'livree', 7.50, 'Commande sur place'),
(2, 2, 'prete', 5.00, 'À emporter'),
(3, 1, 'en_preparation', 8.00, NULL);

INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire, sous_total) VALUES
(1, 2, 2, 2.00, 4.00),
(1, 4, 1, 3.00, 3.00),
(2, 5, 2, 2.00, 4.00),
(2, 1, 1, 2.50, 2.50),
(3, 3, 2, 2.50, 5.00),
(3, 6, 1, 2.80, 2.80);

INSERT INTO posts (title, content, created_at, updated_at) VALUES
('Hello Flight', 'Your first post from the skeleton migration.', datetime('now'), datetime('now')),
('Build something great', 'Inject SimplePdo, use ActiveRecord, render with Twig.', datetime('now'), datetime('now'));

INSERT INTO _migrations (name, applied_at) VALUES
('20240803000000_create_posts.sql', datetime('now')),
('20241208000000_create_schema.sql', datetime('now')),
('20241208000001_seed_data.sql', datetime('now')),
('20241211000001_add_products_stock.sql', datetime('now')),
('20241211000000_add_deleted_at.sql', datetime('now'));

COMMIT;
PRAGMA foreign_keys = ON;
