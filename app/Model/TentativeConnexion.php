<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

final class TentativeConnexion extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'tentatives_connexion');
        $this->db = $db;
    }

    /** @return array{identifiant:int,ip:int} */
    public function compterEchecsRecents(string $identifiantHash, string $ipHash): array
    {
        $ligne = $this->db->runQuery(
            "SELECT
                SUM(CASE WHEN identifiant_hash = ? THEN 1 ELSE 0 END) AS par_identifiant,
                SUM(CASE WHEN adresse_ip_hash = ? THEN 1 ELSE 0 END) AS par_ip
             FROM tentatives_connexion
             WHERE reussie = 0 AND tente_le >= datetime('now', '-15 minutes')",
            [$identifiantHash, $ipHash]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            throw new RuntimeException('Impossible de compter les tentatives de connexion.');
        }

        return ['identifiant' => (int) $ligne['par_identifiant'], 'ip' => (int) $ligne['par_ip']];
    }

    public function enregistrer(string $identifiantHash, string $ipHash, bool $reussie): void
    {
        $this->db->runQuery(
            'INSERT INTO tentatives_connexion (identifiant_hash, adresse_ip_hash, reussie) VALUES (?, ?, ?)',
            [$identifiantHash, $ipHash, $reussie ? 1 : 0]
        );
    }
}
