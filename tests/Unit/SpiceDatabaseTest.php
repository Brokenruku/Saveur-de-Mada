<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;

class SpiceDatabaseTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $this->db->exec('CREATE TABLE _migrations (name TEXT NOT NULL UNIQUE, applied_at TEXT NOT NULL)');

        $sql = file_get_contents(__DIR__ . '/../../migrations/20261207000000_create_spice_business.sql');
        self::assertIsString($sql);
        $apply = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $apply->setAccessible(true);
        $apply->invoke(new MigrateCommand([]), $this->db, 'spices.sql', $sql);

        $seed = file_get_contents(__DIR__ . '/../../database/seed.sql');
        self::assertIsString($seed);
        $this->db->exec($seed);
    }

    public function testDemoOrdersKeepTheirHistoricalPrices(): void
    {
        $this->db->exec('UPDATE produits SET prix_ariary = 1 WHERE id = 1');
        $total = $this->db->runQuery(
            'SELECT SUM(quantite * prix_unitaire_ariary) FROM lignes_commande WHERE id_commande = 1'
        )->fetchColumn();

        self::assertSame(49000, (int) $total);
        self::assertSame(0, (int) $this->db->runQuery('SELECT est_actif FROM utilisateurs WHERE id = 1')->fetchColumn());
        self::assertSame([], $this->db->runQuery('PRAGMA foreign_key_check')->fetchAll());
    }

    public function testOrphanedOrderLineIsRejected(): void
    {
        $this->expectException(PDOException::class);
        $this->db->exec(
            "INSERT INTO lignes_commande (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary)
             VALUES (999, 1, 'Poivre', 'sachet', 1, 12000)"
        );
    }

    public function testProductWithOrderHistoryCannotBeDeleted(): void
    {
        $this->expectException(PDOException::class);
        $this->db->exec('DELETE FROM produits WHERE id = 1');
    }

    public function testInvalidLineQuantityIsRejected(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('ck_lignes_commande_quantite');
        $this->db->exec('UPDATE lignes_commande SET quantite = 0 WHERE id_commande = 1');
    }

    public function testGeneratedIdRemainsTheSqliteRowId(): void
    {
        $this->db->exec("INSERT INTO clients (nom) VALUES ('Nouveau client')");
        $client = $this->db->runQuery("SELECT id, rowid AS valeur_rowid FROM clients WHERE nom = 'Nouveau client'")->fetch();

        self::assertIsArray($client);
        self::assertGreaterThan(0, (int) $client['id']);
        self::assertSame($client['id'], $client['valeur_rowid']);
    }

    public function testCategoryNameUniquenessRemainsCaseInsensitive(): void
    {
        $this->db->exec("INSERT INTO categories (nom) VALUES ('Epice unique')");
        $this->expectException(PDOException::class);
        $this->db->exec("INSERT INTO categories (nom) VALUES ('EPICE UNIQUE')");
    }

    public function testActiveUserRequiresPasswordHash(): void
    {
        $this->expectException(PDOException::class);
        $this->db->exec("UPDATE utilisateurs SET est_actif = 1 WHERE id = 1");
    }
}
