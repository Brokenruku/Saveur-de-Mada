<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;

final class Client extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        parent::__construct($db, 'clients');
        $this->db = $db;
    }

    public function creer(
        string $nom,
        ?string $email,
        ?string $telephone,
        ?string $adresse,
        ?string $notes
    ): void {
        $this->db->runQuery(
            'INSERT INTO clients (nom, email, telephone, adresse, notes)
             VALUES (?, ?, ?, ?, ?)',
            [$nom, $email, $telephone, $adresse, $notes]
        );
    }

    /** @return list<array{id:int,nom:string,email:?string,telephone:?string}> */
    public function lister(
        ?int $limite = null,
        int $decalage = 0,
        string $recherche = '',
        string $filtreEmail = 'tous',
        string $filtreTelephone = 'tous',
        string $tri = 'nom_asc'
    ): array
    {
        $filtre = $this->filtreListe($recherche, $filtreEmail, $filtreTelephone);
        $sql = 'SELECT id, nom, email, telephone
                FROM clients
                WHERE supprime_le IS NULL' . $filtre['sql']
            . ' ORDER BY ' . $this->clauseTri($tri);
        $parametres = $filtre['parametres'];

        if ($limite !== null) {
            $sql .= ' LIMIT ? OFFSET ?';
            $parametres[] = $limite;
            $parametres[] = $decalage;
        }

        $lignes = $this->db->runQuery($sql, $parametres)->fetchAll(PDO::FETCH_ASSOC);

        $clients = [];
        foreach ($lignes as $ligne) {
            $clients[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'email' => $ligne['email'] === null ? null : (string) $ligne['email'],
                'telephone' => $ligne['telephone'] === null ? null : (string) $ligne['telephone'],
            ];
        }
        return $clients;
    }

    public function compterActifs(
        string $recherche = '',
        string $filtreEmail = 'tous',
        string $filtreTelephone = 'tous'
    ): int {
        $filtre = $this->filtreListe($recherche, $filtreEmail, $filtreTelephone);
        $total = $this->db->runQuery(
            'SELECT COUNT(*) FROM clients WHERE supprime_le IS NULL' . $filtre['sql'],
            $filtre['parametres']
        )->fetchColumn();

        return (int) $total;
    }

    /** @return array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string}|null */
    public function trouverActif(int $id): ?array
    {
        $ligne = $this->db->runQuery(
            'SELECT id, nom, email, telephone, adresse, notes FROM clients WHERE id = ? AND supprime_le IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id' => (int) $ligne['id'],
            'nom' => (string) $ligne['nom'],
            'email' => $ligne['email'] === null ? null : (string) $ligne['email'],
            'telephone' => $ligne['telephone'] === null ? null : (string) $ligne['telephone'],
            'adresse' => $ligne['adresse'] === null ? null : (string) $ligne['adresse'],
            'notes' => $ligne['notes'] === null ? null : (string) $ligne['notes'],
        ];
    }

    public function modifier(
        int $id,
        string $nom,
        ?string $email,
        ?string $telephone,
        ?string $adresse,
        ?string $notes
    ): void {
        $this->db->runQuery(
            'UPDATE clients
         SET nom = ?, email = ?, telephone = ?, adresse = ?, notes = ?,
             modifie_le = CURRENT_TIMESTAMP
         WHERE id = ? AND supprime_le IS NULL',
            [$nom, $email, $telephone, $adresse, $notes, $id]
        );
    }

    public function supprimer(int $id): bool
    {
        $resultat = $this->db->runQuery(
            'UPDATE clients
         SET supprime_le = CURRENT_TIMESTAMP, modifie_le = CURRENT_TIMESTAMP
         WHERE id = ? AND supprime_le IS NULL',
            [$id]
        );

        return $resultat->rowCount() === 1;
    }

    /** @return list<array{id:int,nom:string,email:?string,supprime_le:string}> */
    public function listerSupprimes(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT id, nom, email, supprime_le FROM clients
             WHERE supprime_le IS NOT NULL ORDER BY supprime_le DESC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $clients = [];
        foreach ($lignes as $ligne) {
            $clients[] = [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
                'email' => $ligne['email'] === null ? null : (string) $ligne['email'],
                'supprime_le' => (string) $ligne['supprime_le'],
            ];
        }
        return $clients;
    }

    /** @return 'ok'|'introuvable'|'lie' */
    public function traiterCorbeille(int $id, int $acteur, bool $restaurer): string
    {
        $this->db->beginTransaction();
        try {
            if ($restaurer) {
                $resultat = $this->db->runQuery(
                    'UPDATE clients SET supprime_le = NULL, modifie_le = CURRENT_TIMESTAMP
                     WHERE id = ? AND supprime_le IS NOT NULL',
                    [$id]
                );
            } else {
                $resultat = $this->db->runQuery(
                    'DELETE FROM clients WHERE id = ? AND supprime_le IS NOT NULL
                     AND NOT EXISTS (SELECT 1 FROM commandes WHERE id_client = clients.id)',
                    [$id]
                );
            }
            if ($resultat->rowCount() !== 1) {
                $existe = $this->db->runQuery(
                    'SELECT 1 FROM clients WHERE id = ? AND supprime_le IS NOT NULL',
                    [$id]
                )->fetchColumn() !== false;
                $this->db->rollBack();
                return $existe && !$restaurer ? 'lie' : 'introuvable';
            }
            $this->db->runQuery(
                'INSERT INTO journaux_audit (id_acteur, action, type_entite, id_entite)
                 VALUES (?, ?, ?, ?)',
                [$acteur, $restaurer ? 'restauration' : 'suppression_definitive', 'client', $id]
            );
            $this->db->commit();
            return 'ok';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{sql:string,parametres:list<string>}
     */
    private function filtreListe(string $recherche, string $filtreEmail, string $filtreTelephone): array
    {
        $sql = '';
        $parametres = [];

        if ($recherche !== '') {
            $motif = '%' . $recherche . '%';
            $sql .= ' AND (nom LIKE ? COLLATE NOCASE OR email LIKE ? COLLATE NOCASE
                OR telephone LIKE ? COLLATE NOCASE OR adresse LIKE ? COLLATE NOCASE)';
            $parametres = [$motif, $motif, $motif, $motif];
        }

        if ($filtreEmail === 'avec') {
            $sql .= " AND email IS NOT NULL AND trim(email) <> ''";
        } elseif ($filtreEmail === 'sans') {
            $sql .= " AND (email IS NULL OR trim(email) = '')";
        }

        if ($filtreTelephone === 'avec') {
            $sql .= " AND telephone IS NOT NULL AND trim(telephone) <> ''";
        } elseif ($filtreTelephone === 'sans') {
            $sql .= " AND (telephone IS NULL OR trim(telephone) = '')";
        }

        return ['sql' => $sql, 'parametres' => $parametres];
    }

    private function clauseTri(string $tri): string
    {
        switch ($tri) {
            case 'nom_desc':
                return 'nom COLLATE NOCASE DESC, id DESC';
            case 'date_desc':
                return 'cree_le DESC, id DESC';
            case 'date_asc':
                return 'cree_le ASC, id ASC';
            case 'nom_asc':
            default:
                return 'nom COLLATE NOCASE, id';
        }
    }
}
