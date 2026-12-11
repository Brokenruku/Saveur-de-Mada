<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use Throwable;

final class JetonUtilisateur extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'jetons_utilisateur');
        $this->db = $db;
    }

    public function creerVerificationEmail(int $id, string $email, string $ip, string $jetonHash): bool
    {
        $this->db->beginTransaction();
        try {
            if (!$this->limiteDemande($email, $ip)) {
                $this->db->commit();
                return false;
            }
            $enAttente = $this->db->runQuery(
                'SELECT 1 FROM utilisateurs
                 WHERE id = ? AND email = ? AND email_verifie_le IS NULL
                   AND est_actif = 1 AND supprime_le IS NULL',
                [$id, $email]
            )->fetchColumn();
            if ($enAttente === false) {
                $this->db->commit();
                return false;
            }

            $this->invaliderPrecedents($id, 'email_verification');
            $this->inserer($id, 'email_verification', $jetonHash, null);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function creerChangementEmail(int $id, string $email, string $ip, string $jetonHash): bool
    {
        $this->db->beginTransaction();
        try {
            if (!$this->limiteDemande($email, $ip) || !$this->emailDisponible($email, $id)) {
                $this->db->commit();
                return false;
            }
            $actif = $this->db->runQuery(
                'SELECT 1 FROM utilisateurs
                 WHERE id = ? AND email_verifie_le IS NOT NULL
                   AND est_actif = 1 AND supprime_le IS NULL',
                [$id]
            )->fetchColumn();
            if ($actif === false) {
                $this->db->commit();
                return false;
            }

            $this->invaliderPrecedents($id, 'email_change');
            $this->inserer($id, 'email_change', $jetonHash, $email);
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
            'SELECT 1 FROM jetons_utilisateur j
             JOIN utilisateurs u ON u.id = j.id_utilisateur
             WHERE j.jeton_hash = ? AND j.objectif IN (\'email_verification\', \'email_change\')
               AND j.utilise_le IS NULL AND j.expire_le > CURRENT_TIMESTAMP
               AND ((j.objectif = \'email_verification\' AND u.email_verifie_le IS NULL)
                    OR (j.objectif = \'email_change\' AND u.email_verifie_le IS NOT NULL))
               AND u.est_actif = 1 AND u.supprime_le IS NULL',
            [$jetonHash]
        )->fetchColumn() !== false;
    }

    public function confirmer(string $jetonHash): bool
    {
        $this->db->beginTransaction();
        try {
            $ligne = $this->db->runQuery(
                'SELECT j.id, j.id_utilisateur, j.objectif, j.nouvel_email
                 FROM jetons_utilisateur j
                 JOIN utilisateurs u ON u.id = j.id_utilisateur
                 WHERE j.jeton_hash = ? AND j.objectif IN (\'email_verification\', \'email_change\')
                   AND j.utilise_le IS NULL AND j.expire_le > CURRENT_TIMESTAMP
                   AND ((j.objectif = \'email_verification\' AND u.email_verifie_le IS NULL)
                        OR (j.objectif = \'email_change\' AND u.email_verifie_le IS NOT NULL))
                   AND u.est_actif = 1 AND u.supprime_le IS NULL',
                [$jetonHash]
            )->fetch(PDO::FETCH_ASSOC);
            if (!is_array($ligne)) {
                $this->db->rollBack();
                return false;
            }

            $id = (int) $ligne['id_utilisateur'];
            $reservation = $this->db->runQuery(
                'UPDATE jetons_utilisateur SET utilise_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND utilise_le IS NULL AND expire_le > CURRENT_TIMESTAMP',
                [(int) $ligne['id']]
            );
            if ($reservation->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            if ($ligne['objectif'] === 'email_verification') {
                $resultat = $this->db->runQuery(
                    'UPDATE utilisateurs SET email_verifie_le = CURRENT_TIMESTAMP, modifie_le = CURRENT_TIMESTAMP
                     WHERE id = ? AND email_verifie_le IS NULL AND est_actif = 1 AND supprime_le IS NULL',
                    [$id]
                );
            } else {
                $email = (string) $ligne['nouvel_email'];
                $resultat = $this->db->runQuery(
                    'UPDATE utilisateurs
                     SET email = ?, email_verifie_le = CURRENT_TIMESTAMP, modifie_le = CURRENT_TIMESTAMP
                     WHERE id = ? AND email_verifie_le IS NOT NULL AND est_actif = 1 AND supprime_le IS NULL
                       AND NOT EXISTS (
                           SELECT 1 FROM utilisateurs autre WHERE autre.email = ? AND autre.id <> ?
                       )',
                    [$email, $id, $email, $id]
                );
            }

            if ($resultat->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->invaliderPrecedents($id, (string) $ligne['objectif']);
            $this->db->commit();
            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $driverCode = $e->errorInfo[1] ?? null;
            if ($e->getCode() === '23000' || $driverCode === 19) {
                return false;
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function limiteDemande(string $email, string $ip): bool
    {
        $emailHash = hash('sha256', strtolower($email));
        $ipHash = hash('sha256', $ip);
        $this->db->runQuery(
            "DELETE FROM demandes_verification_email WHERE cree_le < datetime('now', '-1 day')"
        );
        $this->db->runQuery(
            "DELETE FROM jetons_utilisateur
             WHERE objectif IN ('email_verification', 'email_change')
               AND (expire_le < datetime('now', '-1 day')
                    OR (utilise_le IS NOT NULL AND utilise_le < datetime('now', '-1 day')))"
        );
        return $this->db->runQuery(
            "INSERT INTO demandes_verification_email (email_hash, ip_hash)
             SELECT ?, ?
             WHERE (SELECT COUNT(*) FROM demandes_verification_email
                    WHERE email_hash = ? AND cree_le >= datetime('now', '-15 minutes')) < 3
               AND (SELECT COUNT(*) FROM demandes_verification_email
                    WHERE ip_hash = ? AND cree_le >= datetime('now', '-15 minutes')) < 30",
            [$emailHash, $ipHash, $emailHash, $ipHash]
        )->rowCount() === 1;
    }

    private function emailDisponible(string $email, int $id): bool
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?',
            [$email, $id]
        )->fetchColumn() === 0;
    }

    private function invaliderPrecedents(int $id, string $objectif): void
    {
        $this->db->runQuery(
            'UPDATE jetons_utilisateur SET utilise_le = CURRENT_TIMESTAMP
             WHERE id_utilisateur = ? AND objectif = ? AND utilise_le IS NULL',
            [$id, $objectif]
        );
    }

    private function inserer(int $id, string $objectif, string $jetonHash, ?string $email): void
    {
        $this->db->runQuery(
            'INSERT INTO jetons_utilisateur (id_utilisateur, objectif, jeton_hash, nouvel_email, expire_le)
             VALUES (?, ?, ?, ?, datetime(\'now\', \'+24 hours\'))',
            [$id, $objectif, $jetonHash, $email]
        );
    }
}
