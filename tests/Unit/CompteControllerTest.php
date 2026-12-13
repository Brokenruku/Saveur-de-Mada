<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Controller\CompteController;
use App\Model\TentativeConnexion;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

final class CompteControllerTest extends TestCase
{
    private SimplePdo $db;
    private Utilisateur $utilisateurs;
    private Session $session;
    private Authentification $auth;
    /** @var Engine&\PHPUnit\Framework\MockObject\MockObject */
    private $app;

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

        $this->utilisateurs = new Utilisateur($this->db);
        $this->utilisateurs->creer('Admin', 'admin@example.test', password_hash('adminpassword', PASSWORD_DEFAULT), 'admin');
        $this->utilisateurs->creer('User', 'user@example.test', password_hash('userpassword', PASSWORD_DEFAULT), 'user');
        $this->db->exec('UPDATE utilisateurs SET email_verifie_le = CURRENT_TIMESTAMP');
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_compte_test_']);
        $this->auth = new Authentification(
            $this->utilisateurs,
            new TentativeConnexion($this->db),
            $this->session
        );
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testAdministratorCanListAccountsAndPromoteAnotherAccount(): void
    {
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', (string) $this->utilisateurs->hashMotDePasseActif(1)));
        $request = new Request();
        $this->app = $this->creerApp($request, ['render']);
        $this->app->expects(self::once())->method('render')->with(
            'comptes/liste',
            self::callback(static function (array $data): bool {
                return count($data['utilisateurs']) === 2
                    && $data['id_administrateur'] === 1;
            })
        );

        $this->controleur()->liste();

        $request = new Request();
        $request->data->setData([
            'csrf' => $this->auth->jetonCsrf(),
            'role' => 'manager',
            'est_actif' => '1',
        ]);
        $this->app = $this->creerApp($request, ['response']);
        $response = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::once())->method('status')->with(303);
        $response->expects(self::once())->method('header')->with('Location', '/comptes?modifie=1');
        $this->app->method('response')->willReturn($response);

        $this->controleur()->modifier('2');
        self::assertSame(
            'manager',
            $this->db->runQuery(
                'SELECT r.code FROM utilisateurs u JOIN roles r ON r.id = u.id_role WHERE u.id = 2'
            )->fetchColumn()
        );
        $audit = $this->db->runQuery(
            "SELECT id_acteur, action, type_entite, id_entite, details
             FROM journaux_audit WHERE action = 'changement_role'"
        )->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($audit);
        self::assertSame(1, (int) $audit['id_acteur']);
        self::assertSame('utilisateur', $audit['type_entite']);
        self::assertSame(2, (int) $audit['id_entite']);
        self::assertSame(
            ['ancien_role' => 'user', 'nouveau_role' => 'manager'],
            json_decode((string) $audit['details'], true)
        );
    }

    public function testAdministratorCannotChangeOwnAccessAndManagerCannotManageAccounts(): void
    {
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', (string) $this->utilisateurs->hashMotDePasseActif(1)));
        $request = new Request();
        $request->data->setData(['csrf' => $this->auth->jetonCsrf(), 'role' => 'user', 'est_actif' => '0']);
        $this->app = $this->creerApp($request, ['halt']);
        $this->app->expects(self::once())->method('halt')->with(403, 'Vous ne pouvez pas modifier vos propres accès.');
        $this->controleur()->modifier('1');

        self::assertTrue($this->utilisateurs->attribuerRole('user@example.test', 'manager'));
        $this->session->set('utilisateur_id', 2);
        $this->session->set('auth_empreinte', hash('sha256', (string) $this->utilisateurs->hashMotDePasseActif(2)));
        $request = new Request();
        $this->app = $this->creerApp($request, ['halt']);
        $this->app->expects(self::once())->method('halt')->with(403, 'Accès interdit.');
        $this->controleur()->liste();
    }

    /**
     * @param list<string> $methodes
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function creerApp(Request $request, array $methodes)
    {
        $this->app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(array_values(array_unique(array_merge($methodes, ['request']))))->getMock();
        $this->app->method('request')->willReturn($request);
        return $this->app;
    }

    private function controleur(): CompteController
    {
        return new CompteController(
            $this->app,
            $this->utilisateurs,
            $this->auth,
            new Autorisation(),
            new Config([])
        );
    }
}
