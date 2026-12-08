# LaMia — gestion d'une glacerie

Application web PHP pour gérer les comptes, les clients et les données de démonstration d'une glacerie. Elle utilise FlightPHP, Twig et SQLite.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- Extensions PHP `pdo_sqlite` et `json`

Vérifier les extensions avec `php -m`.

## Installation

Depuis la racine du projet :

```bash
composer install
cp .env.example .env
cp app/config/config_sample.php app/config/config.php
```

Les deux fichiers copiés sont des fichiers locaux ignorés par Git. Si `app/config/config.php` existe déjà, ne le remplacez pas : conservez votre configuration.

La configuration par défaut utilise SQLite et crée le fichier `database.sqlite` à la racine du projet. Pour personnaliser les paramètres, modifiez `.env` ou `app/config/config.php`. Les variables de `.env` sont prioritaires lorsqu'elles sont renseignées.

## Créer la base et charger les données

```bash
php runway migrate
```

Cette commande applique les migrations SQLite en attente : tables de l'application, comptes et données de démonstration. Les migrations déjà appliquées ne sont pas rejouées.

### Réinitialiser la base

Pour supprimer toutes les données et recréer le schéma avec les données de démonstration, arrêtez d'abord le serveur et sauvegardez la base, puis lancez depuis la racine du projet :

```bash
sqlite3 -bail database.sqlite < scripts/reset-database.sql
```

Cette opération est irréversible et ne prend en charge que SQLite. Elle supprime puis recrée les tables LaMia et les données de démonstration.

## Lancer le site

```bash
composer start
```

Ouvrez ensuite <http://localhost:8000>. Pour arrêter le serveur, utilisez `Ctrl+C`.

## Connexion et fonctionnalités

L'inscription publique crée un compte avec le rôle **utilisateur**. Les pages Produits, Clients et Posts nécessitent une connexion. Les rôles **gestionnaire** et **administrateur** peuvent créer des produits et gérer les clients ; seuls les administrateurs peuvent consulter `/users` et attribuer les rôles.

Pour le premier lancement avec les données de démonstration :

- Email administrateur : `admin@lamia.glace`
- Mot de passe : `password`

Ce compte et ce mot de passe sont réservés au développement local. Changez le mot de passe avant tout déploiement ou usage réel.

## Tests et analyse statique

```bash
composer test
composer analyse
# Les deux commandes
composer check
```

## Base de données

La configuration et les migrations complètes du projet ciblent SQLite. Même si la configuration générique mentionne MySQL, les migrations MySQL de ce dépôt ne couvrent pas encore le schéma complet de LaMia.
