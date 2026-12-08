<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;

final class Produit extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'produits');
        $this->db = $db;
    }

    /** @return list<array{nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> */
    public function lister(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT p.nom, c.nom AS categorie, p.prix_ariary, p.libelle_unite, p.image
             FROM produits p JOIN categories c ON c.id = p.id_categorie
             WHERE p.supprime_le IS NULL AND p.est_actif = 1 AND c.supprime_le IS NULL
             ORDER BY p.nom, p.id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $produits = [];
        foreach ($lignes as $ligne) {
            $produits[] = [
                'nom' => (string) $ligne['nom'],
                'categorie' => (string) $ligne['categorie'],
                'prix_ariary' => (int) $ligne['prix_ariary'],
                'libelle_unite' => (string) $ligne['libelle_unite'],
                'image' => $ligne['image'] === null ? null : (string) $ligne['image'],
            ];
        }
        return $produits;
    }
}
