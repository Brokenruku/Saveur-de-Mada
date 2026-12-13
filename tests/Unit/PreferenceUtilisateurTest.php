<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Controller\PreferenceController;
use App\Middleware\NavigationMiddleware;
use App\Model\PreferenceUtilisateur;
use App\Model\TentativeConnexion;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class PreferenceUtilisateurTest extends TestCase
{
    private SimplePdo $db;
    private Session $session;
    private Authentification $auth;
    private PreferenceUtilisateur $preferences;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => ':memory:']]));
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($schema);
        $this->db->exec($schema);
        $this->db->exec('CREATE TABLE _migrations (name TEXT NOT NULL UNIQUE, applied_at TEXT NOT NULL)');
        $this->session = new Session(['test_mode' => true, 'prefix' => 'preferences_test_']);
        $this->auth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $this->session);
        $this->preferences = new PreferenceUtilisateur($this->db);
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    private function migrer(): void
    {
        $sql = file_get_contents(__DIR__ . '/../../migrations/20261213220000_preferences_utilisateur.sql');
        self::assertIsString($sql);
        $method = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $method->setAccessible(true);
        $method->invoke(new MigrateCommand([]), $this->db, 'preferences.sql', $sql);
    }

    public function testMigrationConserveLesValeursEtRespecteLaCleEtrangere(): void
    {
        $this->db->exec("INSERT INTO utilisateurs (id, nom, email, mot_de_passe_hash, langue, notifications_activees)
            VALUES (1, 'A', 'a@example.test', 'hash', 'mg', 0),
                   (2, 'B', 'b@example.test', 'hash', 'ancienne', 1)");
        $this->migrer();
        self::assertSame(['langue' => 'mg', 'notifications_activees' => false], $this->preferences->lire(1));
        self::assertSame(['langue' => 'fr', 'notifications_activees' => true], $this->preferences->lire(2));
        self::assertSame('ancienne', $this->db->runQuery('SELECT langue FROM preferences_utilisateur WHERE id_utilisateur = 2')->fetchColumn());
        self::assertSame('mg', $this->db->runQuery('SELECT langue FROM utilisateurs WHERE id = 1')->fetchColumn());
        $this->db->exec('DELETE FROM utilisateurs WHERE id = 1');
        self::assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM preferences_utilisateur WHERE id_utilisateur = 1')->fetchColumn());
        try {
            $this->preferences->enregistrer(99, 'fr', true);
            self::fail('Une préférence orpheline doit être refusée.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('FOREIGN KEY', $e->getMessage());
        }
    }

    public function testModificationEtReconnexionSurUneAutreSession(): void
    {
        $this->migrer();
        self::assertTrue($this->auth->inscrire('A', 'a@example.test', 'motdepasse'));
        self::assertTrue($this->auth->inscrire('B', 'b@example.test', 'motdepasse'));
        $this->db->exec('UPDATE utilisateurs SET email_verifie_le = CURRENT_TIMESTAMP');
        self::assertTrue($this->auth->connecter('a@example.test', 'motdepasse', '127.0.0.1'));
        self::assertSame(['langue' => 'fr', 'notifications_activees' => true], $this->preferences->lire(1));
        $request = new Request();
        $request->data->setData(['csrf' => $this->auth->jetonCsrf(), 'langue' => 'mg', 'notifications_activees' => '0', 'id_utilisateur' => '2']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'response'])->getMock();
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()->onlyMethods(['status', 'header', 'send'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $response->expects(self::once())->method('header')->with('Location', '/espace?preferences=1');
        (new PreferenceController($app, $this->auth, new Autorisation(), $this->preferences, new Config([])))->modifier();
        self::assertSame(['langue' => 'mg', 'notifications_activees' => false], $this->preferences->lire(1));
        self::assertSame(['langue' => 'fr', 'notifications_activees' => true], $this->preferences->lire(2));
        $this->auth->deconnecter();
        $autreSession = new Session(['test_mode' => true, 'prefix' => 'preferences_autre_navigateur_']);
        $autreAuth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $autreSession);
        self::assertTrue($autreAuth->connecter('a@example.test', 'motdepasse', '127.0.0.1'));
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['view'])->getMock();
        $app->method('view')->willReturn($view);
        (new NavigationMiddleware($app, $autreAuth, new Autorisation(), $this->preferences))->before([]);
        $html = $view->fetch('auth/espace', [
            'base_url' => '/', 'csrf' => 'test', 'utilisateur' => $autreAuth->utilisateur(),
            'nom' => 'A', 'email' => 'a@example.test', 'erreur' => '', 'message' => '',
        ]);
        self::assertStringContainsString('<html lang="mg">', $html);
        self::assertStringContainsString('Ny kaontiko', $html);
        self::assertStringContainsString('Safidy', $html);
        self::assertStringContainsString('value="mg" selected', $html);
        $id = $autreSession->id();
        if ($id !== null) {
            $autreSession->destroy($id);
        }
    }

    public function testVisiteurNePeutPasModifierLesPreferences(): void
    {
        $this->migrer();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['response'])->getMock();
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()->onlyMethods(['status', 'header', 'send'])->getMock();
        $app->method('response')->willReturn($response);
        $response->expects(self::once())->method('header')->with('Location', '/connexion');
        (new PreferenceController($app, $this->auth, new Autorisation(), $this->preferences, new Config([])))->modifier();
        self::assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM preferences_utilisateur')->fetchColumn());
    }

    public function testLibellesPrincipauxDuCatalogueEtDesCommandes(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        foreach ([
            'langue' => 'mg', 'base_url' => '/', 'est_connecte' => true, 'csrf_deconnexion' => 'csrf',
            'peut_consulter_clients' => true, 'peut_consulter_commandes' => true,
        ] as $nom => $valeur) {
            $view->set($nom, $valeur);
        }
        $catalogue = $view->fetch('produits/liste', [
            'page' => 1, 'total_pages' => 1, 'recherche' => '', 'categories' => [],
            'categorie' => null, 'tri' => 'nom_asc', 'peut_gerer' => false,
            'stock_bas' => false, 'produits' => [],
        ]);
        self::assertStringContainsString('Ireo zava-manitra nofidinay', $catalogue);
        self::assertStringContainsString('Hikaroka', $catalogue);
        self::assertStringContainsString('Kaomandy', $catalogue);
        $commandes = $view->fetch('commandes/liste', [
            'peut_gerer' => true, 'peut_changer_statut' => false, 'csrf_statut' => '',
            'statut' => 'tous', 'retard' => false, 'tri' => 'date_desc', 'page' => 1,
            'total_pages' => 1, 'total_commandes' => 0, 'commandes' => [],
        ]);
        self::assertStringContainsString('Hamorona kaomandy', $commandes);
        self::assertStringContainsString('Sivana araka ny sata', $commandes);
    }

    /**
     * @dataProvider valeursInvalides
     * @param mixed $langue
     * @param mixed $notifications
     */
    public function testCsrfEtValeursInvalidesNeModifientRien(string $csrf, $langue, $notifications, int $statut): void
    {
        $this->migrer();
        self::assertTrue($this->auth->inscrire('A', 'a@example.test', 'motdepasse'));
        $this->db->exec('UPDATE utilisateurs SET email_verifie_le = CURRENT_TIMESTAMP');
        self::assertTrue($this->auth->connecter('a@example.test', 'motdepasse', '127.0.0.1'));
        $request = new Request();
        $request->data->setData([
            'csrf' => $csrf === 'valide' ? $this->auth->jetonCsrf() : $csrf,
            'langue' => $langue, 'notifications_activees' => $notifications,
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['request', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('halt')->with($statut, self::anything());
        (new PreferenceController($app, $this->auth, new Autorisation(), $this->preferences, new Config([])))->modifier();
        self::assertSame(['langue' => 'fr', 'notifications_activees' => true], $this->preferences->lire(1));
    }

    /** @return array<string,array{string,mixed,mixed,int}> */
    public static function valeursInvalides(): array
    {
        return [
            'csrf' => ['faux', 'mg', '0', 403],
            'langue' => ['valide', 'en', '0', 422],
            'tableau' => ['valide', ['mg'], '0', 422],
            'notifications' => ['valide', 'mg', '2', 422],
        ];
    }
}
