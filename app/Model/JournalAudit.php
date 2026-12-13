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

    public function compter(): int
    {
        return (int) $this->db->runQuery('SELECT COUNT(*) FROM journaux_audit')->fetchColumn();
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
    public function lister(int $limite, int $decalage): array
    {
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
             ORDER BY j.cree_le DESC, j.id DESC
             LIMIT ? OFFSET ?',
            [$limite, $decalage]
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
}
