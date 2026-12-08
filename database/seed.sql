-- Uniquement pour une base de demonstration vide deja migree.
BEGIN TRANSACTION;

INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, est_actif)
VALUES (1, 1, 'Compte de demonstration desactive', 'demo@example.invalid', NULL, 0);

INSERT INTO clients (id, nom, email, telephone, adresse) VALUES
    (1, 'Client demonstration A', 'client-a@example.invalid', NULL, 'Antananarivo'),
    (2, 'Client demonstration B', 'client-b@example.invalid', NULL, 'Toamasina');

INSERT INTO commandes (id, reference, id_client, cree_par, statut, commande_le) VALUES
    (1, 'DEMO-001', 1, 1, 'completed', '2026-12-01 10:00:00'),
    (2, 'DEMO-002', 2, 1, 'confirmed', '2026-12-02 11:00:00');

INSERT INTO lignes_commande (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary) VALUES
    (1, (SELECT id FROM produits WHERE sku = 'POIVRE-NOIR-100'), 'Poivre noir', 'sachet de 100 g', 2, 12000),
    (1, (SELECT id FROM produits WHERE sku = 'GIROFLE-100'), 'Clou de girofle', 'sachet de 100 g', 1, 10000),
    (2, (SELECT id FROM produits WHERE sku = 'GIROFLE-100'), 'Clou de girofle', 'sachet de 100 g', 1, 10000);

COMMIT;
