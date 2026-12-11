
-- Commandes de démonstration supplémentaires sur plusieurs jours
-- (utile pour tester les filtres, le tri et le tableau de bord).

INSERT INTO orders (customer_id, user_id, statut, total, notes, created_at, updated_at) VALUES
(4, 3, 'livree', 7.00, NULL, datetime('now', '-6 days'), datetime('now', '-6 days')),
(5, 3, 'livree', 8.50, 'Anniversaire', datetime('now', '-4 days'), datetime('now', '-4 days')),
(1, 2, 'livree', 5.00, NULL, datetime('now', '-2 days'), datetime('now', '-2 days')),
(2, 3, 'prete', 7.80, NULL, datetime('now', '-1 days'), datetime('now', '-1 days')),
(3, 3, 'en_attente', 8.50, 'Pour 16h', datetime('now'), datetime('now')),
(4, 1, 'annulee', 2.80, 'Client absent', datetime('now', '-3 days'), datetime('now', '-3 days'));

INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire, sous_total) VALUES
(4, 7, 2, 2.50, 5.00),
(4, 5, 1, 2.00, 2.00),
(5, 4, 2, 3.00, 6.00),
(5, 9, 1, 2.50, 2.50),
(6, 1, 1, 2.50, 2.50),
(6, 9, 1, 2.50, 2.50),
(7, 3, 2, 2.50, 5.00),
(7, 10, 1, 2.80, 2.80),
(8, 4, 2, 3.00, 6.00),
(8, 7, 1, 2.50, 2.50),
(9, 6, 1, 2.80, 2.80);
