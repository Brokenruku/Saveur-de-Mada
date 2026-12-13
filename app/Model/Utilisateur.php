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

    public function attribuerRole(string $email, string $codeRole, ?int $acteur = null): bool
    {
        if (!in_array($codeRole, self::ROLES_COMPTE, true)) {
            throw new InvalidArgumentException('Le rôle demandé est invalide.');
        }

        $role = $this->db->runQuery('SELECT id FROM roles WHERE code = ?', [$codeRole])->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Le rôle demandé est absent de la base.');
        }

        $utilisateur = $this->db->runQuery(
            'SELECT id, est_actif FROM utilisateurs
             WHERE email = ? AND est_actif = 1 AND supprime_le IS NULL',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);
        return is_array($utilisateur)
            && $this->modifierAcces(
                (int) $utilisateur['id'],
                $codeRole,
                (int) $utilisateur['est_actif'] === 1,
                $acteur
            );
    }

    /** @return list<array{id:int,nom:string,email:string,role:string,est_actif:bool,cree_le:string}> */
    public function listerPourGestion(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT u.id, u.nom, u.email, r.code AS role, u.est_actif, u.cree_le
             FROM utilisateurs u
             JOIN roles r ON r.id = u.id_role
             WHERE u.supprime_le IS NULL
             ORDER BY u.nom COLLATE NOCASE, u.id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $utilisateurs = [];
        foreach ($lignes as $ligne) {
            $utilisateurs[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'email' => (string) $ligne['email'],
                'role' => (string) $ligne['role'],
                'est_actif' => (int) $ligne['est_actif'] === 1,
                'cree_le' => (string) $ligne['cree_le'],
            ];
        }

        return $utilisateurs;
    }

    public function modifierAcces(int $id, string $codeRole, bool $actif, ?int $acteur = null): bool
    {
        if (!in_array($codeRole, self::ROLES_COMPTE, true)) {
            throw new InvalidArgumentException('Le rôle demandé est invalide.');
        }

        $role = $this->db->runQuery('SELECT id FROM roles WHERE code = ?', [$codeRole])->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Le rôle demandé est absent de la base.');
        }

        $conserveAdministrateur = $codeRole === 'admin' && $actif ? 1 : 0;
        $this->db->beginTransaction();
        try {
            $rolePrecedent = $this->db->runQuery(
                'SELECT r.code FROM utilisateurs u JOIN roles r ON r.id = u.id_role
                 WHERE u.id = ? AND u.supprime_le IS NULL',
                [$id]
            )->fetchColumn();
            if (!is_string($rolePrecedent)) {
                $this->db->rollBack();
                return false;
            }

            $resultat = $this->db->runQuery(
                'UPDATE utilisateurs
                 SET id_role = ?, est_actif = ?, modifie_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND supprime_le IS NULL
                   AND (
                       ? = 1
                       OR NOT EXISTS (
                           SELECT 1 FROM roles role_actuel
                           WHERE role_actuel.id = utilisateurs.id_role AND role_actuel.code = \'admin\'
                       )
                       OR EXISTS (
                           SELECT 1 FROM utilisateurs autre
                           JOIN roles role_autre ON role_autre.id = autre.id_role
                           WHERE autre.id <> utilisateurs.id AND autre.est_actif = 1
                             AND autre.supprime_le IS NULL AND role_autre.code = \'admin\'
                       )
                   )',
                [(int) $role, $actif ? 1 : 0, $id, $conserveAdministrateur]
            );
            if ($resultat->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            if ($rolePrecedent !== $codeRole) {
                $details = json_encode([
                    'ancien_role' => $rolePrecedent,
                    'nouveau_role' => $codeRole,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $this->db->runQuery(
                    'INSERT INTO journaux_audit
                        (id_acteur, action, type_entite, id_entite, details)
                     VALUES (?, ?, ?, ?, ?)',
                    [$acteur, 'changement_role', 'utilisateur', $id, $details]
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

    public function compterActifs(): int
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM utilisateurs WHERE est_actif = 1 AND supprime_le IS NULL'
        )->fetchColumn();
    }

    /** @return array{id:int,mot_de_passe_hash:string|null,email_verifie:bool}|null */
    public function trouverPourConnexion(string $email): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT id, mot_de_passe_hash, email_verifie_le FROM utilisateurs
             WHERE email = ? AND est_actif = 1 AND supprime_le IS NULL',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'mot_de_passe_hash' => is_string($ligne['mot_de_passe_hash']) ? $ligne['mot_de_passe_hash'] : null,
            'email_verifie' => $ligne['email_verifie_le'] !== null,
        ];
    }

    /** @return array{id:int,nom:string,email:string}|null */
    public function trouverEnAttenteEmail(string $email): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT id, nom, email FROM utilisateurs
             WHERE email = ? AND email_verifie_le IS NULL AND est_actif = 1 AND supprime_le IS NULL',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'nom' => (string) $ligne['nom'],
            'email' => (string) $ligne['email'],
        ];
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function trouverActifParId(int $id): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT u.id, u.nom, u.email, r.code AS role
             FROM utilisateurs u JOIN roles r ON r.id = u.id_role
             WHERE u.id = ? AND u.est_actif = 1 AND u.supprime_le IS NULL
               AND u.email_verifie_le IS NOT NULL',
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

    public function modifierProfil(
        int $id,
        string $nom,
        string $hashActuel,
        ?string $nouveauHash
    ): bool {
        $this->db->beginTransaction();
        try {
            if ($nouveauHash === null) {
                $resultat = $this->db->runQuery(
                    'UPDATE utilisateurs
                     SET nom = ?, modifie_le = CURRENT_TIMESTAMP
                     WHERE id = ? AND est_actif = 1 AND supprime_le IS NULL
                       AND email_verifie_le IS NOT NULL AND mot_de_passe_hash = ?',
                    [$nom, $id, $hashActuel]
                );
            } else {
                $resultat = $this->db->runQuery(
                    'UPDATE utilisateurs
                     SET nom = ?, mot_de_passe_hash = ?, modifie_le = CURRENT_TIMESTAMP
                     WHERE id = ? AND est_actif = 1 AND supprime_le IS NULL
                       AND email_verifie_le IS NOT NULL AND mot_de_passe_hash = ?',
                    [$nom, $nouveauHash, $id, $hashActuel]
                );
            }

            $modifie = $resultat->rowCount() === 1;
            if ($modifie) {
                $this->db->runQuery(
                    "UPDATE jetons_utilisateur SET utilise_le = CURRENT_TIMESTAMP
                     WHERE id_utilisateur = ? AND objectif = 'password_reset' AND utilise_le IS NULL",
                    [$id]
                );
            }
            $this->db->commit();
            return $modifie;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
