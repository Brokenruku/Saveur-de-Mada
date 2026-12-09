<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class Utilisateur extends ActiveRecord
{
    public const ROLES_COMPTE = ['user', 'manager', 'admin'];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'utilisateurs');
        $this->db = $db;
    }

    public function creer(string $nom, string $email, string $motDePasseHash, string $codeRole): bool
    {
        if (!in_array($codeRole, self::ROLES_COMPTE, true)) {
            throw new InvalidArgumentException('Le rôle choisi est invalide.');
        }
        $role = $this->db->runQuery('SELECT id FROM roles WHERE code = ?', [$codeRole])->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Le rôle choisi est absent de la base.');
        }

        $resultat = $this->db->runQuery(
            'INSERT INTO utilisateurs (id_role, nom, email, mot_de_passe_hash)
             VALUES (?, ?, ?, ?) ON CONFLICT(email) DO NOTHING',
            [(int) $role, $nom, $email, $motDePasseHash]
        );
        return $resultat->rowCount() === 1;
    }

    public function attribuerRole(string $email, string $codeRole): bool
    {
        $role = $this->db->runQuery('SELECT id FROM roles WHERE code = ?', [$codeRole])->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Le rôle demandé est absent de la base.');
        }

        $resultat = $this->db->runQuery(
            'UPDATE utilisateurs SET id_role = ?, modifie_le = CURRENT_TIMESTAMP
             WHERE email = ? AND est_actif = 1 AND supprime_le IS NULL',
            [(int) $role, $email]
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

    public function hashMotDePasseActif(int $id): ?string
    {
        $hash = $this->db->runQuery(
            'SELECT mot_de_passe_hash FROM utilisateurs
             WHERE id = ? AND est_actif = 1 AND supprime_le IS NULL',
            [$id]
        )->fetchColumn();

        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    public function emailDisponible(string $email, int $id): bool
    {
        $total = $this->db->runQuery(
            'SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?',
            [$email, $id]
        )->fetchColumn();

        return (int) $total === 0;
    }

    public function modifierCompte(
        int $id,
        string $nom,
        string $email,
        string $hashActuel,
        ?string $nouveauHash
    ): bool {
        if ($nouveauHash === null) {
            $resultat = $this->db->runQuery(
                'UPDATE utilisateurs
                 SET nom = ?, email = ?, modifie_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND est_actif = 1 AND supprime_le IS NULL AND mot_de_passe_hash = ?
                   AND NOT EXISTS (
                       SELECT 1 FROM utilisateurs AS autre WHERE autre.email = ? AND autre.id <> ?
                   )',
                [$nom, $email, $id, $hashActuel, $email, $id]
            );
        } else {
            $resultat = $this->db->runQuery(
                'UPDATE utilisateurs
                 SET nom = ?, email = ?, mot_de_passe_hash = ?, modifie_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND est_actif = 1 AND supprime_le IS NULL AND mot_de_passe_hash = ?
                   AND NOT EXISTS (
                       SELECT 1 FROM utilisateurs AS autre WHERE autre.email = ? AND autre.id <> ?
                   )',
                [$nom, $email, $nouveauHash, $id, $hashActuel, $email, $id]
            );
        }

        return $resultat->rowCount() === 1;
    }
}
