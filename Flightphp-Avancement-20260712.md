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
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire et se connecter | Oui | Oui | Oui | Oui |
| Consulter les clients, produits et commandes | Non | Oui | Oui | Oui |
| Saisir des commandes | Non | Oui | Oui | Oui |
| Gérer les clients, produits et commandes | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Modifier son profil et son mot de passe | Non | Oui | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stockage de mot de passe | Les mots de passe doivent être hachés (avec sel et algorithme lent adapté comme bcrypt ou Argon2). Cela évite la lecture directe du mot de passe en clair en cas d'injection SQL, de fuite de base de données ou d'autre attaque. | Explication de la semaine dernière |
| Session ou jeton | Leur différence repose beaucoup sur la sécurité, la gestion d'état et la performance. La session côté serveur est plus simple à maîtriser et révoquer mais peut peser sur le serveur sous forte charge, tandis que le jeton (token) est rapide et portable mais exige une gestion rigoureuse de sa sécurité et de son expiration. | https://blog.logto.io/fr/token-based-authentication-vs-session-based-authentication |
| Authentification ou autorisation | L'authentification vérifie l'identité de l'utilisateur (connexion), tandis que l'autorisation définit ce qu'il a le droit de faire ou consulter selon son rôle. | https://www.onelogin.com/fr-fr/learn/authentication-vs-authorization/ |
| Où vérifier les droits ? | Les contrôles d'accès doivent toujours être effectués côté serveur (et sur chaque route/action sensible) pour empêcher le contournement via l'interface ou des requêtes directes. On peut aussi masquer les menus ou boutons non autorisés côté interface pour l'ergonomie, sans en faire la seule sécurité. | https://www.onelogin.com/fr-fr/learn/authentication-vs-authorization/ |
| Route et page introuvable | Une route associe une URL (et parfois une méthode HTTP) à un écran ou contrôleur chargé de traiter la requête. Lorsqu'une adresse n'existe pas, l'application doit renvoyer une réponse HTTP 404 cohérente visuellement avec le reste du site et proposer un retour simple vers l'accueil ou la navigation. | https://www.seoptimer.com/fr/blog/erreur-404/ |
| Pagination, tri et filtrage | Sur des listes amenées à grandir, la pagination, le tri et le filtrage se font côté serveur via des requêtes SQL (`WHERE`, `ORDER BY`, `LIMIT`/`OFFSET` ou pagination par clé/seek sur index) afin de ne charger que les lignes utiles. Cela limite la bande passante, la mémoire et le temps de réponse. | https://blog.lesjeudis.com/pagination-sql |
| Problème N+1 et ID inexistant | Le problème N+1 survient lorsqu'une requête principale charge N éléments puis déclenche N requêtes supplémentaires (souvent en chargement paresseux/lazy) pour leurs relations, dégradant les performances ; on le prévient par jointure ou chargement groupé. Si un identifiant est inexistant, l'application doit gérer l'absence d'enregistrement proprement (page/message 404 ou retour maîtrisé) sans erreur brute. | https://www.sfeir.dev/back/probleme-n-1-en-spring-data-jpa-decouvrez-comment-optimiser-vos-requetes-avec-lannotation-query-2/ |
| Validation et double envoi | La validation doit être faite côté client pour un retour immédiat et **obligatoirement** côté serveur pour garantir l'intégrité et la sécurité des données. Pour éviter le double envoi, on peut désactiver le bouton de soumission pendant le traitement, utiliser des contrôles côté serveur ou le schéma Post/Redirect/Get. | https://developer.mozilla.org/fr/docs/Learn_web_development/Extensions/Forms/Form_validation |
| Suppression et données liées | La suppression physique efface définitivement l'enregistrement, alors que la suppression logique (soft delete) le marque comme archivé/supprimé (par exemple via un état ou un horodatage) pour garder l'historique. Pour les données liées (comme des commandes ou lignes de commande), il faut définir explicitement la règle relationnelle (blocage, archivage ou contrainte de clé étrangère) afin de ne pas casser la cohérence métier. | https://jream.com/fr/learn/bases-de-donnees-10/modelisation-des-donnees/suppressions-logiques-et-traces-d-audit |
| Tableau de bord | Les indicateurs clés (KPI) doivent refléter l'activité choisie (volume de commandes, chiffre d'affaires ou total d'articles, clients actifs, états des commandes) sur une période donnée. On choisit le graphique selon la donnée : barres/colonnes pour comparer des catégories ou périodes, courbe pour l'évolution temporelle, ou anneau/secteurs pour une répartition limitée. | https://courssql.com/offset-sql-oracle/ |
| Profil et vérification | Les modifications sensibles du profil ou du mot de passe (changement de mot de passe, d'adresse e-mail ou de rôle/droits) nécessitent une vérification supplémentaire. Par exemple : demander le mot de passe actuel avant toute modification, valider l'e-mail ou restreindre les changements de rôle aux droits d'administration. | https://www.onelogin.com/fr-fr/learn/authentication-vs-authorization/ |
| Retour utilisateur et erreurs | Chaque écran doit prévoir des états clairs : chargement, vide (aucun résultat ou donnée), succès et erreur. Les messages d'erreur affichés à l'utilisateur doivent rester compréhensibles et orientés action sans exposer de détails techniques internes (traces d'erreur, requêtes SQL, chemins serveur), tout en journalisant les détails côté technique. | https://www.seoptimer.com/fr/blog/erreur-404/ |
| Persona et parcours utilisateur | Un persona est un profil fictif représentatif d'un type d'utilisateur (ses objectifs, habitudes et contraintes) pour guider les choix de conception. Un parcours utilisateur (user journey) décrit les étapes, actions et points de contact vécus par cet utilisateur pour accomplir une tâche donnée. | https://www.digiaccess.org/fr/guides-pratiques/contrastes-des-couleurs/ |
| Menu et tri par cartes | Un menu se structure autour des tâches principales et des rôles utilisateurs avec un libellé clair et une profondeur limitée. Le tri par cartes (card sorting) consiste à faire regrouper et nommer des fiches d'informations par des participants afin de révéler une organisation naturelle des rubriques. | https://www.elevenways.be/fr/articles/defis-lies-a-la-taille-minimale-des-cibles-sur-appareils-mobiles |
| Charte graphique | Une charte graphique formalise l'identité visuelle d'un projet : palette de couleurs, typographies, logo et règles d'usage visuel. Elle assure une cohérence graphique d'un écran à l'autre et facilite le travail à plusieurs. | https://www.digiaccess.org/fr/guides-pratiques/contrastes-des-couleurs/ |
| Mise en forme | Une mise en forme soignée s'appuie sur une grille d'alignement, une échelle d'espacement régulière et une hiérarchie typographique marquée (tailles, graisses, interlignage). Ces repères facilitent la lecture rapide et structurent visuellement les blocs d'information. | https://www.digiaccess.org/fr/guides-pratiques/contrastes-des-couleurs/ |
| Contraste et zone tactile | Selon les WCAG 2.2 (niveau AA), le contraste minimal est de **4,5:1** pour le texte normal et de **3:1** pour le grand texte ainsi que les éléments d'interface/graphiques importants. Pour les zones cliquables ou tactiles, le minimum WCAG 2.2 AA est de **24 × 24 pixels CSS** (avec un espacement suffisant), tandis que des recommandations mobiles visent **44 × 44** ou **48 × 48** unités selon les plateformes. | https://www.digiaccess.org/fr/guides-pratiques/contrastes-des-couleurs/ et https://www.elevenways.be/fr/articles/defis-lies-a-la-taille-minimale-des-cibles-sur-appareils-mobiles |
| Design system | Un design system regroupe des composants d'interface réutilisables, des règles d'utilisation et des jetons de design (couleurs, espacements, typographie). Il garantit l'homogénéité de l'application tout en accélérant l'intégration et la maintenance. | https://www.digiaccess.org/fr/guides-pratiques/contrastes-des-couleurs/ |
| États d'un composant | Il faut prévoir et dessiner les principaux états interactifs d'un composant : par défaut, survol (`hover`), focus clavier, actif/appuyé, désactivé, ainsi que les états de chargement ou d'erreur si applicable. Cela rend l'interface réactive et accessible. | https://developer.mozilla.org/fr/docs/Learn_web_development/Extensions/Forms/Form_validation |
| Outils de maquette et tests | Parmi les outils de maquettage courants figurent Figma, Penpot ou Sketch pour créer wireframes et prototypes interactifs. Pour tester avec peu d'utilisateurs, on confie des scénarios concrets à quelques personnes représentatives en observant où elles hésitent ou bloquent, sans les guider. | https://www.elevenways.be/fr/articles/defis-lies-a-la-taille-minimale-des-cibles-sur-appareils-mobiles |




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
| Liste | [x] | 8/12/2026 | 4166 |
| Pagination | [x] | 8/12/2026 | 4166 |
| Détail | [x] | 8/12/2026 | 4166 |
| Page 404 pour un identifiant inexistant | [x] | 8/12/2026 | 4166 |
| Formulaire de création avec validation côté serveur | [x] | 8/12/2026 | 4166 |
| Modification | [x] | 8/12/2026 | 4166 & 4353 |
| Suppression avec confirmation | [x] | 8/12/2026 | 4166 |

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
| Inscription | [x] | 8/12/26 | 4353 |
| Connexion avec mot de passe haché | [x] | 8/12/26 | 4353 |
| Déconnexion | [x] | 8/12/26 | 4353 |
| Protection des pages selon le rôle | [x] | 8/12/2026 | ETU 4166 |
| Contrôle des droits sur chaque route | [x] | 8/12/2026 | ETU 4166 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Test réalisé : Accès à /customers sans être connecté. Résultat : Redirection 303 vers /login (middleware AuthMiddleware fonctionne correctement). Le système de protection par rôle est en place avec AuthMiddleware (vérifie authentification) et RoleMiddleware (vérifie rôle spécifique avec hiérarchie).

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- **AuthMiddleware** : Vérifie la présence de user_id en session, redirige vers /login si non connecté. Stocke user_id et user_role dans l'app pour les contrôleurs.
- **RoleMiddleware** : Vérifie le rôle de l'utilisateur avec une hiérarchie (visiteur < utilisateur < gestionnaire < administrateur). Les rôles supérieurs ont accès aux ressources des rôles inférieurs.
- **Middlewares spécifiques** : AdminMiddleware et GestionnaireMiddleware héritent de RoleMiddleware avec des rôles prédéfinis pour simplifier l'utilisation.
- **Application sur les routes** : Les routes /customers sont protégées par AuthMiddleware (nécessitent connexion). Le système permet d'ajouter facilement RoleMiddleware pour des restrictions spécifiques.
- **Session** : Utilisation de flightphp/session déjà configuré dans services.php.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/sandamamison/Lamiaweb/commit/21460c586c4137733c5c4631960d259c672f08c2 **

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 7/12/26 | 2h30 | Etape 1 jusqu'a Etape 3 | Etape 4 jusqu'a la fin | La difference d'environnement |
| 8/12/26  | 4h  | Etape 4 jusqu'a Etape 7 | Etape 8 9 | La maquete  |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| sandamamison | Installation des environnement sur les 2 pc, la creation du depot, division du travail, Etape 4, les features de connexion et la palette de couleur du site|
| lastAIZENpr | La partie base de donnees et entites et la partie autorisation |

---

## Bilan du binôme

**Points réussis :** le travail d'equipe qui est certes parfois complique

**Difficultés principales du projet :** surtout au niveau de la maquette et du design

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Les donnees envoyees et la migration avec php

**Points à reprendre avec l'enseignant :** …
