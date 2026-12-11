<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ReinitialisationMotDePasse;
use App\Model\Utilisateur;
use App\Service\Reinitialisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class ReinitialisationTest extends TestCase
{
    private SimplePdo $db;
    private ReinitialisationMotDePasse $modele;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261210150000_demandes_reinitialisation.sql');
        self::assertIsString($schema);
        self::assertIsString($migration);
        $this->db->exec($schema);
        $this->db->exec($migration);
        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, email_verifie_le) VALUES (?, ?, ?, CURRENT_TIMESTAMP)',
            ['Marie', 'marie@example.test', password_hash('ancienmotdepasse', PASSWORD_DEFAULT)]
        );
        $this->modele = new ReinitialisationMotDePasse($this->db);
    }

    public function testResetIsSingleUseAndChangesThePassword(): void
    {
        $token = str_repeat('a', 64);
        $hash = hash('sha256', $token);
        self::assertTrue($this->modele->creerDemande('marie@example.test', '127.0.0.1', $hash));
        self::assertSame($hash, $this->db->runQuery('SELECT jeton_hash FROM jetons_utilisateur')->fetchColumn());
        self::assertTrue($this->modele->jetonValide($hash));
        self::assertTrue($this->modele->reinitialiser($hash, password_hash('nouveaumotdepasse', PASSWORD_DEFAULT)));
        self::assertFalse($this->modele->jetonValide($hash));
        self::assertFalse($this->modele->reinitialiser($hash, password_hash('autremotdepasse', PASSWORD_DEFAULT)));
        $passwordHash = $this->db->runQuery('SELECT mot_de_passe_hash FROM utilisateurs')->fetchColumn();
        self::assertIsString($passwordHash);
        self::assertTrue(password_verify('nouveaumotdepasse', $passwordHash));
        self::assertFalse(password_verify('ancienmotdepasse', $passwordHash));
    }

    public function testExpiredAndReplacedTokensAreRejected(): void
    {
        $premier = hash('sha256', 'premier');
        $second = hash('sha256', 'second');
        self::assertTrue($this->modele->creerDemande('marie@example.test', '127.0.0.1', $premier));
        self::assertTrue($this->modele->creerDemande('marie@example.test', '127.0.0.1', $second));
        self::assertFalse($this->modele->jetonValide($premier));
        self::assertTrue($this->modele->jetonValide($second));
        $this->db->exec("UPDATE jetons_utilisateur SET expire_le = datetime('now', '-1 second')");
        self::assertFalse($this->modele->jetonValide($second));
        self::assertFalse($this->modele->reinitialiser($second, password_hash('nouveaumotdepasse', PASSWORD_DEFAULT)));
    }

    public function testRequestsAreLimitedForKnownAndUnknownAddressesAndDisabledAccounts(): void
    {
        for ($i = 0; $i < 3; $i++) {
            self::assertFalse($this->modele->creerDemande('inconnu@example.test', '127.0.0.1', hash('sha256', (string) $i)));
            self::assertTrue($this->modele->creerDemande('marie@example.test', '127.0.0.2', hash('sha256', 'marie' . $i)));
        }
        self::assertFalse($this->modele->creerDemande('marie@example.test', '127.0.0.2', hash('sha256', 'limite')));
        self::assertSame(3, (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM demandes_reinitialisation WHERE email_hash = ?',
            [hash('sha256', 'inconnu@example.test')]
        )->fetchColumn());
        $this->db->exec('UPDATE utilisateurs SET est_actif = 0');
        self::assertFalse($this->modele->jetonValide(hash('sha256', 'marie2')));
        self::assertFalse($this->modele->reinitialiser(hash('sha256', 'marie2'), password_hash('nouveaupass', PASSWORD_DEFAULT)));
    }

    public function testServiceRejectsInvalidTokensAndIsDisabledInProduction(): void
    {
        $service = new Reinitialisation($this->modele, new Config(['app' => ['env' => 'production']]));
        self::assertFalse($service->disponible());
        self::assertFalse($service->jetonValide('incorrect'));
        self::assertFalse($service->reinitialiser('incorrect', 'motdepasse'));
        $this->expectException(\RuntimeException::class);
        $service->demander('marie@example.test', '127.0.0.1');
    }

    public function testRequestLimitAlsoAppliesPerIp(): void
    {
        for ($i = 0; $i < 30; $i++) {
            self::assertFalse($this->modele->creerDemande(
                'inconnu' . $i . '@example.test',
                '127.0.0.1',
                hash('sha256', (string) $i)
            ));
        }
        self::assertFalse($this->modele->creerDemande('marie@example.test', '127.0.0.1', hash('sha256', 'limite-ip')));
        self::assertSame(30, (int) $this->db->runQuery('SELECT COUNT(*) FROM demandes_reinitialisation')->fetchColumn());
        self::assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM jetons_utilisateur')->fetchColumn());
    }

    public function testProfileUpdateInvalidatesExistingResetLinks(): void
    {
        $jeton = hash('sha256', 'jeton');
        self::assertTrue($this->modele->creerDemande('marie@example.test', '127.0.0.1', $jeton));
        $passwordHash = $this->db->runQuery('SELECT mot_de_passe_hash FROM utilisateurs')->fetchColumn();
        self::assertIsString($passwordHash);
        self::assertTrue((new Utilisateur($this->db))->modifierProfil(
            1,
            'Marie',
            $passwordHash,
            null
        ));
        self::assertFalse($this->modele->jetonValide($jeton));
    }
}
