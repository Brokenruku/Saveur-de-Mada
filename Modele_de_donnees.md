# Modèle de données — Saveur de Mada

Base actuelle : SQLite, créée par les migrations du dossier [migrations](migrations/).
Ce modèle décrit la base existante, pas les fonctions encore à développer.

## Diagramme des relations

`PK` : clé primaire · `FK` : clé étrangère · `UK` : valeur unique.
Les dates sont enregistrées en `TEXT` dans SQLite.

```mermaid
erDiagram
    roles ||--o{ utilisateurs : attribue
    utilisateurs ||--o{ jetons_utilisateur : possede
    utilisateurs ||--o{ commandes : cree
    utilisateurs o|--o{ journaux_audit : effectue
    clients ||--o{ commandes : concerne
    categories ||--o{ produits : classe
    commandes ||--o{ lignes_commande : contient
    produits ||--o{ lignes_commande : apparait

    roles {
        INTEGER id PK
        TEXT code UK
        TEXT libelle
    }
    utilisateurs {
        INTEGER id PK
        INTEGER id_role FK
        TEXT nom
        TEXT email UK
        TEXT mot_de_passe_hash
        INTEGER est_actif
        TEXT email_verifie_le
        TEXT langue
        INTEGER notifications_activees
        TEXT cree_le
        TEXT modifie_le
        TEXT supprime_le
    }
    jetons_utilisateur {
        INTEGER id PK
        INTEGER id_utilisateur FK
        TEXT objectif
        TEXT jeton_hash UK
        TEXT nouvel_email
        TEXT expire_le
        TEXT utilise_le
        TEXT cree_le
    }
    tentatives_connexion {
        INTEGER id PK
        TEXT identifiant_hash
        TEXT adresse_ip_hash
        TEXT tente_le
        INTEGER reussie
    }
    demandes_reinitialisation {
        INTEGER id PK
        TEXT email_hash
        TEXT ip_hash
        TEXT cree_le
    }
    clients {
        INTEGER id PK
        TEXT nom
        TEXT email
        TEXT telephone
        TEXT adresse
        TEXT notes
        TEXT cree_le
        TEXT modifie_le
        TEXT supprime_le
    }
    categories {
        INTEGER id PK
        TEXT nom UK
        TEXT description
        TEXT cree_le
        TEXT modifie_le
        TEXT supprime_le
    }
    produits {
        INTEGER id PK
        INTEGER id_categorie FK
        TEXT sku UK
        TEXT nom
        TEXT description
        TEXT origine
        TEXT libelle_unite
        INTEGER prix_ariary
        INTEGER quantite_stock
        INTEGER est_actif
        TEXT cree_le
        TEXT modifie_le
        TEXT supprime_le
        TEXT image
    }
    commandes {
        INTEGER id PK
        TEXT reference UK
        INTEGER id_client FK
        INTEGER cree_par FK
        TEXT statut
        TEXT commande_le
        TEXT notes
        TEXT cree_le
        TEXT modifie_le
        TEXT supprime_le
    }
    lignes_commande {
        INTEGER id PK
        INTEGER id_commande FK
        INTEGER id_produit FK
        TEXT nom_produit
        TEXT libelle_unite
        INTEGER quantite
        INTEGER prix_unitaire_ariary
    }
    journaux_audit {
        INTEGER id PK
        INTEGER id_acteur FK
        TEXT action
        TEXT type_entite
        INTEGER id_entite
        TEXT details
        TEXT cree_le
    }
```

Les tables `tentatives_connexion` et `demandes_reinitialisation` n'ont pas de clé étrangère : elles stockent des empreintes, même si le compte n'existe pas.

## Cardinalités

| Relation | Règle |
|---|---|
| Rôle → utilisateur | Un rôle pour chaque utilisateur ; un rôle peut avoir plusieurs utilisateurs. |
| Utilisateur → jeton | Un jeton appartient à un utilisateur ; un utilisateur peut avoir plusieurs jetons. |
| Utilisateur → commande | Une commande est créée par un utilisateur ; un utilisateur peut créer plusieurs commandes. |
| Client → commande | Une commande concerne un client ; un client peut avoir plusieurs commandes. |
| Catégorie → produit | Un produit appartient à une catégorie ; une catégorie peut avoir plusieurs produits. |
| Commande → ligne | Une ligne appartient à une commande ; une commande peut avoir plusieurs lignes. L'application demande au moins une ligne à la création. |
| Produit → ligne | Une ligne référence un produit ; un produit peut apparaître dans plusieurs commandes. |
| Utilisateur → journal | Une entrée peut avoir un acteur ou aucun ; un utilisateur peut avoir plusieurs entrées. |

## Dictionnaire des données

Sauf indication « facultatif », les champs sont obligatoires. `id` est la clé primaire de chaque table. `cree_le` et `modifie_le` ont par défaut la date et l'heure courantes. `supprime_le` est facultatif : renseigné lors d'une suppression logique.

### roles

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant du rôle. |
| `code` | Unique : `user`, `manager` ou `admin`. |
| `libelle` | Nom affiché du rôle. |

### utilisateurs

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant du compte. |
| `id_role` | Rôle du compte ; défaut : `1` (utilisateur). |
| `nom` | Nom non vide. |
| `email` | Adresse unique, insensible à la casse. |
| `mot_de_passe_hash` | Mot de passe haché ; facultatif seulement pour un compte inactif. |
| `est_actif` | `1` actif, `0` inactif ; défaut : `1`. |
| `email_verifie_le` | Date de vérification ; facultatif. |
| `langue` | Langue ; défaut : `fr`. |
| `notifications_activees` | `1` ou `0` ; défaut : `1`. |
| `cree_le`, `modifie_le`, `supprime_le` | Dates de création, modification et suppression logique. |

### jetons_utilisateur

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant du jeton. |
| `id_utilisateur` | Compte concerné. |
| `objectif` | `password_reset`, `email_verification` ou `email_change`. |
| `jeton_hash` | Empreinte unique du jeton. |
| `nouvel_email` | Obligatoire et non vide pour `email_change` ; sinon `NULL`. |
| `expire_le` | Date d'expiration. |
| `utilise_le` | Date d'utilisation ou d'invalidation ; facultatif. |
| `cree_le` | Date de création. |

### tentatives_connexion

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de la tentative. |
| `identifiant_hash` | Empreinte de l'identifiant saisi. |
| `adresse_ip_hash` | Empreinte de l'adresse IP. |
| `tente_le` | Date de la tentative ; défaut : date courante. |
| `reussie` | `1` si réussie, `0` sinon. |

### demandes_reinitialisation

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de la demande. |
| `email_hash` | Empreinte de l'adresse saisie. |
| `ip_hash` | Empreinte de l'adresse IP. |
| `cree_le` | Date de la demande ; défaut : date courante. |

### clients

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant du client. |
| `nom` | Nom non vide. |
| `email` | Adresse e-mail ; facultative, insensible à la casse. |
| `telephone`, `adresse`, `notes` | Coordonnées et notes ; facultatives. |
| `cree_le`, `modifie_le`, `supprime_le` | Dates de création, modification et suppression logique. |

### categories

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de la catégorie. |
| `nom` | Nom non vide et unique, insensible à la casse. |
| `description` | Description facultative. |
| `cree_le`, `modifie_le`, `supprime_le` | Dates de création, modification et suppression logique. |

### produits

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant du produit. |
| `id_categorie` | Catégorie du produit. |
| `sku` | Référence non vide et unique, insensible à la casse. |
| `nom` | Nom non vide. |
| `description`, `origine` | Informations facultatives. |
| `libelle_unite` | Unité de vente non vide, par exemple sachet de 100 g. |
| `prix_ariary` | Prix entier en ariary, supérieur ou égal à zéro. |
| `quantite_stock` | Stock entier supérieur ou égal à zéro ; défaut : `0`. |
| `est_actif` | `1` actif, `0` inactif ; défaut : `1`. |
| `image` | Chemin de l'image ; facultatif. |
| `cree_le`, `modifie_le`, `supprime_le` | Dates de création, modification et suppression logique. |

### commandes

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de la commande. |
| `reference` | Référence non vide et unique. |
| `id_client` | Client concerné. |
| `cree_par` | Utilisateur créateur. |
| `statut` | `draft`, `confirmed`, `completed` ou `cancelled` ; défaut : `draft`. |
| `commande_le` | Date de commande ; défaut : date courante. |
| `notes` | Notes facultatives. |
| `cree_le`, `modifie_le`, `supprime_le` | Dates de création, modification et suppression logique. |

### lignes_commande

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de la ligne. |
| `id_commande` | Commande concernée. |
| `id_produit` | Produit commandé. |
| `nom_produit`, `libelle_unite` | Nom et unité copiés au moment de la commande, non vides. |
| `quantite` | Entier strictement positif. |
| `prix_unitaire_ariary` | Prix unitaire copié, entier supérieur ou égal à zéro. |

### journaux_audit

| Attribut | Description / contrainte |
|---|---|
| `id` | Identifiant de l'entrée. |
| `id_acteur` | Utilisateur responsable ; facultatif. |
| `action` | Action effectuée. |
| `type_entite`, `id_entite` | Type et identifiant de l'élément concerné, sans clé étrangère vers cet élément. |
| `details` | Informations complémentaires ; facultatives. |
| `cree_le` | Date de l'entrée. |

La table existe, mais le journal des actions sensibles n'est pas encore implémenté.

## Règles importantes

- **Total commande** : somme de `quantite × prix_unitaire_ariary`, calculée depuis les lignes. Le prix copié garde l'historique si le prix du produit change.
- **Statuts** : brouillon → acceptée ou annulée ; acceptée → terminée ou annulée. Terminée et annulée sont définitives.
- **Suppression** : les clés étrangères bloquent la suppression physique d'un client, produit, utilisateur ou catégorie encore référencé. Les jetons sont supprimés avec leur utilisateur ; l'acteur d'un journal supprimé devient `NULL`.
- **Mot de passe oublié** : jeton haché en base, valide 30 minutes et à usage unique. Envoi simulé en développement.
- **À développer** : vérification des e-mails, journal des actions et historique des changements de statut. Le champ `email_verifie_le` et la table `journaux_audit` existent déjà, mais ne suffisent pas à eux seuls.

## Tables techniques

| Table | Attributs | Utilité |
|---|---|---|
| `_migrations` | `id` INTEGER PK, `name` TEXT unique, `applied_at` TEXT ; tous obligatoires | Suivi des migrations appliquées par Runway. |
| `posts` | `id` INTEGER PK, `title` TEXT obligatoire, `content`, `created_at`, `updated_at` TEXT facultatifs | Exemple du squelette FlightPHP, sans lien avec les ventes. |
