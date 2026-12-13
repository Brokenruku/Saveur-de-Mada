<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

final class Commande extends ActiveRecord
{
    public const DELAI_RETARD_JOURS = 7;
    public const STATUTS = ['draft', 'confirmed', 'completed', 'cancelled'];
    public const LIBELLES_STATUTS = [
        'draft' => 'Brouillon',
        'confirmed' => 'Acceptée',
        'completed' => 'Terminée',
        'cancelled' => 'Annulée',
    ];
    public const TRANSITIONS = [
        'draft' => ['confirmed' => 'Accepter', 'cancelled' => 'Annuler'],
        'confirmed' => ['completed' => 'Terminer', 'cancelled' => 'Annuler'],
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'commandes');
        $this->db = $db;
    }

    public function changerStatut(
        int $id,
        string $ancienStatut,
        string $nouveauStatut,
        int $idUtilisateur
    ): bool
    {
        if (!isset(self::TRANSITIONS[$ancienStatut][$nouveauStatut])) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $miseAJour = $this->db->runQuery(
                'UPDATE commandes SET statut = ?, modifie_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND statut = ? AND supprime_le IS NULL',
                [$nouveauStatut, $id, $ancienStatut]
            );
            if ($miseAJour->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->runQuery(
                'INSERT INTO historique_statuts_commandes
                    (id_commande, ancien_statut, nouveau_statut, id_utilisateur)
                 VALUES (?, ?, ?, ?)',
                [$id, $ancienStatut, $nouveauStatut, $idUtilisateur]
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
     * @return list<array{
     *     ancien_statut:string,
     *     nouveau_statut:string,
     *     utilisateur:string,
     *     change_le:string
     * }>
     */
    public function historiqueStatuts(int $idCommande): array
    {
        $lignes = $this->db->runQuery(
            'SELECT h.ancien_statut, h.nouveau_statut, u.nom AS utilisateur, h.change_le
             FROM historique_statuts_commandes h
             JOIN utilisateurs u ON u.id = h.id_utilisateur
             WHERE h.id_commande = ?
             ORDER BY h.change_le ASC, h.id ASC',
            [$idCommande]
        )->fetchAll(PDO::FETCH_ASSOC);

        $historique = [];
        foreach ($lignes as $ligne) {
            $historique[] = [
                'ancien_statut' => (string) $ligne['ancien_statut'],
                'nouveau_statut' => (string) $ligne['nouveau_statut'],
                'utilisateur' => (string) $ligne['utilisateur'],
                'change_le' => (string) $ligne['change_le'],
            ];
        }
        return $historique;
    }

    /**
     * Crée la commande et ses lignes dans une transaction.
     * Le nom, l'unité et le prix du produit sont copiés dans chaque ligne.
     *
     * @param list<array{id_produit:int,quantite:int}> $lignes
     * @return int|null Identifiant de la commande, ou null si le client ou un produit est invalide
     */
    public function creer(int $idClient, int $creePar, ?string $notes, array $lignes): ?int
    {
        if ($lignes === []) {
            return null;
        }

        $this->db->beginTransaction();
        try {
            $client = $this->db->runQuery(
                'SELECT 1 FROM clients WHERE id = ? AND supprime_le IS NULL',
                [$idClient]
            )->fetchColumn();
            $copies = [];
            foreach ($lignes as $ligne) {
                $produit = $this->db->runQuery(
                    'SELECT p.id, p.nom, p.libelle_unite, p.prix_ariary
                     FROM produits p JOIN categories c ON c.id = p.id_categorie
                     WHERE p.id = ? AND p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
                       AND p.est_actif = 1 AND c.supprime_le IS NULL',
                    [$ligne['id_produit']]
                )->fetch(PDO::FETCH_ASSOC);
                if (!is_array($produit)) {
                    $copies = [];
                    break;
                }
                $copies[] = [$produit, $ligne['quantite']];
            }

            if ($client === false || $copies === []) {
                $this->db->rollBack();
                return null;
            } 

            $reference = 'CMD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->runQuery(
                'INSERT INTO commandes (reference, id_client, cree_par, notes) VALUES (?, ?, ?, ?)',
                [$reference, $idClient, $creePar, $notes]
            );
            $idCommande = (int) $this->db->lastInsertId();

            foreach ($copies as [$produit, $quantite]) {
                $this->db->runQuery(
                    'INSERT INTO lignes_commande
                        (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $idCommande,
                        (int) $produit['id'],
                        (string) $produit['nom'],
                        (string) $produit['libelle_unite'],
                        $quantite,
                        (int) $produit['prix_ariary'],
                    ]
                );
            }

            $this->db->commit();
            return $idCommande;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Met à jour une commande uniquement tant qu'elle est en brouillon.
     *
     * @param list<array{id_produit:int,quantite:int}> $lignes
     */
    public function modifierBrouillon(int $id, int $idClient, ?string $notes, array $lignes): bool
    {
        if ($lignes === []) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $brouillon = $this->db->runQuery(
                "SELECT 1 FROM commandes WHERE id = ? AND statut = 'draft' AND supprime_le IS NULL",
                [$id]
            )->fetchColumn();
            $client = $this->db->runQuery(
                'SELECT 1 FROM clients WHERE id = ? AND supprime_le IS NULL',
                [$idClient]
            )->fetchColumn();
            if ($brouillon === false || $client === false) {
                $this->db->rollBack();
                return false;
            }

            $copies = [];
            foreach ($lignes as $ligne) {
                $produit = $this->db->runQuery(
                    'SELECT p.id, p.nom, p.libelle_unite, p.prix_ariary
                     FROM produits p JOIN categories c ON c.id = p.id_categorie
                     WHERE p.id = ? AND p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
                       AND p.est_actif = 1 AND c.supprime_le IS NULL',
                    [$ligne['id_produit']]
                )->fetch(PDO::FETCH_ASSOC);
                if (!is_array($produit)) {
                    $this->db->rollBack();
                    return false;
                }
                $copies[] = [$produit, $ligne['quantite']];
            }

            $resultat = $this->db->runQuery(
                "UPDATE commandes
                 SET id_client = ?, notes = ?, modifie_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND statut = 'draft' AND supprime_le IS NULL",
                [$idClient, $notes, $id]
            );
            if ($resultat->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->runQuery('DELETE FROM lignes_commande WHERE id_commande = ?', [$id]);
            foreach ($copies as [$produit, $quantite]) {
                $this->db->runQuery(
                    'INSERT INTO lignes_commande
                        (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $id,
                        (int) $produit['id'],
                        (string) $produit['nom'],
                        (string) $produit['libelle_unite'],
                        $quantite,
                        (int) $produit['prix_ariary'],
                    ]
                );
            }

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
     * @return list<array{id:int,reference:string,statut:string,commande_le:string,client:string,total:int}>
     */
    public function lister(
        string $statut = 'tous',
        string $tri = 'date_desc',
        ?int $limite = null,
        int $decalage = 0,
        bool $enRetard = false
    ): array
    {
        $filtre = $this->filtreStatut($statut, $enRetard);
        $ordre = $tri === 'date_asc' ? 'c.commande_le ASC, c.id ASC' : 'c.commande_le DESC, c.id DESC';
        $sql = 'SELECT c.id, c.reference, c.statut, c.commande_le, cl.nom AS client,
                       COALESCE(SUM(l.quantite * l.prix_unitaire_ariary), 0) AS total
                FROM commandes c
                JOIN clients cl ON cl.id = c.id_client
                LEFT JOIN lignes_commande l ON l.id_commande = c.id
                WHERE c.supprime_le IS NULL' . $filtre['sql'] . '
                GROUP BY c.id
                ORDER BY ' . $ordre;
        $parametres = $filtre['parametres'];
        if ($limite !== null) {
            $sql .= ' LIMIT ? OFFSET ?';
            $parametres[] = $limite;
            $parametres[] = $decalage;
        }

        $lignes = $this->db->runQuery(
            $sql,
            $parametres
        )->fetchAll(PDO::FETCH_ASSOC);

        $commandes = [];
        foreach ($lignes as $ligne) {
            $commandes[] = [
                'id' => (int) $ligne['id'],
                'reference' => (string) $ligne['reference'],
                'statut' => (string) $ligne['statut'],
                'commande_le' => (string) $ligne['commande_le'],
                'client' => (string) $ligne['client'],
                'total' => (int) $ligne['total'],
            ];
        }
        return $commandes;
    }

    public function compterActives(string $statut = 'tous', bool $enRetard = false): int
    {
        $filtre = $this->filtreStatut($statut, $enRetard);
        $total = $this->db->runQuery(
            'SELECT COUNT(*) FROM commandes c WHERE c.supprime_le IS NULL' . $filtre['sql'],
            $filtre['parametres']
        )->fetchColumn();

        return (int) $total;
    }

    /**
     * @return array{chiffre_affaires:int,nombre_commandes:int,panier_moyen:int}
     */
    public function indicateursTermines(string $dateDebut, string $dateFin): array
    {
        $ligne = $this->db->runQuery(
            "SELECT COUNT(DISTINCT c.id) AS nombre_commandes,
                    COALESCE(SUM(l.quantite * l.prix_unitaire_ariary), 0) AS chiffre_affaires
             FROM commandes c
             LEFT JOIN lignes_commande l ON l.id_commande = c.id
             WHERE c.statut = 'completed' AND c.supprime_le IS NULL
               AND date(c.commande_le) BETWEEN date(?) AND date(?)",
            [$dateDebut, $dateFin]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            throw new RuntimeException('Impossible de calculer les indicateurs des commandes.');
        }

        $nombreCommandes = (int) $ligne['nombre_commandes'];
        $chiffreAffaires = (int) $ligne['chiffre_affaires'];

        return [
            'chiffre_affaires' => $chiffreAffaires,
            'nombre_commandes' => $nombreCommandes,
            'panier_moyen' => $nombreCommandes === 0
                ? 0
                : (int) round($chiffreAffaires / $nombreCommandes),
        ];
    }

    /**
     * @return array<string,int>
     */
    public function compterParStatutEntre(string $dateDebut, string $dateFin): array
    {
        $lignes = $this->db->runQuery(
            'SELECT statut, COUNT(*) AS total
             FROM commandes
             WHERE supprime_le IS NULL AND date(commande_le) BETWEEN date(?) AND date(?)
             GROUP BY statut',
            [$dateDebut, $dateFin]
        )->fetchAll(PDO::FETCH_ASSOC);

        $totaux = array_fill_keys(self::STATUTS, 0);
        foreach ($lignes as $ligne) {
            $statut = (string) $ligne['statut'];
            if (array_key_exists($statut, $totaux)) {
                $totaux[$statut] = (int) $ligne['total'];
            }
        }

        return $totaux;
    }

    /**
     * @return list<array{date:string,chiffre_affaires:int}>
     */
    public function chiffreAffairesParJour(string $dateDebut, string $dateFin): array
    {
        $lignes = $this->db->runQuery(
            "SELECT date(c.commande_le) AS date,
                    COALESCE(SUM(l.quantite * l.prix_unitaire_ariary), 0) AS chiffre_affaires
             FROM commandes c
             JOIN lignes_commande l ON l.id_commande = c.id
             WHERE c.statut = 'completed' AND c.supprime_le IS NULL
               AND date(c.commande_le) BETWEEN date(?) AND date(?)
             GROUP BY date(c.commande_le)
             ORDER BY date(c.commande_le)",
            [$dateDebut, $dateFin]
        )->fetchAll(PDO::FETCH_ASSOC);

        $resultat = [];
        foreach ($lignes as $ligne) {
            $resultat[] = [
                'date' => (string) $ligne['date'],
                'chiffre_affaires' => (int) $ligne['chiffre_affaires'],
            ];
        }

        return $resultat;
    }

    /**
     * @return array{sql:string,parametres:list<string>}
     */
    private function filtreStatut(string $statut, bool $enRetard = false): array
    {
        $sql = '';
        $parametres = [];
        if (!in_array($statut, self::STATUTS, true)) {
            $statut = 'tous';
        }
        if ($statut !== 'tous') {
            $sql .= ' AND c.statut = ?';
            $parametres[] = $statut;
        }
        if ($enRetard) {
            $sql .= " AND c.statut IN ('draft', 'confirmed')
                      AND datetime(c.commande_le) <= datetime('now', '-" . self::DELAI_RETARD_JOURS . " days')";
        }

        return ['sql' => $sql, 'parametres' => $parametres];
    }

    /** @return array{id:int,reference:string,statut:string,commande_le:string,notes:?string,id_client:int,client:string,createur:string,total:int}|null */
    public function trouverActive(int $id): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT c.id, c.reference, c.statut, c.commande_le, c.notes, c.id_client,
                    cl.nom AS client, u.nom AS createur,
                    COALESCE((SELECT SUM(quantite * prix_unitaire_ariary)
                              FROM lignes_commande WHERE id_commande = c.id), 0) AS total
             FROM commandes c
             JOIN clients cl ON cl.id = c.id_client
             JOIN utilisateurs u ON u.id = c.cree_par
             WHERE c.id = ? AND c.supprime_le IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'reference' => (string) $ligne['reference'],
            'statut' => (string) $ligne['statut'],
            'commande_le' => (string) $ligne['commande_le'],
            'notes' => $ligne['notes'] === null ? null : (string) $ligne['notes'],
            'id_client' => (int) $ligne['id_client'],
            'client' => (string) $ligne['client'],
            'createur' => (string) $ligne['createur'],
            'total' => (int) $ligne['total'],
        ];
    }

    /** @return list<array{nom_produit:string,libelle_unite:string,quantite:int,prix_unitaire_ariary:int,sous_total:int}> */
    public function lignes(int $idCommande): array
    {
        $lignes = $this->db->runQuery(
            'SELECT nom_produit, libelle_unite, quantite, prix_unitaire_ariary
             FROM lignes_commande WHERE id_commande = ? ORDER BY id',
            [$idCommande]
        )->fetchAll(PDO::FETCH_ASSOC);

        $resultat = [];
        foreach ($lignes as $ligne) {
            $quantite = (int) $ligne['quantite'];
            $prix = (int) $ligne['prix_unitaire_ariary'];
            $resultat[] = [
                'nom_produit' => (string) $ligne['nom_produit'],
                'libelle_unite' => (string) $ligne['libelle_unite'],
                'quantite' => $quantite,
                'prix_unitaire_ariary' => $prix,
                'sous_total' => $quantite * $prix,
            ];
        }
        return $resultat;
    }

    /** @return list<array{id_produit:int,quantite:int}> */
    public function lignesPourModification(int $idCommande): array
    {
        $lignes = $this->db->runQuery(
            'SELECT id_produit, quantite FROM lignes_commande WHERE id_commande = ? ORDER BY id',
            [$idCommande]
        )->fetchAll(PDO::FETCH_ASSOC);

        $resultat = [];
        foreach ($lignes as $ligne) {
            $resultat[] = [
                'id_produit' => (int) $ligne['id_produit'],
                'quantite' => (int) $ligne['quantite'],
            ];
        }

        return $resultat;
    }

    /** @return list<array{id:int,nom:string,libelle_unite:string,prix_ariary:int}> */
    public function produitsCommandables(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT p.id, p.nom, p.libelle_unite, p.prix_ariary
             FROM produits p JOIN categories c ON c.id = p.id_categorie
             WHERE p.supprime_le IS NULL AND p.suppression_definitive_le IS NULL
               AND p.est_actif = 1 AND c.supprime_le IS NULL
             ORDER BY p.nom, p.id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $produits = [];
        foreach ($lignes as $ligne) {
            $produits[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'libelle_unite' => (string) $ligne['libelle_unite'],
                'prix_ariary' => (int) $ligne['prix_ariary'],
            ];
        }
        return $produits;
    }
}
