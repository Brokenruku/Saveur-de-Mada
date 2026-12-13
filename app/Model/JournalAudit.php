<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;

final class JournalAudit extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'journaux_audit');
        $this->db = $db;
    }

    public function compter(
        ?string $action = null,
        ?int $acteur = null,
        ?string $dateDebut = null,
        ?string $dateFin = null
    ): int
    {
        [$where, $parametres] = $this->filtres($action, $acteur, $dateDebut, $dateFin);

        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM journaux_audit j' . $where,
            $parametres
        )->fetchColumn();
    }

    /**
     * @return list<string>
     */
    public function actions(): array
    {
        return $this->db->runQuery(
            'SELECT DISTINCT action FROM journaux_audit ORDER BY action'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return list<array{id:int,nom:string}>
     */
    public function acteurs(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT DISTINCT u.id, u.nom
             FROM journaux_audit j
             JOIN utilisateurs u ON u.id = j.id_acteur
             ORDER BY u.nom COLLATE NOCASE, u.id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $acteurs = [];
        foreach ($lignes as $ligne) {
            $acteurs[] = ['id' => (int) $ligne['id'], 'nom' => (string) $ligne['nom']];
        }

        return $acteurs;
    }

    /**
     * @return list<array{
     *     id:int,
     *     acteur:?string,
     *     action:string,
     *     type_entite:string,
     *     id_entite:int,
     *     entite:?string,
     *     details:?string,
     *     cree_le:string
     * }>
     */
    public function lister(
        int $limite,
        int $decalage,
        ?string $action = null,
        ?int $acteur = null,
        ?string $dateDebut = null,
        ?string $dateFin = null
    ): array
    {
        [$where, $parametres] = $this->filtres($action, $acteur, $dateDebut, $dateFin);
        $lignes = $this->db->runQuery(
            'SELECT j.id, j.action, j.type_entite, j.id_entite, j.details, j.cree_le,
                    CASE WHEN acteur.id IS NULL THEN NULL
                         ELSE acteur.nom || \' (\' || acteur.email || \')\' END AS acteur,
                    CASE j.type_entite
                        WHEN \'utilisateur\' THEN utilisateur_cible.nom
                        WHEN \'client\' THEN client_cible.nom
                        WHEN \'produit\' THEN produit_cible.nom
                        ELSE NULL
                    END AS entite
             FROM journaux_audit j
             LEFT JOIN utilisateurs acteur ON acteur.id = j.id_acteur
             LEFT JOIN utilisateurs utilisateur_cible
                ON j.type_entite = \'utilisateur\' AND utilisateur_cible.id = j.id_entite
             LEFT JOIN clients client_cible
                ON j.type_entite = \'client\' AND client_cible.id = j.id_entite
             LEFT JOIN produits produit_cible
                ON j.type_entite = \'produit\' AND produit_cible.id = j.id_entite
             ' . $where . '
             ORDER BY j.cree_le DESC, j.id DESC
             LIMIT ? OFFSET ?',
            array_merge($parametres, [$limite, $decalage])
        )->fetchAll(PDO::FETCH_ASSOC);

        $journal = [];
        foreach ($lignes as $ligne) {
            $journal[] = [
                'id' => (int) $ligne['id'],
                'acteur' => $ligne['acteur'] === null ? null : (string) $ligne['acteur'],
                'action' => (string) $ligne['action'],
                'type_entite' => (string) $ligne['type_entite'],
                'id_entite' => (int) $ligne['id_entite'],
                'entite' => $ligne['entite'] === null ? null : (string) $ligne['entite'],
                'details' => $ligne['details'] === null ? null : (string) $ligne['details'],
                'cree_le' => (string) $ligne['cree_le'],
            ];
        }

        return $journal;
    }

    /**
     * @return array{0:string,1:list<mixed>}
     */
    private function filtres(
        ?string $action,
        ?int $acteur,
        ?string $dateDebut,
        ?string $dateFin
    ): array {
        $conditions = [];
        $parametres = [];
        if ($action !== null) {
            $conditions[] = 'j.action = ?';
            $parametres[] = $action;
        }
        if ($acteur !== null) {
            $conditions[] = 'j.id_acteur = ?';
            $parametres[] = $acteur;
        }
        if ($dateDebut !== null) {
            $conditions[] = 'j.cree_le >= ?';
            $parametres[] = $dateDebut . ' 00:00:00';
        }
        if ($dateFin !== null) {
            $conditions[] = 'j.cree_le < date(?, \'+1 day\')';
            $parametres[] = $dateFin;
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parametres];
    }
}
