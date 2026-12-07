CREATE TABLE roles (
    id INTEGER,
    code TEXT NOT NULL,
    libelle TEXT NOT NULL,
    CONSTRAINT pk_roles PRIMARY KEY (id),
    CONSTRAINT uq_roles_code UNIQUE (code),
    CONSTRAINT ck_roles_code CHECK (code IN ('user', 'manager', 'admin'))
);

INSERT INTO roles (id, code, libelle) VALUES
    (1, 'user', 'Utilisateur'),
    (2, 'manager', 'Gestionnaire'),
    (3, 'admin', 'Administrateur');

CREATE TABLE utilisateurs (
    id INTEGER,
    id_role INTEGER NOT NULL DEFAULT 1,
    nom TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE,
    mot_de_passe_hash TEXT,
    est_actif INTEGER NOT NULL DEFAULT 1,
    email_verifie_le TEXT,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications_activees INTEGER NOT NULL DEFAULT 1,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    CONSTRAINT pk_utilisateurs PRIMARY KEY (id),
    CONSTRAINT fk_utilisateurs_role FOREIGN KEY (id_role) REFERENCES roles(id) ON DELETE RESTRICT,
    CONSTRAINT uq_utilisateurs_email UNIQUE (email),
    CONSTRAINT ck_utilisateurs_nom CHECK (length(trim(nom)) > 0),
    CONSTRAINT ck_utilisateurs_email CHECK (length(trim(email)) > 0),
    CONSTRAINT ck_utilisateurs_actif CHECK (est_actif IN (0, 1)),
    CONSTRAINT ck_utilisateurs_notifications CHECK (notifications_activees IN (0, 1)),
    CONSTRAINT ck_utilisateurs_mot_de_passe CHECK (est_actif = 0 OR (mot_de_passe_hash IS NOT NULL AND length(mot_de_passe_hash) > 0))
);

CREATE TABLE jetons_utilisateur (
    id INTEGER,
    id_utilisateur INTEGER NOT NULL,
    objectif TEXT NOT NULL,
    jeton_hash TEXT NOT NULL,
    nouvel_email TEXT,
    expire_le TEXT NOT NULL,
    utilise_le TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_jetons_utilisateur PRIMARY KEY (id),
    CONSTRAINT fk_jetons_utilisateur_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT uq_jetons_utilisateur_hash UNIQUE (jeton_hash),
    CONSTRAINT ck_jetons_utilisateur_objectif CHECK (objectif IN ('password_reset', 'email_verification', 'email_change')),
    CONSTRAINT ck_jetons_utilisateur_nouvel_email CHECK ((objectif = 'email_change' AND nouvel_email IS NOT NULL AND length(trim(nouvel_email)) > 0)
        OR (objectif <> 'email_change' AND nouvel_email IS NULL))
);

CREATE INDEX idx_jetons_utilisateur ON jetons_utilisateur(id_utilisateur, objectif);

CREATE TABLE tentatives_connexion (
    id INTEGER,
    identifiant_hash TEXT NOT NULL,
    adresse_ip_hash TEXT NOT NULL,
    tente_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reussie INTEGER NOT NULL,
    CONSTRAINT pk_tentatives_connexion PRIMARY KEY (id),
    CONSTRAINT ck_tentatives_connexion_reussie CHECK (reussie IN (0, 1))
);

CREATE INDEX idx_tentatives_identifiant ON tentatives_connexion(identifiant_hash, tente_le);

CREATE INDEX idx_tentatives_ip ON tentatives_connexion(adresse_ip_hash, tente_le);

CREATE TABLE clients (
    id INTEGER,
    nom TEXT NOT NULL,
    email TEXT COLLATE NOCASE,
    telephone TEXT,
    adresse TEXT,
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    CONSTRAINT pk_clients PRIMARY KEY (id),
    CONSTRAINT ck_clients_nom CHECK (length(trim(nom)) > 0)
);

CREATE INDEX idx_clients_liste ON clients(supprime_le, nom, id);

CREATE TABLE categories (
    id INTEGER,
    nom TEXT NOT NULL COLLATE NOCASE,
    description TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    CONSTRAINT pk_categories PRIMARY KEY (id),
    CONSTRAINT uq_categories_nom UNIQUE (nom),
    CONSTRAINT ck_categories_nom CHECK (length(trim(nom)) > 0)
);

CREATE TABLE produits (
    id INTEGER,
    id_categorie INTEGER NOT NULL,
    sku TEXT NOT NULL COLLATE NOCASE,
    nom TEXT NOT NULL,
    description TEXT,
    origine TEXT,
    libelle_unite TEXT NOT NULL,
    prix_ariary INTEGER NOT NULL,
    quantite_stock INTEGER NOT NULL DEFAULT 0,
    est_actif INTEGER NOT NULL DEFAULT 1,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    CONSTRAINT pk_produits PRIMARY KEY (id),
    CONSTRAINT fk_produits_categorie FOREIGN KEY (id_categorie) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT uq_produits_sku UNIQUE (sku),
    CONSTRAINT ck_produits_sku CHECK (length(trim(sku)) > 0),
    CONSTRAINT ck_produits_nom CHECK (length(trim(nom)) > 0),
    CONSTRAINT ck_produits_unite CHECK (length(trim(libelle_unite)) > 0),
    CONSTRAINT ck_produits_prix CHECK (typeof(prix_ariary) = 'integer' AND prix_ariary >= 0),
    CONSTRAINT ck_produits_stock CHECK (typeof(quantite_stock) = 'integer' AND quantite_stock >= 0),
    CONSTRAINT ck_produits_actif CHECK (est_actif IN (0, 1))
);

CREATE INDEX idx_produits_liste ON produits(supprime_le, est_actif, nom, id);

CREATE INDEX idx_produits_categorie ON produits(id_categorie, supprime_le, nom);

CREATE TABLE commandes (
    id INTEGER,
    reference TEXT NOT NULL,
    id_client INTEGER NOT NULL,
    cree_par INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'draft',
    commande_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprime_le TEXT,
    CONSTRAINT pk_commandes PRIMARY KEY (id),
    CONSTRAINT fk_commandes_client FOREIGN KEY (id_client) REFERENCES clients(id) ON DELETE RESTRICT,
    CONSTRAINT fk_commandes_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    CONSTRAINT uq_commandes_reference UNIQUE (reference),
    CONSTRAINT ck_commandes_reference CHECK (length(trim(reference)) > 0),
    CONSTRAINT ck_commandes_statut CHECK (statut IN ('draft', 'confirmed', 'completed', 'cancelled'))
);

CREATE INDEX idx_commandes_liste ON commandes(supprime_le, commande_le, id);

CREATE INDEX idx_commandes_statut ON commandes(supprime_le, statut, commande_le);

CREATE INDEX idx_commandes_client ON commandes(id_client, commande_le);

CREATE INDEX idx_commandes_createur ON commandes(cree_par);

CREATE TABLE lignes_commande (
    id INTEGER,
    id_commande INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    nom_produit TEXT NOT NULL,
    libelle_unite TEXT NOT NULL,
    quantite INTEGER NOT NULL,
    prix_unitaire_ariary INTEGER NOT NULL,
    CONSTRAINT pk_lignes_commande PRIMARY KEY (id),
    CONSTRAINT fk_lignes_commande_commande FOREIGN KEY (id_commande) REFERENCES commandes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_lignes_commande_produit FOREIGN KEY (id_produit) REFERENCES produits(id) ON DELETE RESTRICT,
    CONSTRAINT ck_lignes_commande_nom CHECK (length(trim(nom_produit)) > 0),
    CONSTRAINT ck_lignes_commande_unite CHECK (length(trim(libelle_unite)) > 0),
    CONSTRAINT ck_lignes_commande_quantite CHECK (typeof(quantite) = 'integer' AND quantite > 0),
    CONSTRAINT ck_lignes_commande_prix CHECK (typeof(prix_unitaire_ariary) = 'integer' AND prix_unitaire_ariary >= 0)
);

CREATE INDEX idx_lignes_commande ON lignes_commande(id_commande);

CREATE INDEX idx_lignes_produit ON lignes_commande(id_produit);

CREATE TABLE journaux_audit (
    id INTEGER,
    id_acteur INTEGER,
    action TEXT NOT NULL,
    type_entite TEXT NOT NULL,
    id_entite INTEGER NOT NULL,
    details TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_journaux_audit PRIMARY KEY (id),
    CONSTRAINT fk_journaux_audit_acteur FOREIGN KEY (id_acteur) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX idx_journaux_entite ON journaux_audit(type_entite, id_entite, cree_le);
