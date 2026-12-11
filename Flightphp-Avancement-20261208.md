# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Brokenruku |
| ETU 1 (numéro étudiant du membre 1) | 4064 |
| Membre 2 (user git) | DahKoul |
| ETU 2 (numéro étudiant du membre 2) | 4078 |
| Contexte choisi (gargote, papeterie, autre) | Epices |
| Nom du projet | Saveur de Mada |
| Adresse du dépôt Git | https://github.com/Brokenruku/Saveur-de-Mada |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [ ] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Pas de `schema.sql` : base créée par migrations. Schéma dessiné à faire.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | … |
| 2 | Commandes et lignes de commande | Terminé | … |
| 3 | Tri, recherche et filtres | Terminé | … |
| 4 | Formulaires complets | Terminé | … |
| 5 | Suppression logique et suppression définitive | Terminé | … |
| 6 | Tableau de bord | Terminé | … |
| 7 | Profil et paramètres | Terminé | … |
| 8 | Navigation et retours à l'utilisateur | Terminé | … |
| 9 | Design finalisé | Terminé | 10/12/2026 |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/2026 | ETU 1 |
| Liste des produits avec leur catégorie | [x] | 08/12/2026 | les deux |
| Détail d'un produit | [x] | 09/12/2026 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/2026 | ETU 2 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Un produit appartient à une catégorie. Prix et stock sont des entiers positifs ou nuls. Une image par produit (colonne `image`). L'accueil affiche le catalogue, ouvert aux visiteurs.
Gestion des catégories séparée : pas encore faite.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/2026 | ETU 2 |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | ETU 2 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/2026 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/2026 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/2026 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [ ] | … | … |
| Annulation d'une commande par le gestionnaire | [x] | 09/12/2026 | ETU 1 |

Le gestionnaire peut accepter ou annuler un brouillon, puis terminer ou annuler une commande acceptée. Une commande terminée ou annulée ne change plus. En base : `confirmed` = acceptée et `completed` = terminée.

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme de quantité × prix unitaire de chaque ligne, recalculée à l'affichage.
Le prix est copié dans la ligne au moment de la commande.
 un changement de prix du produit ne modifie pas les anciennes commandes.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Pas encore fait : la règle « ses propres commandes » n'existe pas. 

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | … | … |
| Recherche textuelle avec délai de déclenchement | [ ] | 08/12/2026 | ETU 2 (recherche des produits faite, sans délai) |
| Filtres (statut, date, catégorie) | [ ] | … | … |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | … | À confirmer |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Formulaire GET envoie les paramètres dans l'adresse. Contrôleur vérifie les valeurs. Modèle applique les conditions SQL.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Client | Nom obligatoire, e-mail valide s'il est rempli | Vérifie le nom et l'adresse e-mail. |
| Commande | Client choisi, au moins un produit, quantité de 1 à 1000, notes ≤ 1000 caractères | Messages en haut du formulaire |
| Produit | Référence, nom, catégorie, unité, prix et stock valides | Message en haut du formulaire |
| Compte | Nom, e-mail valide, mot de passe de 8 à 72 octets | Message en haut du formulaire |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (nommé `supprime_le`)
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne (clients)
- [x] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Blocage (`ON DELETE RESTRICT`) : on ne peut pas effacer un client ou un produit lié à une commande. La suppression logique garde l'historique.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | … | … |
| Chiffre d'affaires | [x] | 09/12/2026 | ETU 2 |
| Commandes en attente | [x] | 09/12/2026 | ETU 2 |
| Choix de la période | [x] | 09/12/2026 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 09/12/2026 | ETU 2 |
| Totaux identiques à ceux des listes | [ ] | … | … |

**Type de graphique choisi et justification :** Courbe : suivre chiffre d'affaires par jour.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COUNT(DISTINCT c.id) AS nombre_commandes,
       COALESCE(SUM(l.quantite * l.prix_unitaire_ariary), 0) AS chiffre_affaires
FROM commandes c
LEFT JOIN lignes_commande l ON l.id_commande = c.id
WHERE c.statut = 'completed' AND c.supprime_le IS NULL
  AND date(c.commande_le) BETWEEN date(?) AND date(?)
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Pas encore de test dédié au rôle envoyé depuis le profil.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Pas encore testé par personne extérieure. Mobile vérifié dans navigateur.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/Brokenruku/Saveur-de-Mada/commit/bd245e7e6026e1b9ad9d11a141f5e63315a47409**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Copilot | Insérer les images des produits, un produit par image | Contrôle en base et test PHPUnit | Prix provisoires |
| 2 | Copilot | Créer la gestion des commandes (lignes, total) | Tests PHPUnit et PHPStan | Aucune |
| 8 | Copilot | Fusionner accueil et produits, lien « Mon espace » | Tests PHPUnit | Aucune |
| 9 | Copilot | Design authentification, accueil et autres pages | Navigateur, mobile, tests | Style adapté aux couleurs choisies |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Erreur « no such table: roles » : le chemin SQLite dépendait du dossier de lancement. Repérée en lançant l'application ; corrigée en partant de la racine du projet.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une transaction : la commande et ses lignes sont enregistrées ensemble, ou pas du tout.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | … | Catalogue public, images, clients (gestion, recherche, pagination), commandes, accueil fusionné | Statuts et annulation des commandes, droits sur ses commandes, produits (détail, création, modification), tri et filtres, tableau de bord, profil, design | Statuts de la base différents du sujet |
| 09/12/2026 | … | Produits, profil, statuts, commandes et tableau de bord | Droits sur ses commandes, suppression définitive et design | Statuts différents du sujet |
| 10/12/2026 | … | Design des pages | Tests et rendu | 1 test catalogue et 4 erreurs PHPStan |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Commandes, statuts, accueil et design |
| Membre 2 (ETU 2) | Clients, produits, profil, filtres, droits et tableau de bord |

---

## Bilan du binôme

**Points réussis :** Clients complets, catalogue avec recherche et pagination, création de commandes avec total.

**Difficultés principales du projet :**  migrations sans casser les données, travail à deux sur les mêmes fichiers.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routes GET et POST, jeton CSRF, requêtes préparées, transactions.

**Points à reprendre avec l'enseignant :** Statuts `confirmed` et `completed` différents du sujet. Migrations au lieu de `schema.sql`.
