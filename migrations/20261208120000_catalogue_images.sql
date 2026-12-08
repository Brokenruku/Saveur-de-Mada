UPDATE produits
SET supprime_le = CURRENT_TIMESTAMP
WHERE (image IS NULL OR trim(image) = '') AND supprime_le IS NULL
  AND EXISTS (SELECT 1 FROM lignes_commande WHERE id_produit = produits.id);

DELETE FROM produits
WHERE (image IS NULL OR trim(image) = '')
  AND NOT EXISTS (SELECT 1 FROM lignes_commande WHERE id_produit = produits.id);

INSERT INTO categories (nom)
SELECT noms.nom FROM (
    SELECT 'Poivres' AS nom
    UNION ALL SELECT 'Graines'
    UNION ALL SELECT 'Epices entieres'
    UNION ALL SELECT 'Epices moulues'
    UNION ALL SELECT 'Herbes'
    UNION ALL SELECT 'Melanges et assortiments'
) AS noms
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE categories.nom = noms.nom);

UPDATE produits SET id_categorie = (SELECT id FROM categories WHERE nom = 'Epices entieres')
WHERE sku = 'GIROFLE-100';

WITH catalogue(sku, nom, categorie, prix, stock, image) AS (
    VALUES
    ('POIVRE-NOIR-100', 'Poivre noir en grains', 'Poivres', 12000, 25, 'poivre-noir-en-grains.png'),
    ('GIROFLE-100', 'Clous de girofle', 'Epices entieres', 10000, 18, 'clous-de-girofle.png'),
    ('ASSORTIMENT-AROMATIQUE-100', 'Assortiment d''epices et herbes', 'Melanges et assortiments', 18000, 5, 'aromatic-culinary-spices-herbs-collection.png'),
    ('CANNELLE-ANIS-100', 'Cannelle et anis etoile', 'Melanges et assortiments', 16000, 5, 'cannelle-batons-anis-etoile.png'),
    ('CARDAMOME-VERTE-100', 'Cardamome verte', 'Epices entieres', 20000, 5, 'cardamome-verte.png'),
    ('CORIANDRE-BOCAL-100', 'Graines de coriandre en bocal', 'Graines', 9000, 5, 'coriandre-graines-bocal.png'),
    ('ASSORTIMENT-BOLS-BLANCS-100', 'Assortiment d''epices en bols blancs', 'Melanges et assortiments', 17000, 5, 'epices-bols-blancs.png'),
    ('ASSORTIMENT-ENTIERES-100', 'Assortiment d''epices entieres', 'Melanges et assortiments', 19000, 5, 'epices-entieres-assortiment.png'),
    ('ASSORTIMENT-ENTIERES-BOLS-100', 'Epices entieres en bols', 'Melanges et assortiments', 18000, 5, 'epices-entieres-bols.png'),
    ('CORIANDRE-GRAINES-100', 'Graines de coriandre', 'Graines', 8000, 5, 'graines-de-coriandre.png'),
    ('FENOUIL-GRAINES-100', 'Graines de fenouil', 'Graines', 9000, 5, 'graines-de-fenouil.png'),
    ('MOUTARDE-JAUNE-100', 'Graines de moutarde jaune', 'Graines', 8500, 5, 'graines-de-moutarde-jaune.png'),
    ('MELANGE-BOL-BOIS-100', 'Melange d''epices en bol de bois', 'Melanges et assortiments', 15000, 5, 'melange-epices-bol-bois.png'),
    ('PAPRIKA-MOULU-100', 'Paprika moulu', 'Epices moulues', 11000, 5, 'paprika-moulu-tas.png'),
    ('PAPRIKA-TRANSPARENT-100', 'Paprika moulu en contenant transparent', 'Epices moulues', 11500, 5, 'paprika-moulu-transparent.png'),
    ('PIMENT-JAMAIQUE-100', 'Piment de la Jamaique', 'Epices entieres', 14000, 5, 'piment-de-la-jamaique.png'),
    ('PIMENT-MOULU-100', 'Piment moulu', 'Epices moulues', 10000, 5, 'piment-moulu-tas.png'),
    ('POIVRE-BLANC-100', 'Poivre blanc en grains', 'Poivres', 15000, 5, 'poivre-blanc-en-grains.png'),
    ('ROMARIN-SECHE-100', 'Romarin seche', 'Herbes', 8000, 5, 'romarin-seche.png')
)
INSERT INTO produits (id_categorie, sku, nom, libelle_unite, prix_ariary, quantite_stock, image)
SELECT categories.id, catalogue.sku, catalogue.nom, 'sachet de 100 g', catalogue.prix,
       catalogue.stock, 'assets/images/' || catalogue.image
FROM catalogue JOIN categories ON categories.nom = catalogue.categorie
WHERE NOT EXISTS (SELECT 1 FROM produits WHERE produits.sku = catalogue.sku);
