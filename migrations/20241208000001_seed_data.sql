-- Données de démonstration pour LaMia (Glacerie)

-- Users : utilisateurs du système
INSERT INTO users (email, password_hash, nom, prenom, role, actif) VALUES
('admin@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Principal', 'administrateur', 1),
('gestionnaire@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestionnaire', 'Vente', 'gestionnaire', 1),
('employe@lamia.glace', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Employé', 'Caisse', 'utilisateur', 1);

-- Categories : catégories de parfums
INSERT INTO categories (nom, description) VALUES
('Fruité', 'Parfums aux fruits frais et naturels'),
('Chocolat', 'Parfums au chocolat sous toutes ses formes'),
('Sorbet', 'Sorbets rafraîchissants sans crème'),
('Spécialités', 'Parfums originaux et créatifs'),
('Classiques', 'Les grands classiques de la glacerie');

-- Products : parfums de glace
INSERT INTO products (nom, description, prix_unitaire, categorie_id, disponible) VALUES
('Fraise', 'Fraises fraîches du jardin', 2.50, 1, 1),
('Vanille', 'Vanille de Madagascar', 2.00, 5, 1),
('Chocolat noir', 'Chocolat noir 70%', 2.50, 2, 1),
('Pistache', 'Pistaches de Sicile', 3.00, 5, 1),
('Citron', 'Sorbet au citron de Sicile', 2.00, 3, 1),
('Caramel beurre salé', 'Caramel au beurre salé breton', 2.80, 5, 1),
('Mangue', 'Mangue des Antilles', 2.50, 1, 1),
('Chocolat blanc', 'Chocolat blanc et noisettes', 2.50, 2, 1),
('Framboise', 'Framboises sauvages', 2.50, 1, 1),
('Noisette', 'Crème de noisettes', 2.80, 5, 1);

-- Customers : clients de la glacerie
INSERT INTO customers (nom, prenom, email, telephone, adresse, notes) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com', '0612345678', '12 rue de la Paix, Paris', 'Client fidèle'),
('Martin', 'Marie', 'marie.martin@email.com', '0623456789', '45 avenue des Champs, Paris', 'Allergique aux noix'),
('Bernard', 'Pierre', 'pierre.bernard@email.com', '0634567890', '8 boulevard Haussmann, Paris', NULL),
('Petit', 'Sophie', 'sophie.petit@email.com', '0645678901', '23 rue de Rivoli, Paris', 'Préfère les sorbets'),
('Robert', 'Luc', 'luc.robert@email.com', '0656789012', '56 place de la Concorde, Paris', NULL);

-- Orders : commandes de démonstration
INSERT INTO orders (customer_id, user_id, statut, total, notes) VALUES
(1, 1, 'livree', 7.50, 'Commande sur place'),
(2, 2, 'prete', 5.00, 'À emporter'),
(3, 1, 'en_preparation', 8.00, NULL);

-- OrderLines : lignes de commande
INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire, sous_total) VALUES
(1, 2, 2, 2.00, 4.00),
(1, 4, 1, 3.00, 3.00),
(2, 5, 2, 2.00, 4.00),
(2, 1, 1, 2.50, 2.50),
(3, 3, 2, 2.50, 5.00),
(3, 6, 1, 2.80, 2.80);
