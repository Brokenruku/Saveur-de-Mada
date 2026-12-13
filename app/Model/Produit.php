<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;

final class Produit extends ActiveRecord
{
    public const SEUIL_STOCK_BAS = 5;

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'produits');
        $this->db = $db;
    }

    /** @return list<array{id:int,nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> */
    public function lister(
        ?int $limite = null,
        int $decalage = 0,
        string $recherche = '',
        ?int $categorieId = null,
        string $tri = 'nom_asc',
        bool $stockBas = false
    ): array
    {
        $filtre = $this->filtreRecherche($recherche, $categorieId, $stockBas);
        $sql = 'SELECT p.id, p.nom, c.nom AS categorie, p.prix_ariary, p.libelle_unite, p.image
                FROM produits p JOIN categories c ON c.id = p.id_categorie
                WHERE p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
                  AND p.est_actif = 1 AND c.supprime_le IS NULL'
            . $filtre['sql']
            . ' ORDER BY ' . $this->clauseTri($tri);
        $parametres = $filtre['parametres'];

        if ($limite !== null) {
            $sql .= ' LIMIT ? OFFSET ?';
            $parametres[] = $limite;
            $parametres[] = $decalage;
        }

        $lignes = $this->db->runQuery($sql, $parametres)->fetchAll(PDO::FETCH_ASSOC);

        $produits = [];
        foreach ($lignes as $ligne) {
            $produits[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'categorie' => (string) $ligne['categorie'],
                'prix_ariary' => (int) $ligne['prix_ariary'],
                'libelle_unite' => (string) $ligne['libelle_unite'],
                'image' => $ligne['image'] === null ? null : (string) $ligne['image'],
            ];
        }
        return $produits;
    }

    /**
     * @return array{id:int,id_categorie:int,sku:string,nom:string,categorie:string,description:?string,origine:?string,prix_ariary:int,quantite_stock:int,libelle_unite:string,image:?string}|null
     */
    public function trouverActif(int $id): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT p.id, p.id_categorie, p.sku, p.nom, c.nom AS categorie, p.description, p.origine,
                    p.prix_ariary, p.quantite_stock, p.libelle_unite, p.image
             FROM produits p JOIN categories c ON c.id = p.id_categorie
             WHERE p.id = ? AND p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
               AND p.est_actif = 1 AND c.supprime_le IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        if ($ligne === false) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'id_categorie' => (int) $ligne['id_categorie'],
            'sku' => (string) $ligne['sku'],
            'nom' => (string) $ligne['nom'],
            'categorie' => (string) $ligne['categorie'],
            'description' => $ligne['description'] === null ? null : (string) $ligne['description'],
            'origine' => $ligne['origine'] === null ? null : (string) $ligne['origine'],
            'prix_ariary' => (int) $ligne['prix_ariary'],
            'quantite_stock' => (int) $ligne['quantite_stock'],
            'libelle_unite' => (string) $ligne['libelle_unite'],
            'image' => $ligne['image'] === null ? null : (string) $ligne['image'],
        ];
    }

    public function creer(
        int $categorieId,
        string $sku,
        string $nom,
        ?string $description,
        ?string $origine,
        string $libelleUnite,
        int $prixAriary,
        int $quantiteStock,
        ?string $image
    ): int {
        $this->db->runQuery(
            'INSERT INTO produits
                (id_categorie, sku, nom, description, origine, libelle_unite, prix_ariary, quantite_stock, image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$categorieId, $sku, $nom, $description, $origine, $libelleUnite, $prixAriary, $quantiteStock, $image]
        );

        return (int) $this->db->lastInsertId();
    }

    public function modifier(
        int $id,
        int $categorieId,
        string $sku,
        string $nom,
        ?string $description,
        ?string $origine,
        string $libelleUnite,
        int $prixAriary,
        int $quantiteStock,
        ?string $image
    ): void {
        $this->db->runQuery(
            'UPDATE produits
             SET id_categorie = ?, sku = ?, nom = ?, description = ?, origine = ?, libelle_unite = ?,
                 prix_ariary = ?, quantite_stock = ?, image = ?, modifie_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL AND suppression_definitive_le IS NULL AND est_actif = 1',
            [
                $categorieId,
                $sku,
                $nom,
                $description,
                $origine,
                $libelleUnite,
                $prixAriary,
                $quantiteStock,
                $image,
                $id,
            ]
        );
    }

    public function skuDisponible(string $sku, ?int $id = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM produits WHERE sku = ?';
        $parametres = [$sku];
        if ($id !== null) {
            $sql .= ' AND id <> ?';
            $parametres[] = $id;
        }

        return (int) $this->db->runQuery($sql, $parametres)->fetchColumn() === 0;
    }

    public function compterActifs(
        string $recherche = '',
        ?int $categorieId = null,
        bool $stockBas = false
    ): int
    {
        return $this->compterFiltres($recherche, $categorieId, $stockBas);
    }

    public function compterStockBas(): int
    {
        return $this->compterFiltres('', null, true);
    }

    private function compterFiltres(string $recherche, ?int $categorieId, bool $stockBas = false): int
    {
        $filtre = $this->filtreRecherche($recherche, $categorieId, $stockBas);
        $total = $this->db->runQuery(
            'SELECT COUNT(*)
             FROM produits p JOIN categories c ON c.id = p.id_categorie
             WHERE p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
               AND p.est_actif = 1 AND c.supprime_le IS NULL'
                . $filtre['sql'],
            $filtre['parametres']
        )->fetchColumn();

        return (int) $total;
    }

    /** @return list<array{id:int,nom:string}> */
    public function categoriesActives(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT id, nom FROM categories WHERE supprime_le IS NULL ORDER BY nom COLLATE NOCASE, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $categories = [];
        foreach ($lignes as $ligne) {
            $categories[] = ['id' => (int) $ligne['id'], 'nom' => (string) $ligne['nom']];
        }

        return $categories;
    }

    public function supprimer(int $id, int $acteur): bool
    {
        return $this->transitionCorbeille(
            'UPDATE produits SET supprime_le = CURRENT_TIMESTAMP, modifie_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL AND suppression_definitive_le IS NULL AND est_actif = 1
               AND EXISTS (SELECT 1 FROM categories WHERE id = produits.id_categorie AND supprime_le IS NULL)',
            $id,
            $acteur,
            'suppression'
        );
    }

    /** @return list<array{id:int,nom:string,sku:string,supprime_le:string}> */
    public function listerSupprimes(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT id, nom, sku, supprime_le FROM produits
             WHERE supprime_le IS NOT NULL AND suppression_definitive_le IS NULL
             ORDER BY supprime_le DESC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $produits = [];
        foreach ($lignes as $ligne) {
            $produits[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'sku' => (string) $ligne['sku'],
                'supprime_le' => (string) $ligne['supprime_le'],
            ];
        }
        return $produits;
    }

    public function traiterCorbeille(int $id, int $acteur, bool $restaurer): bool
    {
        $modification = $restaurer
            ? 'supprime_le = NULL'
            : 'suppression_definitive_le = CURRENT_TIMESTAMP';
        return $this->transitionCorbeille(
            'UPDATE produits SET ' . $modification . ', modifie_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NOT NULL AND suppression_definitive_le IS NULL',
            $id,
            $acteur,
            $restaurer ? 'restauration' : 'suppression_definitive'
        );
    }

    private function transitionCorbeille(string $sql, int $id, int $acteur, string $action): bool
    {
        $this->db->beginTransaction();
        try {
            if ($this->db->runQuery($sql, [$id])->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->db->runQuery(
                'INSERT INTO journaux_audit (id_acteur, action, type_entite, id_entite) VALUES (?, ?, ?, ?)',
                [$acteur, $action, 'produit', $id]
            );
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{sql:string,parametres:list<int|string>}
     */
    private function filtreRecherche(string $recherche, ?int $categorieId, bool $stockBas = false): array
    {
        $sql = '';
        $parametres = [];

        if ($stockBas) {
            $sql .= ' AND p.quantite_stock <= ' . self::SEUIL_STOCK_BAS;
        }

        if ($categorieId !== null) {
            $sql .= ' AND p.id_categorie = ?';
            $parametres[] = $categorieId;
        }

        if ($recherche !== '') {
            $motif = '%' . $recherche . '%';
            $sql .= ' AND (p.nom LIKE ? COLLATE NOCASE OR c.nom LIKE ? COLLATE NOCASE
                OR p.sku LIKE ? COLLATE NOCASE OR p.description LIKE ? COLLATE NOCASE)';
            $parametres = array_merge($parametres, [$motif, $motif, $motif, $motif]);
        }

        return ['sql' => $sql, 'parametres' => $parametres];
    }

    private function clauseTri(string $tri): string
    {
        switch ($tri) {
            case 'nom_desc':
                return 'p.nom COLLATE NOCASE DESC, p.id DESC';
            case 'prix_asc':
                return 'p.prix_ariary ASC, p.nom COLLATE NOCASE, p.id';
            case 'prix_desc':
                return 'p.prix_ariary DESC, p.nom COLLATE NOCASE, p.id';
            case 'nom_asc':
            default:
                return 'p.nom COLLATE NOCASE, p.id';
        }
    }
}
