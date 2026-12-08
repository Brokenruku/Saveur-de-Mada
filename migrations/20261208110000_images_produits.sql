ALTER TABLE produits ADD COLUMN image TEXT;

UPDATE produits SET image = 'assets/images/poivre-noir-en-grains.png'
WHERE sku = 'POIVRE-NOIR-100';

UPDATE produits SET image = 'assets/images/clous-de-girofle.png'
WHERE sku = 'GIROFLE-100';
