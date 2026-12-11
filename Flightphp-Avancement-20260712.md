# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Brokenruku |
| ETU 1 (numéro étudiant du membre 1) | 4064 |
| Membre 2 (nom, prénom) | DahKoul |
| ETU 2 (numéro étudiant du membre 2) | 4078 |
| Contexte choisi (gargote, papeterie, autre) | Epices |
| Nom du projet | Saveur de Mada |
| Adresse du dépôt Git | https://github.com/Brokenruku/Saveur-de-Mada |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | ... |
| 2 | Environnement installé | Terminé | ... |
| 3 | Premier « Hello » avec Flight | Terminé | … |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | Terminé | … |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/2026 |
| 7 | Authentification et rôles | Terminé | … |
| 8 | Maquettes et retours visuels | En cours | … |
| 9 | Jalon de fin de séance | En cours | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Brokenruku : base et authentification. DahKoul : gestion des clients.

**Difficultés rencontrées :** Pas de difficulté notée pour cette étape.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.2.12)
- [x] Composer installé (version : 2.9.2)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** SQLite ne permet pas d'ajouter les contraintes avec `ALTER TABLE` ; elles sont donc définies dans la création des tables.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête à l'application Flight.
La route appelle le contrôleur correspondant.
Le contrôleur utilise les services et modèles, puis renvoie une vue PHP.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Inscription et connexion | Oui | — | — | — |
| Choisir un rôle lors de l'inscription | Non | — | — | — |
| Accéder à son espace et gérer son profil | Non | Oui | Oui | Oui |
| Consulter et gérer les clients et commandes | Non | Oui | Oui | Oui |
| Consulter les produits et catégories | Oui | Oui | Oui | Oui |
| Gérer les produits | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes et rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stockage des mots de passe | Le mot de passe n'est pas stocké en clair. On utilise password_hash et on le vérifie avec password_verify.  | [PHP : password_hash](https://www.php.net/manual/fr/function.password-hash.php) |
| Authentification et autorisation | L'authentification permet de savoir qui est connecté. L'autorisation vérifie les actions permises pour son rôle/choix des pages a afficher des personnes | [Flight : sécurité](https://docs.flightphp.com/en/v3/learn/security) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Rôles, utilisateurs, clients, catégories, produits, commandes et lignes de commande. Prix en ariary. Schéma créé par migrations, pas par `schema.sql`.

**Difficultés rencontrées :** Migrations SQLite sans perte de données.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | ETU 1 |
| Pagination | [x] | 08/12/2026 | ETU 2 |
| Détail | [x] | 08/12/2026 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | … | ... |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | ETU 2 |
| Modification | [x] | 08/12/2026 | les deux |
| Suppression avec confirmation | [x] | 08/12/2026 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

MVC, validation côté serveur, suppression logique et page 404.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 07/12/2026 | ETU 1 |
| Déconnexion | [x] | 07/12/2026 | ETU 1 |
| Protection des pages selon le rôle | [x] | 09/12/2026 | ETU 2 |
| Contrôle des droits sur chaque route | [ x] | 08/12/2026  | ETU1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Sans connexion : redirection. Utilisateur sans droit sur changement de statut : refus 403 en test.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Fond `#FBF9F6`, brun `#603010`, beige `#EDE6DD`, vert `#2E5A44`. Plus Jakarta Sans et Inter.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/Brokenruku/Saveur-de-Mada/commit/bd245e7e6026e1b9ad9d11a141f5e63315a47409**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 2h | Base SQLite, inscription, connexion, déconnexion et rôles | Gestion des clients, puis produits et commandes. | sécurité des rôles à revoir  |
| 08/12/2026 | … | Clients et pagination | Droits, schéma et maquettes | … |
| 09/12/2026 | … | Droits et README | Schéma et maquettes | … |
| 10/12/2026 | … | Design des pages | Schéma, maquettes et vérification des droits | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Brokenruku (ETU 4064) : base de données et authentification |
| Membre 2 | DahKoul (ETU 4078) : création, modification, suppression  |

---

## Bilan du binôme

**Points réussis :** Base SQLite initialisée, pages d'authentification et tests fonctionnels.

**Difficultés principales du projet :** Organisation MVC, contraintes SQLite et protection des actions selon les rôles.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routes Flight, formulaires, sessions, hachage des mots de passe et requêtes préparées.

**Points à reprendre avec l'enseignant :** Vérifier les droits et l'utilisation des migrations à la place de `schema.sql`.
