<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use Throwable;

final class ReinitialisationMotDePasse extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'jetons_utilisateur');
        $this->db = $db;
    }

    public function creerDemande(string $email, string $ip, string $jetonHash): bool
    {
        $emailHash = hash('sha256', $email);
        $ipHash = hash('sha256', $ip);
        $this->db->beginTransaction();
        try {
            $this->db->runQuery("DELETE FROM demandes_reinitialisation WHERE cree_le < datetime('now', '-1 day')");
            $enregistrement = $this->db->runQuery(
                "INSERT INTO demandes_reinitialisation (email_hash, ip_hash)
                 SELECT ?, ?
                 WHERE (SELECT COUNT(*) FROM demandes_reinitialisation
                        WHERE email_hash = ? AND cree_le >= datetime('now', '-15 minutes')) < 3
                   AND (SELECT COUNT(*) FROM demandes_reinitialisation
                        WHERE ip_hash = ? AND cree_le >= datetime('now', '-15 minutes')) < 30",
                [$emailHash, $ipHash, $emailHash, $ipHash]
            );
            if ($enregistrement->rowCount() !== 1) {
                $this->db->commit();
                return false;
            }

            $utilisateur = $this->db->runQuery(
                'SELECT id FROM utilisateurs WHERE email = ? AND est_actif = 1 AND supprime_le IS NULL',
                [$email]
            )->fetchColumn();
            if ($utilisateur === false) {
                $this->db->commit();
                return false;
            }
            $id = (int) $utilisateur;
            $this->db->runQuery(
                "UPDATE jetons_utilisateur SET utilise_le = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = ? AND objectif = 'password_reset' AND utilise_le IS NULL",
                [$id]
            );
            $this->db->runQuery(
                "INSERT INTO jetons_utilisateur (id_utilisateur, objectif, jeton_hash, expire_le)
                 VALUES (?, 'password_reset', ?, datetime('now', '+30 minutes'))",
                [$id, $jetonHash]
            );
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function jetonValide(string $jetonHash): bool
    {
        return $this->db->runQuery(
            "SELECT 1 FROM jetons_utilisateur j JOIN utilisateurs u ON u.id = j.id_utilisateur
             WHERE j.jeton_hash = ? AND j.objectif = 'password_reset' AND j.utilise_le IS NULL
               AND j.expire_le > CURRENT_TIMESTAMP AND u.est_actif = 1 AND u.supprime_le IS NULL",
            [$jetonHash]
        )->fetchColumn() !== false;
    }

    public function reinitialiser(string $jetonHash, string $motDePasseHash): bool
    {
        $this->db->beginTransaction();
        try {
            $id = $this->db->runQuery(
                "SELECT j.id_utilisateur FROM jetons_utilisateur j JOIN utilisateurs u ON u.id = j.id_utilisateur
                 WHERE j.jeton_hash = ? AND j.objectif = 'password_reset' AND j.utilise_le IS NULL
                   AND j.expire_le > CURRENT_TIMESTAMP AND u.est_actif = 1 AND u.supprime_le IS NULL",
                [$jetonHash]
            )->fetchColumn();
            if ($id === false) {
                $this->db->rollBack();
                return false;
            }
            $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe_hash = ?, modifie_le = CURRENT_TIMESTAMP WHERE id = ?',
                [$motDePasseHash, (int) $id]
            );
            $this->db->runQuery(
                "UPDATE jetons_utilisateur SET utilise_le = CURRENT_TIMESTAMP
                 WHERE id_utilisateur = ? AND objectif = 'password_reset' AND utilise_le IS NULL",
                [(int) $id]
            );
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
