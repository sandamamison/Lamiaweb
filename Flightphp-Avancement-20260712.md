# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | sandamamison |
| ETU 1 (numéro étudiant du membre 1) | 4353 |
| Membre 2 (nom, prénom) | lastAIZENpr |
| ETU 2 (numéro étudiant du membre 2) | 4166 |
| Contexte choisi (gargote, papeterie, autre) | Glacerie |
| Nom du projet | LaMia |
| Adresse du dépôt Git | https://github.com/sandamamison/Lamiaweb |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 7/12/2026 |
| 2 | Environnement installé | Terminé | 7/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 7/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | … |
| 5 | Modèle de données et base SQLite | Terminé | 8/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 8/12/2026 |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** sandamamison: creation du depot et des fichiers de bases: .gitignore et regles.md, lastAIZENpr: faire les recherches pour le contexte du projet. Mais a la fin on a trouver un projet qui nous interesse ensemble

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : php 8.5.4)
- [x] Composer installé (version : …)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** C'etait de trouver la version de php et composer equivalent, l'un de nous avait 8.5.4 et on s'est mis d'accord pour l'installer mais la version windows etait assez dur a trouver donc on a demander a une IA de trouver la version exacte

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ :  / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. Le navigateur envoie une requête HTTP à l'URL de la route.
2. Le framework Flight reçoit la requête et la traite selon les routes définies.
3. La route correspondante est exécutée, et une réponse est envoyée au navigateur.



---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [ ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| … | … | … | … | … |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités conformes au cahier des charges :
- **users** : utilisateurs du système avec rôles (utilisateur, gestionnaire, administrateur). Clé primaire autoincrement, email unique, mot de passe hashé, contrainte CHECK sur les rôles.
- **customers** : clients de la glacerie. Clé primaire autoincrement, suppression définitive (pas de suppression logique pour simplifier).
- **categories** : catégories de parfums. Clé primaire autoincrement.
- **products** : parfums de glace. Clé primaire autoincrement, clé étrangère vers categories, champ disponible pour gérer les stocks.
- **orders** : commandes. Clé primaire autoincrement, clés étrangères vers customers et users, contrainte CHECK sur les statuts.
- **order_lines** : lignes de commande. Clé primaire autoincrement, clés étrangères vers orders et products, contrainte CHECK quantité > 0.

Choix techniques :
- Pas d'index d'optimisation pour simplifier (volume de données limité).
- Suppression définitive (pas de suppression logique) pour simplifier.
- Timestamps created_at/updated_at sur toutes les tables pour traçabilité.
- Contraintes CHECK pour valider les rôles et statuts.

**Difficultés rencontrées :** Installation de Composer nécessaire (non présent initialement). Résolu en téléchargeant et installant composer.phar localement.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 8/12/2026 | ETU 4166 |
| Pagination | [x] | 8/12/2026 | ETU 4166 |
| Détail | [x] | 8/12/2026 | ETU 4166 |
| Page 404 pour un identifiant inexistant | [x] | 8/12/2026 | ETU 4166 |
| Formulaire de création avec validation côté serveur | [x] | 8/12/2026 | ETU 4166 |
| Modification | [x] | 8/12/2026 | ETU 4166 & ETU 4353 |
| Suppression avec confirmation | [x] | 8/12/2026 | ETU 4166 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- **Organisation du code** : Suivi strict du squelette FlightPHP avec CustomerModel (ActiveRecord), CustomerController (injection Engine + SimplePdo), et vues Twig. Routes définies dans routes.php avec convention [Controller::class, 'method'].
- **Gestion des erreurs** : Validation côté serveur dans le controller avec messages d'erreur affichés dans les formulaires. Page 404 avec halt() pour les IDs inexistants. Vérification isHydrated() après find().
- **Validation** : Validation des champs obligatoires (nom, prénom) et format de l'email avec filter_var(). Les erreurs sont retournées à la vue pour affichage.
- **Pagination** : Pagination manuelle côté serveur avec array_slice() (ActiveRecord n'a pas de méthode limit() native).
- **Suppression** : Confirmation via page intermédiaire (GET) puis suppression effective (POST) pour éviter les suppressions accidentelles.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
