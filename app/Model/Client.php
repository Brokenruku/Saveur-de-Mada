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
    public function lister(): array
    {
        $lignes = $this->db->runQuery(
            'SELECT id, nom, email, telephone FROM clients WHERE supprime_le IS NULL ORDER BY nom, id'
        )->fetchAll(PDO::FETCH_ASSOC);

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
}
