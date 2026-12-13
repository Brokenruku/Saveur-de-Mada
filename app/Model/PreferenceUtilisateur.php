<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use InvalidArgumentException;
use PDO;

final class PreferenceUtilisateur extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'preferences_utilisateur');
        $this->db = $db;
    }

    /** @return array{langue:string,notifications_activees:bool} */
    public function lire(int $id): array
    {
        $ligne = $this->db->runQuery(
            'SELECT langue, notifications_activees FROM preferences_utilisateur WHERE id_utilisateur = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'langue' => is_array($ligne) && in_array($ligne['langue'], ['fr', 'mg'], true)
                ? $ligne['langue'] : 'fr',
            'notifications_activees' => !is_array($ligne) || (int) $ligne['notifications_activees'] === 1,
        ];
    }

    public function enregistrer(int $id, string $langue, bool $notifications): void
    {
        if (!in_array($langue, ['fr', 'mg'], true)) {
            throw new InvalidArgumentException('Langue invalide.');
        }
        $this->db->runQuery(
            'INSERT INTO preferences_utilisateur (id_utilisateur, langue, notifications_activees)
             VALUES (?, ?, ?)
             ON CONFLICT(id_utilisateur) DO UPDATE SET langue = excluded.langue,
                 notifications_activees = excluded.notifications_activees',
            [$id, $langue, $notifications ? 1 : 0]
        );
    }
}
