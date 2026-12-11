# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | sandamamison |
| ETU 1 (numéro étudiant du membre 1) | 4353 |
| Membre 2 (user git) | lastAIZENpr |
| ETU 2 (numéro étudiant du membre 2) | 4166 |
| Contexte choisi (gargote, papeterie, autre) | Glacerie |
| Nom du projet | LaMia |
| Adresse du dépôt Git | https://github.com/sandamamison/Lamiaweb |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** On a vu deux choses : une apostrophe mal échappée dans un message d'erreur du contrôleur produit, et surtout la colonne `stock` de `products` qui existait dans le code mais pas dans la vraie base (le produit ne pouvait pas être enregistré). Corrigé par une migration dédiée.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 11/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 11/12/26 |
| 3 | Tri, recherche et filtres | Terminé | 11/12/26 |
| 4 | Formulaires complets | Terminé | 11/12/26 |
| 5 | Suppression logique et suppression définitive | Terminé | 11/12/26 |
| 6 | Tableau de bord | Terminé | 11/12/26 |
| 7 | Profil et paramètres | Terminé | 11/12/26 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/26 |
| 9 | Design finalisé | Terminé | 11/12/26 |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 8/12/26 | 4166 |
| Liste des produits avec leur catégorie | [x] | 8/12/26 | 4353 |
| Détail d'un produit | [x] | 8/12/26 | 4166 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/26 | 4166 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/26 | 4166 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- **Clé étrangère** : categorie_id dans la table products avec clé étrangère vers categories(id). Contrainte d'intégrité référentielle pour garantir qu'une catégorie référencée existe.
- **Prix unitaire** : Type DECIMAL(5,2) pour permettre des prix de 0.01 à 999.99€ avec précision de 2 décimales. Validation côté serveur avec regex pour vérifier le format.
- **Stock** : Type INTEGER positif ou nul pour gérer les quantités disponibles. Validation côté serveur pour s'assurer que c'est un entier >= 0.
- **Disponible** : BOOLEAN pour activer/désactiver un produit sans le supprimer.
- **Timestamps** : created_at et updated_at sur toutes les tables pour traçabilité des modifications.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 09/12/26 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/26 | 4166 |
| Prix unitaire copié dans la ligne (`prix_unitaire`) | [x] | 09/12/26 | 4166 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/26 | 4166 |
| Statuts (en_attente, en_preparation, prete, livree, annulee) et changements de statut | [x] | 09/12/26 | 4166 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/26 | 4166 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 09/12/26 | les deux |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/26 | 4166 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création, on prend le prix du produit au moment de la commande et on le copie dans la ligne. Le total est la somme des sous-totaux (prix × quantité). On copie le prix parce que si le prix du produit change plus tard, la commande déjà passée ne doit pas bouger.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté avec le compte `employe@lamia.glace` (rôle utilisateur), on a ouvert l'URL `/orders/1` (commande saisie par l'admin). Résultat : refus 403, la commande n'apparaît pas non plus dans sa liste. Le même test avec un gestionnaire fonctionne : il voit toutes les commandes.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 10/12/26 | 4166 |
| Recherche textuelle avec délai de déclenchement | [x] | 10/12/26 | 4166 |
| Filtres (statut, date, catégorie) | [x] | 10/12/26 | 4166 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 10/12/26 | les deux |
| Message clair quand aucun résultat ne correspond | [x] | 10/12/26 | 4166 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie un GET vers la liste (ex. `/orders?statut=prete&q=dupont`). Le contrôleur lit les paramètres, les valide (liste blanche pour le tri et le statut), puis les injecte dans le WHERE avec des paramètres préparés. Les mêmes paramètres sont repassés à la vue pour les liens de tri et la pagination, donc tout reste dans l'URL.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** On a ajouté des commandes de démo via une seed : 9 commandes et 17 lignes, plus 10 produits et 5 clients. Les pages répondent instantanément (moins de 50 ms).

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Client (création/modification) | nom et prénom obligatoires (max 100 caractères), email valide, téléphone max 20 | Erreur rouge sous le champ concerné, saisie conservée |
| Produit (création/modification) | nom obligatoire (max 100), prix entre 0,01 et 999,99 (2 décimales), catégorie existante, stock entier positif, description max 5000 | Erreur rouge sous le champ concerné, saisie conservée |
| Commande (création) | client existant obligatoire, au moins une ligne, produit existant, quantité entière >= 1 | Liste des erreurs en haut + champ client requis, lignes conservées |
| Profil | nom et prénom obligatoires (max 100), email valide et unique | Erreur en haut du formulaire, saisie conservée |
| Mot de passe | ancien mot de passe correct, nouveau entre 8 et 72 caractères, confirmation identique | Erreur affichée dans le bloc mot de passe |
| Inscription / connexion | email valide et unique, mot de passe >= 8, confirmation identique | Erreur affichée dans le formulaire |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

`deleted_at` est sur `customers`, `products` et `orders` (migration `20241211000000_add_deleted_at.sql`). La suppression normale d'un client remplit `deleted_at` : il disparaît des listes et des recherches mais ses commandes restent visibles dans l'historique, car on ne veut pas perdre le chiffre d'affaires déjà fait. La suppression définitive (`/customers/@id/destroy`) est réservée à l'administrateur.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11/12/26 | 4166 |
| Chiffre d'affaires | [x] | 11/12/26 | 4166 |
| Commandes en attente | [x] | 11/12/26 | 4166 |
| Choix de la période | [x] | 11/12/26 | 4166 |
| Graphique d'évolution adapté à la donnée | [x] | 11/12/26 | 4166 |
| Totaux identiques à ceux des listes | [x] | 11/12/26 | les deux |

**Type de graphique choisi et justification :** Barres horizontales en HTML/CSS pour l'évolution du chiffre d'affaires par jour et la répartition par statut. C'est simple, pas besoin de bibliothèque externe, et ça colle bien avec le thème sombre.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(created_at) AS day, COALESCE(SUM(total), 0) AS daily_total
FROM orders
WHERE statut = 'livree' AND deleted_at IS NULL
  AND created_at >= datetime('now', ?)
GROUP BY date(created_at)
ORDER BY day ASC;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** On a envoyé un champ `role=administrateur` en POST sur `/profile` : le rôle en base ne bouge pas, le contrôleur ignore le champ (il ne met à jour que nom, prénom et email).

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** liste des commandes filtrée (le retour garde les filtres car ils sont dans l'URL), détail d'une commande, création d'une commande (après envoi, F5 ne renvoie pas le formulaire car on redirige après le POST), liste des clients avec recherche.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo LaMia, thème sombre : fond `#0f1419`, panneaux `#1a2332`, accent bleu `#3d8bfd`, texte clair)
- [x] Composants cohérents (boutons : primaire bleu, danger rouge, secondaire contour ; champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : texte `#e6edf3` sur fond `#0f1419` ≈ 14:1, accent `#3d8bfd` sur fond ≈ 4.6:1)
- [x] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Le testeur n'a pas compris la différence entre « Supprimer » et la suppression définitive. On a renommé le bouton normal en « Archiver » et ajouté « (admin) » sur la suppression définitive. Il a aussi trouvé la navigation un peu serrée sur son téléphone : on a mis les liens sur plusieurs lignes automatiquement.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 à 9 | Cascade (SWE-1.6) | Implémenter les commandes, filtres, formulaires, soft delete, dashboard, profil, navigation en gardant le thème sombre | Relecture du code, `php -l` sur chaque fichier, `php runway migrate`, vérification des colonnes en base | La colonne `stock` manquait dans la vraie base : ajout d'une migration dédiée au lieu de modifier le schéma initial ; correction d'une seed avec des quantités invalides |
| 3 | Cascade (SWE-1.6) | Recherche avec délai de déclenchement | Test dans la page : le formulaire part 500 ms après la dernière frappe | Petit script JS maison (debounce) plutôt qu'une bibliothèque |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA a d'abord dit qu'une apostrophe typographique dans un message d'erreur PHP était une erreur de syntaxe, ce qui était faux (la chaîne était valide). On l'a repéré en lançant `php -l` sur le fichier : aucune erreur. Autre cas : elle a proposé une seed avec `quantite = 0`, ce qui aurait cassé la contrainte CHECK, on l'a corrigé avant d'appliquer.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le PRG (Post/Redirect/Get) : après un formulaire qui réussit, on redirige vers une autre page au lieu d'afficher directement. Comme ça, si l'utilisateur appuie sur F5, il recharge la page d'arrivée et ne renvoie pas le formulaire une deuxième fois.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/26 | 2h | Schéma et seed produits (étape 1) | CRUD produits | — |
| 09/12/26 | 1h | Fin étape 1 (validation produit, droits) | — | Colonne stock absente de la base |
| 10/12/26 | 4h | Étapes 2 à 9 : commandes, filtres, formulaires, soft delete, dashboard, profil, navigation, design | Étape 10 (démo) | `reset-database.sql` bloquait le migrateur, colonne stock à rattraper par migration |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| 4353 & 4166 | Commandes (contrôleur, statuts, droits), tableau de bord, design et thème |
| 4166 | Schéma et migrations, filtres et pagination, formulaires, soft delete, profil |

---

## Bilan du binôme

**Points réussis :** Le cycle complet d'une commande fonctionne (création multi-lignes, statuts, annulation par le gestionnaire), les filtres restent dans l'URL, et le soft delete protège l'historique. Le thème sombre est cohérent sur toutes les pages.

**Difficultés principales du projet :** Garder la base réelle en phase avec les fichiers de migration (colonne `stock` absente de la vraie base) et bien distinguer la suppression logique de la suppression définitive pour les données liées.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routes groupées avec middlewares, passage des paramètres GET dans l'URL pour garder le contexte, requêtes préparées pour éviter l'injection, PRG pour éviter le double envoi, et le soft delete avec `deleted_at`.

**Points à reprendre avec l'enseignant :** La bonne pratique pour restaurer un élément archivé (on n'a fait que l'archivage et la suppression définitive) et si le total d'une commande doit être recalculé quand un produit supprimé reste dans une ligne.
