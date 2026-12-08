# Schéma de la base de données LaMia

## Diagramme entité-association simplifié

```
users (utilisateurs du système)
  ↓
  ├── orders (commandes)
  │     ↓
  │     └── order_lines (lignes de commande)
  │           ↓
  │           └── products (parfums)
  │                 ↓
  │                 └── categories (catégories)

customers (clients de la glacerie)
  ↓
  └── orders (commandes)
```

## Tables

### users
Utilisateurs du système avec rôles (utilisateur, gestionnaire, administrateur)

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| email | VARCHAR(255) | UNIQUE NOT NULL |
| password_hash | VARCHAR(255) | NOT NULL |
| nom | VARCHAR(100) | NOT NULL |
| prenom | VARCHAR(100) | NOT NULL |
| role | VARCHAR(20) | NOT NULL CHECK(role IN ('utilisateur', 'gestionnaire', 'administrateur')) |
| actif | BOOLEAN | DEFAULT 1 |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### customers
Clients de la glacerie

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| nom | VARCHAR(100) | NOT NULL |
| prenom | VARCHAR(100) | NOT NULL |
| email | VARCHAR(255) | - |
| telephone | VARCHAR(20) | - |
| adresse | TEXT | - |
| notes | TEXT | - |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### categories
Catégories de parfums

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| nom | VARCHAR(100) | NOT NULL |
| description | TEXT | - |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### products
Parfums de glace

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| nom | VARCHAR(100) | NOT NULL |
| description | TEXT | - |
| prix_unitaire | DECIMAL(5,2) | NOT NULL |
| categorie_id | INTEGER | FOREIGN KEY → categories(id) |
| disponible | BOOLEAN | DEFAULT 1 |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### orders
Commandes

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| customer_id | INTEGER | FOREIGN KEY → customers(id) NOT NULL |
| user_id | INTEGER | FOREIGN KEY → users(id) NOT NULL |
| statut | VARCHAR(20) | NOT NULL DEFAULT 'en_attente' CHECK(statut IN ('en_attente', 'en_preparation', 'prete', 'livree', 'annulee')) |
| total | DECIMAL(10,2) | NOT NULL |
| notes | TEXT | - |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| updated_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### order_lines
Lignes de commande

| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | INTEGER | PRIMARY KEY AUTOINCREMENT |
| order_id | INTEGER | FOREIGN KEY → orders(id) NOT NULL |
| product_id | INTEGER | FOREIGN KEY → products(id) NOT NULL |
| quantite | INTEGER | NOT NULL CHECK(quantite > 0) |
| prix_unitaire | DECIMAL(5,2) | NOT NULL |
| sous_total | DECIMAL(10,2) | NOT NULL |

## Relations

- Un **customer** peut avoir plusieurs **orders**
- Un **user** peut saisir plusieurs **orders**
- Un **order** appartient à un **customer** et est saisi par un **user**
- Un **order** peut avoir plusieurs **order_lines**
- Une **order_line** appartient à un **order** et concerne un **product**
- Un **product** peut être dans plusieurs **order_lines**
- Un **product** appartient à une **category**
- Une **category** peut avoir plusieurs **products**

## Choix techniques

- **Suppression définitive** : Pas de suppression logique pour simplifier
- **Pas d'index** : Volume de données limité, pas nécessaire pour un projet d'apprentissage
- **Timestamps** : created_at et updated_at sur toutes les tables pour traçabilité
- **Contraintes CHECK** : Validation des rôles et statuts au niveau de la base
- **Clés étrangères** : Intégrité référentielle activée
