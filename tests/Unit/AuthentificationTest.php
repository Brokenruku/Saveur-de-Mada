<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Model\TentativeConnexion;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Session;
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class AuthentificationTest extends TestCase
{
    private SimplePdo $db;
    private Session $session;
    private Authentification $auth;
    /** @var list<string> */
    private array $sessionIds = [];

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

        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_test_']);
        $this->rememberSessionId();
        $this->auth = new Authentification(
            new Utilisateur($this->db),
            new TentativeConnexion($this->db),
            $this->session
        );
    }

    protected function tearDown(): void
    {
        $this->rememberSessionId();
        foreach (array_unique($this->sessionIds) as $id) {
            $this->session->destroy($id);
        }
    }

    public function testRegistrationHashesPasswordAndRejectsDuplicateEmail(): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'user'));
        $row = $this->db->runQuery(
            'SELECT u.mot_de_passe_hash, r.code FROM utilisateurs u JOIN roles r ON r.id = u.id_role'
        )->fetch();
        self::assertIsArray($row);
        self::assertSame('user', $row['code']);
        self::assertNotSame('motdepasse123', $row['mot_de_passe_hash']);
        self::assertTrue(password_verify('motdepasse123', $row['mot_de_passe_hash']));
        self::assertFalse($this->auth->inscrire('Autre', 'MARIE@example.test', 'motdepasse123', 'admin'));
        self::assertTrue($this->auth->inscriptionConfirmee());
        self::assertFalse($this->auth->inscriptionConfirmee());
    }

    public function testLoginRotatesSessionAndRejectsDisabledUsers(): void
    {
        $this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'user');
        $ancienId = $this->session->id();
        $ancienCsrf = $this->auth->jetonCsrf();
        self::assertFalse($this->auth->connecter('marie@example.test', 'incorrect', '127.0.0.1'));
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        self::assertNotSame($ancienId, $this->session->id());
        self::assertFalse($this->auth->verifierCsrf($ancienCsrf));
        self::assertSame('user', $this->auth->utilisateur()['role'] ?? null);
        $this->rememberSessionId();

        $this->db->exec('UPDATE utilisateurs SET est_actif = 0');
        self::assertNull($this->auth->utilisateur());
        self::assertFalse($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        $this->auth->deconnecter();
        self::assertNull($this->auth->utilisateur());
    }

    public function testCsrfAndFailedLoginLimit(): void
    {
        $jeton = $this->auth->jetonCsrf();
        self::assertTrue($this->auth->verifierCsrf($jeton));
        self::assertFalse($this->auth->verifierCsrf('invalide'));
        self::assertFalse($this->auth->verifierCsrf(['csrf']));
        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($this->auth->connexionLimitee('inconnu@example.test', '127.0.0.1'));
            self::assertFalse($this->auth->connecter('inconnu@example.test', 'incorrect', '127.0.0.1'));
        }
        self::assertTrue($this->auth->connexionLimitee('inconnu@example.test', '127.0.0.1'));
        self::assertFalse($this->auth->connexionLimitee('autre@example.test', '127.0.0.2'));
    }

    public function testRoleChangesAreAppliedToExistingSessions(): void
    {
        $this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'user');
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        $modele = new Utilisateur($this->db);
        $autorisation = new Autorisation();

        self::assertFalse($autorisation->permet($this->auth->utilisateur()['role'] ?? '', 'produits.gerer'));
        self::assertTrue($modele->attribuerRole('MARIE@example.test', 'manager'));
        self::assertTrue($autorisation->permet($this->auth->utilisateur()['role'] ?? '', 'produits.gerer'));
        self::assertTrue($modele->attribuerRole('marie@example.test', 'admin'));
        self::assertFalse($autorisation->permet($this->auth->utilisateur()['role'] ?? '', 'produits.gerer'));
        self::assertTrue($autorisation->permet($this->auth->utilisateur()['role'] ?? '', 'comptes.gerer'));

        $this->db->exec('UPDATE utilisateurs SET est_actif = 0');
        self::assertFalse($modele->attribuerRole('marie@example.test', 'user'));
        self::assertNull($this->auth->utilisateur());
    }

    public function testProfileUpdateVerifiesCurrentPasswordAndKeepsPasswordWhenOmitted(): void
    {
        $this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'user');
        $this->auth->inscrire('Paul', 'paul@example.test', 'autremotdepasse', 'user');
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        $utilisateur = $this->auth->utilisateur();
        self::assertIsArray($utilisateur);
        $id = $utilisateur['id'];
        $sessionId = $this->session->id();

        self::assertFalse($this->auth->modifierCompte(
            $id,
            'Marie Modifiée',
            'nouveau@example.test',
            'incorrect',
            null
        ));
        self::assertFalse($this->auth->emailDisponible('paul@example.test', $id));
        self::assertFalse($this->auth->modifierCompte(
            $id,
            'Marie Modifiée',
            'paul@example.test',
            'motdepasse123',
            null
        ));

        self::assertTrue($this->auth->modifierCompte(
            $id,
            'Marie Modifiée',
            'nouveau@example.test',
            'motdepasse123',
            null
        ));
        self::assertSame($sessionId, $this->session->id());
        self::assertSame('Marie Modifiée', $this->auth->utilisateur()['nom'] ?? null);
        self::assertSame('nouveau@example.test', $this->auth->utilisateur()['email'] ?? null);
        $hash = $this->db->runQuery(
            'SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?',
            [$id]
        )->fetchColumn();
        self::assertIsString($hash);
        self::assertTrue(password_verify('motdepasse123', $hash));
    }

    public function testProfileViewEscapesAccountAndPreservesFormFields(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('est_connecte', true);
        $view->set('peut_consulter_clients', false);
        $view->set('csrf_deconnexion', 'csrf');
        $html = $view->fetch('auth/espace', [
            'base_url' => '/', 'csrf' => 'csrf',
            'utilisateur' => ['nom' => '<Marie>', 'email' => 'marie@example.test', 'role' => 'manager'],
            'nom' => '<Marie>', 'email' => 'marie@example.test',
            'erreur' => 'Erreur de saisie', 'message' => '',
        ]);
        self::assertStringContainsString('&lt;Marie&gt;', $html);
        self::assertStringNotContainsString('<Marie>', $html);
        self::assertStringContainsString('Gestionnaire', $html);
        self::assertStringContainsString('Erreur de saisie', $html);
        self::assertStringContainsString('name="mot_de_passe_actuel"', $html);
        self::assertStringContainsString('name="nouveau_mot_de_passe"', $html);
        self::assertStringContainsString('action="/deconnexion"', $html);
    }

    public function testPasswordUpdateHashesPasswordRotatesSessionAndCsrf(): void
    {
        $this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'user');
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        $utilisateur = $this->auth->utilisateur();
        self::assertIsArray($utilisateur);
        $ancienSessionId = $this->session->id();
        $ancienCsrf = $this->auth->jetonCsrf();

        self::assertTrue($this->auth->modifierCompte(
            $utilisateur['id'],
            'Marie',
            'marie@example.test',
            'motdepasse123',
            'nouveaumotdepasse'
        ));

        self::assertNotSame($ancienSessionId, $this->session->id());
        self::assertFalse($this->auth->verifierCsrf($ancienCsrf));
        $hash = $this->db->runQuery(
            'SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?',
            [$utilisateur['id']]
        )->fetchColumn();
        self::assertIsString($hash);
        self::assertFalse(password_verify('motdepasse123', $hash));
        self::assertTrue(password_verify('nouveaumotdepasse', $hash));
        self::assertFalse($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        self::assertTrue($this->auth->connecter('marie@example.test', 'nouveaumotdepasse', '127.0.0.1'));
    }

    /**
     * @dataProvider rolesInscription
     */
    public function testRegistrationUsesChosenRole(string $role): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', $role));
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        self::assertSame($role, $this->auth->utilisateur()['role'] ?? null);
    }

    /** @return array<string,array{string}> */
    public static function rolesInscription(): array
    {
        return [
            'utilisateur' => ['user'],
            'gestionnaire' => ['manager'],
            'administrateur' => ['admin'],
        ];
    }

    public function testVisitorCannotBeRegisteredAsAnAccount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123', 'visiteur');
    }

    private function rememberSessionId(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->sessionIds[] = $id;
        }
    }
}
