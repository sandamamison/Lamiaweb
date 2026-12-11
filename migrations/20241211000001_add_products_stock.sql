
-- Ajout du stock sur les produits (la colonne manquait dans la base existante)
-- et initialisation à 10 pour les parfums de démonstration.

ALTER TABLE products ADD COLUMN stock INTEGER NOT NULL DEFAULT 0;

UPDATE products SET stock = 10 WHERE stock = 0;
