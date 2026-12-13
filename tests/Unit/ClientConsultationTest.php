<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientController;
use App\Middleware\NavigationMiddleware;
use App\Model\Client;
use App\Model\Produit;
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

final class ClientConsultationTest extends TestCase
{
    private SimplePdo $db;
    private Client $clients;
    private Session $session;
    private Authentification $auth;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($schema);
        $this->db->exec($schema);
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261211100000_corbeille_produits.sql');
        self::assertIsString($migration);
        $this->db->exec($migration);
        $preferences = file_get_contents(__DIR__ . '/../../migrations/20261213220000_preferences_utilisateur.sql');
        self::assertIsString($preferences);
        $this->db->exec($preferences);
        $this->clients = new Client($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_clients_test_']);
        $this->auth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $this->session);
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testListsOnlyActiveClientsAndShowsDetails(): void
    {
        self::assertSame([], $this->clients->lister());
        $this->db->exec("INSERT INTO clients (id, nom, adresse, notes, supprime_le) VALUES
            (1, 'Zara', 'Antananarivo', '<script>alerte</script>', NULL),
            (2, 'Alice', NULL, NULL, NULL),
            (3, 'Supprime', NULL, NULL, '2026-01-01')");

        self::assertSame(['Alice', 'Zara'], array_column($this->clients->lister(), 'nom'));
        $client = $this->clients->trouverActif(1);
        self::assertNotNull($client);
        self::assertSame('Antananarivo', $client['adresse']);
        self::assertNull($this->clients->trouverActif(3));
        self::assertNull($this->clients->trouverActif(999));

        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $view->set('peut_gerer', false);
        $html = $view->fetch('clients/detail', ['base_url' => '/', 'client' => $client]);
        self::assertStringContainsString('&lt;script&gt;alerte&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alerte</script>', $html);
    }

    public function testCreatesClient(): void
    {
        $this->clients->creer('Nouveau client', 'client@example.test', '0340000000', 'Adresse', 'Notes');

        $client = $this->clients->trouverActif(1);
        self::assertNotNull($client);
        self::assertSame('Nouveau client', $client['nom']);
        self::assertSame('client@example.test', $client['email']);
        self::assertSame('0340000000', $client['telephone']);
        self::assertSame('Adresse', $client['adresse']);
        self::assertSame('Notes', $client['notes']);
    }

    public function testClientSearchFiltersSortingAndPagination(): void
    {
        $this->db->exec("INSERT INTO clients (id, nom, email, telephone, adresse, cree_le, supprime_le) VALUES
            (1, 'Zara', 'zara@example.test', '0340000001', 'Antananarivo', '2026-01-03', NULL),
            (2, 'Alice', NULL, NULL, 'Toamasina', '2026-01-01', NULL),
            (3, 'Benoit', 'benoit@example.test', NULL, 'Fianarantsoa', '2026-01-02', NULL),
            (4, 'Supprime', 'gone@example.test', '0340000004', 'Antananarivo', '2026-01-04', '2026-01-05')");

        self::assertSame(['Alice'], array_column($this->clients->lister(10, 0, 'toamasina'), 'nom'));
        self::assertSame(
            ['Benoit', 'Zara'],
            array_column($this->clients->lister(10, 0, '', 'avec', 'tous'), 'nom')
        );
        self::assertSame(
            ['Benoit'],
            array_column($this->clients->lister(10, 0, '', 'avec', 'sans'), 'nom')
        );
        self::assertSame(
            ['Zara', 'Benoit', 'Alice'],
            array_column($this->clients->lister(10, 0, '', 'tous', 'tous', 'nom_desc'), 'nom')
        );
        self::assertSame(
            ['Zara', 'Benoit'],
            array_column($this->clients->lister(2, 0, '', 'tous', 'tous', 'date_desc'), 'nom')
        );
        self::assertSame(1, $this->clients->compterActifs('toamasina'));
        self::assertSame(1, $this->clients->compterActifs('', 'avec', 'sans'));
    }

    public function testManagerCanOpenClientCreationForm(): void
    {
        $this->connecter(2);

        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render'])->getMock();
        $app->expects(self::once())->method('render')->with(
            'clients/nouveau',
            self::callback(static function (array $data): bool {
                return $data['erreur'] === ''
                    && $data['nom'] === ''
                    && is_string($data['csrf']);
            })
        );

        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->formulaireCreation();
    }

    public function testClientCanBeUpdatedAndSoftDeleted(): void
    {
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (10, 'Client initial')");

        $this->clients->modifier(10, 'Client modifié', 'client@example.test', '0340000000', 'Adresse', 'Notes');
        $client = $this->clients->trouverActif(10);

        self::assertNotNull($client);
        self::assertSame('Client modifié', $client['nom']);
        self::assertSame('client@example.test', $client['email']);
        self::assertSame('0340000000', $client['telephone']);
        self::assertSame('Adresse', $client['adresse']);
        self::assertSame('Notes', $client['notes']);
        self::assertTrue($this->clients->supprimer(10));
        self::assertNull($this->clients->trouverActif(10));
        self::assertFalse($this->clients->supprimer(10));
    }

    public function testRecycleBinRestoresAndDeletesOnlyUnlinkedClientsAndAuditsActions(): void
    {
        $this->connecter(3);
        $this->db->exec("INSERT INTO clients (id, nom, supprime_le) VALUES
            (10, 'Avec commande', '2026-01-01'), (11, 'Sans commande', '2026-01-01'), (12, 'Actif', NULL)");
        $this->db->exec("INSERT INTO commandes (reference, id_client, cree_par) VALUES ('CMD-1', 10, 1)");

        self::assertCount(2, $this->clients->listerSupprimes());
        self::assertSame('lie', $this->clients->traiterCorbeille(10, 1, false));
        self::assertSame('introuvable', $this->clients->traiterCorbeille(12, 1, false));
        self::assertSame('ok', $this->clients->traiterCorbeille(10, 1, true));
        self::assertNotNull($this->clients->trouverActif(10));
        self::assertSame(1, (int) $this->db->runQuery('SELECT COUNT(*) FROM commandes WHERE id_client = 10')->fetchColumn());
        self::assertSame('ok', $this->clients->traiterCorbeille(11, 1, false));
        self::assertSame('introuvable', $this->clients->traiterCorbeille(11, 1, false));
        self::assertSame(
            ['restauration', 'suppression_definitive'],
            $this->db->runQuery('SELECT action FROM journaux_audit ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN)
        );
    }

    /** @dataProvider rolesNonAdministrateurs */
    public function testRecycleBinRejectsNonAdministrators(int $roleId): void
    {
        $this->connecter($roleId);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['halt', 'render'])->getMock();
        $app->expects(self::exactly(3))->method('halt')->with(403, 'Accès interdit.');
        $app->expects(self::never())->method('render');
        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->corbeille();
        $controller->restaurer('1');
        $controller->supprimerDefinitivement('1');
    }

    /** @return array<string,array{int}> */
    public static function rolesNonAdministrateurs(): array
    {
        return ['utilisateur' => [1], 'gestionnaire' => [2]];
    }

    public function testRecycleBinRequiresCsrfAndDeletionConfirmation(): void
    {
        $this->connecter(3);
        $this->db->exec("INSERT INTO clients (id, nom, supprime_le) VALUES (10, 'Test', '2026-01-01')");
        $request = new Request();
        $request->data->setData(['csrf' => 'invalide']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::exactly(2))->method('halt')->withConsecutive(
            [403, 'Formulaire expiré ou invalide.'],
            [422, 'Confirme la suppression définitive du client.']
        );
        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->restaurer('10');
        $request->data->setData(['csrf' => $this->auth->jetonCsrf()]);
        $controller->supprimerDefinitivement('10');
        self::assertCount(1, $this->clients->listerSupprimes());
    }

    public function testManagerCanOpenClientEditForm(): void
    {
        $this->connecter(2);
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (10, 'Client test')");

        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render'])->getMock();
        $app->expects(self::once())->method('render')->with(
            'clients/modifier',
            self::callback(static function (array $data): bool {
                return $data['client']['id'] === 10
                    && $data['erreur'] === ''
                    && is_string($data['csrf']);
            })
        );

        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->formulaireModification('10');
    }

    public function testAuthenticationAndClientPagesUseSharedLayout(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $connexion = $view->fetch('auth/connexion', [
            'base_url' => '/boutique/', 'csrf' => 'jeton', 'email' => '',
            'erreur' => '', 'inscription' => false, 'reinitialise' => false,
            'email_verifie' => false, 'visiteur' => true,
        ]);
        $liste = $view->fetch('clients/liste', [
            'base_url' => '/boutique/', 'clients' => [], 'peut_gerer' => false,
            'page' => 1, 'total_pages' => 1, 'total_clients' => 0, 'recherche' => '',
            'filtre_email' => 'tous', 'filtre_telephone' => 'tous', 'tri' => 'nom_asc',
        ]);
        self::assertStringContainsString('href="/boutique/assets/css/auth.css"', $connexion);
        self::assertStringContainsString('<body class="auth-page">', $connexion);
        self::assertStringNotContainsString('assets/css/auth.css', $liste);
        self::assertStringContainsString('href="/boutique/assets/css/workspace.css"', $liste);
        self::assertStringContainsString('<body class="workspace-page">', $liste);
        self::assertStringNotContainsString('class="auth-page"', $liste);

        self::assertStringContainsString('<title>Connexion — Saveur de Mada</title>', $connexion);
        self::assertStringContainsString('<title>Clients — Saveur de Mada</title>', $liste);
        foreach ([$connexion, $liste] as $html) {
            self::assertMatchesRegularExpression('/<header>.*<\/header>\s*<main>.*<\/main>\s*<footer>/s', $html);
            self::assertStringContainsString('href="/boutique/"', $html);
            self::assertStringContainsString('class="site-brand" href="/boutique/">Saveur de Mada</a>', $html);
            self::assertStringContainsString('© 2026 · ETU004064 - ETU004078', $html);
            self::assertStringContainsString('href="/boutique/assets/css/layout.css"', $html);
        }
    }

    /** @dataProvider rolesAutorises */
    public function testBothRoutesAllowManagerAndAdmin(int $roleId): void
    {
        $this->connecter($roleId);
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (10, 'Client test')");

        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::exactly(2))->method('render')->withConsecutive(
            ['clients/liste', self::callback(static function (array $data): bool {
                return count($data['clients']) === 1
                    && $data['clients'][0]['nom'] === 'Client test'
                    && $data['page'] === 1
                    && $data['total_pages'] === 1
                    && $data['total_clients'] === 1;
            })],
            ['clients/detail', self::callback(static function (array $data): bool {
                return $data['client']['id'] === 10;
            })]
        );
        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->liste();
        $controller->detail('10');
    }

    public function testClientFiltersAndSortStayInPaginationLinks(): void
    {
        $this->db->exec("INSERT INTO clients (id, nom, email, telephone) VALUES
            (1, 'Alice', 'alice@example.test', NULL),
            (2, 'Benoit', 'benoit@example.test', NULL)");
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('clients/liste', [
            'base_url' => '/boutique/',
            'clients' => $this->clients->lister(),
            'peut_gerer' => false,
            'page' => 1,
            'total_pages' => 2,
            'total_clients' => 11,
            'recherche' => 'Antananarivo centre',
            'filtre_email' => 'avec',
            'filtre_telephone' => 'sans',
            'tri' => 'date_desc',
        ]);

        self::assertStringContainsString('name="q"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('name="telephone"', $html);
        self::assertStringContainsString('name="tri"', $html);
        self::assertStringContainsString(
            '/boutique/clients?page=2&amp;q=Antananarivo%20centre&amp;email=avec&amp;telephone=sans&amp;tri=date_desc',
            $html
        );
    }

    public function testClientListAppliesQueryParametersAndPagination(): void
    {
        $this->connecter(2);
        for ($id = 1; $id <= 11; $id++) {
            $this->db->runQuery(
                'INSERT INTO clients (id, nom, email, telephone) VALUES (?, ?, ?, NULL)',
                [$id, sprintf('Client %02d', $id), 'client' . $id . '@example.test']
            );
        }

        $request = new Request();
        $request->query->setData([
            'q' => 'Client',
            'email' => 'avec',
            'telephone' => 'sans',
            'tri' => 'nom_desc',
            'page' => '2',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with(
            'clients/liste',
            self::callback(static function (array $data): bool {
                return count($data['clients']) === 1
                    && $data['clients'][0]['nom'] === 'Client 01'
                    && $data['page'] === 2
                    && $data['total_pages'] === 2
                    && $data['total_clients'] === 11
                    && $data['recherche'] === 'Client'
                    && $data['filtre_email'] === 'avec'
                    && $data['filtre_telephone'] === 'sans'
                    && $data['tri'] === 'nom_desc';
            })
        );

        (new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db)))->liste();
    }

    /** @return array<string,array{int}> */
    public static function rolesAutorises(): array
    {
        return ['gestionnaire' => [2], 'administrateur' => [3]];
    }

    public function testUserCanConsultClientList(): void
    {
        $this->connecter(1);
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (1, 'Client')");
        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with('clients/liste');
        $app->expects(self::never())->method('halt');
        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->liste();
    }

    public function testVisitorIsRedirectedBeforeBothQueries(): void
    {
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::exactly(2))->method('status')->with(303);
        $response->expects(self::exactly(2))->method('header')->with('Location', '/boutique/connexion');
        $response->expects(self::exactly(2))->method('send');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['response', 'render'])->getMock();
        $app->method('response')->willReturn($response);
        $app->expects(self::never())->method('render');
        $controller = new ClientController(
            $app, $this->clients, $this->auth, new Autorisation(), new Config(['app' => ['base_url' => '/boutique']]), new Produit($this->db)
        );
        $controller->liste();
        $controller->detail('1');
    }

    public function testMissingDeletedAndOutOfRangeIdsReturn404(): void
    {
        $this->connecter(2);
        $this->db->exec("INSERT INTO clients (id, nom, supprime_le) VALUES (1, 'Supprime', '2026-01-01')");
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $response->expects(self::exactly(3))->method('status')->with(404);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['response', 'render'])->getMock();
        $app->method('response')->willReturn($response);
        $app->expects(self::exactly(3))->method('render')->with('clients/introuvable');
        $controller = new ClientController($app, $this->clients, $this->auth, new Autorisation(), new Config([]), new Produit($this->db));
        $controller->detail('1');
        $controller->detail('999');
        $controller->detail('9999999999999999999999999');
    }

    private function connecter(int $roleId): void
    {
        $this->db->runQuery(
            'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
             VALUES (1, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
            [$roleId, 'Test', 'test@example.test', 'hash']
        );
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
    }

    /** @dataProvider rolesNavigation */
    public function testNavigationShowsClientsOnlyToAuthorizedRoles(int $roleId, bool $visible): void
    {
        if ($roleId !== 0) {
            $this->connecter($roleId);
        }
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['view'])->getMock();
        $app->method('view')->willReturn($view);
        (new NavigationMiddleware($app, $this->auth, new Autorisation(), new PreferenceUtilisateur($this->db)))->before([]);
        $html = $view->fetch('clients/liste', [
            'base_url' => '/boutique/', 'clients' => [], 'peut_gerer' => false,
            'page' => 1, 'total_pages' => 1, 'total_clients' => 0, 'recherche' => '',
            'filtre_email' => 'tous', 'filtre_telephone' => 'tous', 'tri' => 'nom_asc',
        ]);
        self::assertStringContainsString('href="/boutique/"', $html);
        if ($visible) {
            self::assertStringContainsString('href="/boutique/clients"', $html);
        } else {
            self::assertStringNotContainsString('href="/boutique/clients"', $html);
        }
    }

    /** @return array<string,array{int,bool}> */
    public static function rolesNavigation(): array
    {
        return ['visiteur' => [0, false], 'utilisateur' => [1, true],
            'gestionnaire' => [2, true], 'administrateur' => [3, true]];
    }
}
