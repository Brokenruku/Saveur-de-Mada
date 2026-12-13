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

        $sql = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($sql);
        $apply = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $apply->setAccessible(true);
        $apply->invoke(new MigrateCommand([]), $this->db, 'spices.sql', $sql);

        $sql = file_get_contents(__DIR__ . '/../../migrations/20261208110000_images_produits.sql');
        self::assertIsString($sql);
        $apply->invoke(new MigrateCommand([]), $this->db, 'images.sql', $sql);

        $sql = file_get_contents(__DIR__ . '/../../migrations/20261208120000_catalogue_images.sql');
        self::assertIsString($sql);
        $apply->invoke(new MigrateCommand([]), $this->db, 'catalogue.sql', $sql);

        $seed = file_get_contents(__DIR__ . '/../../database/seed.sql');
        self::assertIsString($seed);
        $this->db->exec($seed);

        $sql = file_get_contents(__DIR__ . '/../../migrations/20261213093000_historique_statuts_commandes.sql');
        self::assertIsString($sql);
        $apply->invoke(new MigrateCommand([]), $this->db, 'historique.sql', $sql);
    }

    public function testDemoOrdersKeepTheirHistoricalPrices(): void
    {
        $this->db->exec('UPDATE produits SET prix_ariary = 1 WHERE id = 1');
        $total = $this->db->runQuery(
            'SELECT SUM(quantite * prix_unitaire_ariary) FROM lignes_commande WHERE id_commande = 1'
        )->fetchColumn();

        self::assertSame(34000, (int) $total);
        self::assertSame(0, (int) $this->db->runQuery('SELECT est_actif FROM utilisateurs WHERE id = 1')->fetchColumn());
        self::assertSame([], $this->db->runQuery('PRAGMA foreign_key_check')->fetchAll());
    }

    public function testStatusHistoryMigrationDoesNotInventPastChanges(): void
    {
        self::assertSame(
            0,
            (int) $this->db->runQuery('SELECT COUNT(*) FROM historique_statuts_commandes')->fetchColumn()
        );
        self::assertSame([], $this->db->runQuery('PRAGMA foreign_key_check')->fetchAll());
    }

    public function testImageMigrationPreservesExistingProducts(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $db->exec('CREATE TABLE _migrations (name TEXT NOT NULL UNIQUE, applied_at TEXT NOT NULL)');
        $apply = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $apply->setAccessible(true);
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($schema);
        $apply->invoke(new MigrateCommand([]), $db, 'spices.sql', $schema);
        $db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Epices')");
        $db->exec("INSERT INTO produits (id, id_categorie, sku, nom, libelle_unite, prix_ariary)
            VALUES (1, 1, 'POIVRE-NOIR-100', 'Poivre', 'sachet', 12000),
                   (2, 1, 'VANILLE-5', 'Vanille', 'lot', 25000),
                   (3, 1, 'GIROFLE-100', 'Girofle', 'sachet', 10000)");
        $sql = file_get_contents(__DIR__ . '/../../migrations/20261208110000_images_produits.sql');
        self::assertIsString($sql);
        $apply->invoke(new MigrateCommand([]), $db, 'images.sql', $sql);

        $rows = $db->runQuery('SELECT sku, prix_ariary, image FROM produits ORDER BY id')->fetchAll();
        self::assertCount(3, $rows);
        self::assertSame('assets/images/poivre-noir-en-grains.png', $rows[0]['image']);
        self::assertSame(12000, (int) $rows[0]['prix_ariary']);
        self::assertNull($rows[1]['image']);
        self::assertSame('assets/images/clous-de-girofle.png', $rows[2]['image']);
    }

    public function testCatalogueMigrationPreservesOrderedProductsWithoutImages(): void
    {
        $this->db->exec("INSERT INTO produits (id_categorie, sku, nom, libelle_unite, prix_ariary)
            VALUES (1, 'SANS-IMAGE-LIE', 'Produit lie', 'sachet', 9000),
                   (1, 'SANS-IMAGE-LIBRE', 'Produit libre', 'sachet', 8000)");
        $this->db->exec("INSERT INTO lignes_commande (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary)
            SELECT 1, id, nom, libelle_unite, 1, prix_ariary FROM produits WHERE sku = 'SANS-IMAGE-LIE'");
        $sql = file_get_contents(__DIR__ . '/../../migrations/20261208120000_catalogue_images.sql');
        self::assertIsString($sql);
        $this->db->exec($sql);
        $lie = $this->db->runQuery("SELECT supprime_le FROM produits WHERE sku = 'SANS-IMAGE-LIE'")->fetch();
        self::assertIsArray($lie);
        self::assertNotNull($lie['supprime_le']);
        self::assertSame(0, (int) $this->db->runQuery("SELECT COUNT(*) FROM produits WHERE sku = 'SANS-IMAGE-LIBRE'")->fetchColumn());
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
