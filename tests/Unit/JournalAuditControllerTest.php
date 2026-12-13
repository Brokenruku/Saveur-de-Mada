<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Controller\JournalAuditController;
use App\Model\JournalAudit;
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
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class JournalAuditControllerTest extends TestCase
{
    private SimplePdo $db;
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
        $this->db->exec(
            "INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
             VALUES
                (1, 3, 'Administrateur', 'admin@example.test', 'hash', CURRENT_TIMESTAMP),
                (2, 1, '<script>alert(1)</script>', 'user@example.test', 'hash', CURRENT_TIMESTAMP)"
        );
        for ($i = 1; $i <= 26; $i++) {
            $details = $i === 1
                ? '{"ancien_role":"user","nouveau_role":"admin"}'
                : null;
            $this->db->runQuery(
                'INSERT INTO journaux_audit
                    (id_acteur, action, type_entite, id_entite, details, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [1, 'changement_role', 'utilisateur', 2, $details, '2026-12-13 12:00:00']
            );
        }

        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_journal_test_']);
        $this->auth = new Authentification(
            new Utilisateur($this->db),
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

    public function testAdministratorCanViewPaginatedAuditEntriesSafely(): void
    {
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
        self::assertSame('admin', $this->auth->utilisateur()['role'] ?? null);
        $request = new Request();
        $request->query->setData([
            'page' => '2',
            'action' => 'changement_role',
            'utilisateur' => '1',
            'date_debut' => '2026-12-13',
            'date_fin' => '2026-12-13',
        ]);
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();
        $this->app->method('request')->willReturn($request);
        $this->app->expects(self::once())->method('render')->with(
            'admin/journal',
            self::callback(static function (array $data): bool {
                self::assertSame(2, $data['page']);
                self::assertSame(2, $data['total_pages']);
                self::assertSame(26, $data['total_entrees']);
                self::assertCount(1, $data['journal']);
                self::assertSame(1, $data['journal'][0]['id']);
                self::assertSame('<script>alert(1)</script>', $data['journal'][0]['entite']);

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', false);
                $view->set('peut_consulter_tableau_bord', false);
                $view->set('peut_gerer_comptes', true);
                $view->set('peut_gerer_corbeille', false);
                $view->set('peut_consulter_journal', true);
                $html = $view->fetch('admin/journal', array_merge(['base_url' => '/'], $data));

                self::assertStringContainsString('Rôle : user → admin', $html);
                self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
                self::assertStringNotContainsString('<script>alert(1)</script>', $html);
                self::assertStringContainsString(
                    '/admin/journal?action=changement_role&amp;utilisateur=1&amp;date_debut=2026-12-13&amp;date_fin=2026-12-13&amp;page=1',
                    $html
                );
                self::assertStringContainsString('Page 2 sur 2', $html);
                return true;
            })
        );

        $this->controleur()->afficher();
    }

    public function testAuditFiltersCanBeCombinedAndUnexpectedDetailsAreHidden(): void
    {
        $this->db->exec('DELETE FROM journaux_audit');
        $this->db->runQuery(
            'INSERT INTO journaux_audit
                (id_acteur, action, type_entite, id_entite, details, cree_le)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, 'changement_role', 'utilisateur', 2, '{"ancien_role":"user","nouveau_role":"admin","jeton":"secret-token"}', '2026-12-13 12:00:00']
        );
        $this->db->runQuery(
            'INSERT INTO journaux_audit
                (id_acteur, action, type_entite, id_entite, cree_le)
             VALUES (?, ?, ?, ?, ?)',
            [2, 'changement_role', 'utilisateur', 2, '2026-12-13 12:00:00']
        );
        $this->db->runQuery(
            'INSERT INTO journaux_audit
                (id_acteur, action, type_entite, id_entite, cree_le)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'suppression', 'produit', 3, '2026-12-12 12:00:00']
        );

        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
        $request = new Request();
        $request->query->setData([
            'action' => 'changement_role',
            'utilisateur' => '1',
            'date_debut' => '2026-12-13',
            'date_fin' => '2026-12-13',
        ]);
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();
        $this->app->method('request')->willReturn($request);
        $this->app->expects(self::once())->method('render')->with(
            'admin/journal',
            self::callback(static function (array $data): bool {
                self::assertSame(1, $data['total_entrees']);
                self::assertCount(1, $data['journal']);
                self::assertSame('changement_role', $data['journal'][0]['action']);
                self::assertSame(1, $data['journal'][0]['id']);

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', false);
                $view->set('peut_consulter_tableau_bord', false);
                $view->set('peut_gerer_comptes', true);
                $view->set('peut_gerer_corbeille', false);
                $view->set('peut_consulter_journal', true);
                $html = $view->fetch('admin/journal', array_merge(['base_url' => '/'], $data));

                self::assertStringNotContainsString('secret-token', $html);
                self::assertStringNotContainsString('Rôle : user → admin', $html);
                self::assertStringContainsString('value="changement_role" selected', $html);
                self::assertStringContainsString('value="1" selected', $html);
                return true;
            })
        );

        $this->controleur()->afficher();
    }

    public function testNonAdministratorCannotViewAuditEntries(): void
    {
        $this->session->set('utilisateur_id', 2);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
        self::assertSame('user', $this->auth->utilisateur()['role'] ?? null);
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'render'])
            ->getMock();
        $this->app->expects(self::once())->method('halt')->with(403, 'Accès interdit.');
        $this->app->expects(self::never())->method('render');

        $this->controleur()->afficher();
    }

    private function controleur(): JournalAuditController
    {
        return new JournalAuditController(
            $this->app,
            new JournalAudit($this->db),
            $this->auth,
            new Autorisation(),
            new Config([])
        );
    }
}
