<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

final class Utilisateur extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'utilisateurs');
        $this->db = $db;
    }

    public function creer(string $nom, string $email, string $motDePasseHash): bool
    {
        $role = $this->db->runQuery("SELECT id FROM roles WHERE code = 'user'")->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Le rôle utilisateur est absent de la base.');
        }

        $resultat = $this->db->runQuery(
            'INSERT INTO utilisateurs (id_role, nom, email, mot_de_passe_hash)
             VALUES (?, ?, ?, ?) ON CONFLICT(email) DO NOTHING',
            [(int) $role, $nom, $email, $motDePasseHash]
        );
        return $resultat->rowCount() === 1;
    }

    /** @return array{id:int,mot_de_passe_hash:string|null}|null */
    public function trouverPourConnexion(string $email): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT id, mot_de_passe_hash FROM utilisateurs
             WHERE email = ? AND est_actif = 1 AND supprime_le IS NULL',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'mot_de_passe_hash' => is_string($ligne['mot_de_passe_hash']) ? $ligne['mot_de_passe_hash'] : null,
        ];
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function trouverActifParId(int $id): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT u.id, u.nom, u.email, r.code AS role
             FROM utilisateurs u JOIN roles r ON r.id = u.id_role
             WHERE u.id = ? AND u.est_actif = 1 AND u.supprime_le IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'nom' => (string) $ligne['nom'],
            'email' => (string) $ligne['email'],
            'role' => (string) $ligne['role'],
        ];
    }
}
