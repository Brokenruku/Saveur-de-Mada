-- Uniquement pour une base de demonstration vide deja migree.
BEGIN TRANSACTION;

INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, est_actif)
VALUES (1, 1, 'Compte de demonstration desactive', 'demo@example.invalid', NULL, 0);

INSERT INTO categories (id, nom, description) VALUES
    (1, 'Poivres', 'Poivres de Madagascar'),
    (2, 'Vanille', 'Vanille de Madagascar'),
    (3, 'Autres epices', 'Autres epices de Madagascar');

INSERT INTO produits (id, id_categorie, sku, nom, description, origine, libelle_unite, prix_ariary, quantite_stock) VALUES
    (1, 1, 'POIVRE-NOIR-100', 'Poivre noir', 'Grains entiers', 'Madagascar', 'sachet de 100 g', 12000, 25),
    (2, 1, 'POIVRE-VERT-100', 'Poivre vert', 'Poivre vert', 'Madagascar', 'sachet de 100 g', 14000, 20),
    (3, 2, 'VANILLE-5', 'Vanille', 'Gousses de vanille', 'Madagascar', 'lot de 5 gousses', 25000, 15),
    (4, 3, 'GIROFLE-100', 'Clou de girofle', 'Clous entiers', 'Madagascar', 'sachet de 100 g', 10000, 18);

INSERT INTO clients (id, nom, email, telephone, adresse) VALUES
    (1, 'Client demonstration A', 'client-a@example.invalid', NULL, 'Antananarivo'),
    (2, 'Client demonstration B', 'client-b@example.invalid', NULL, 'Toamasina');

INSERT INTO commandes (id, reference, id_client, cree_par, statut, commande_le) VALUES
    (1, 'DEMO-001', 1, 1, 'completed', '2026-12-01 10:00:00'),
    (2, 'DEMO-002', 2, 1, 'confirmed', '2026-12-02 11:00:00');

INSERT INTO lignes_commande (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary) VALUES
    (1, 1, 'Poivre noir', 'sachet de 100 g', 2, 12000),
    (1, 3, 'Vanille', 'lot de 5 gousses', 1, 25000),
    (2, 2, 'Poivre vert', 'sachet de 100 g', 1, 14000);

COMMIT;
