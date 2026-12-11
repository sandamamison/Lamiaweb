
-- Suppression logique : champ deleted_at sur customers, products et orders.
-- NULL = ligne active, date renseignée = ligne archivée (soft delete).

ALTER TABLE customers ADD COLUMN deleted_at DATETIME DEFAULT NULL;
ALTER TABLE products ADD COLUMN deleted_at DATETIME DEFAULT NULL;
ALTER TABLE orders ADD COLUMN deleted_at DATETIME DEFAULT NULL;
