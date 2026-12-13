<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Controller\TableauBordController;
use App\Model\Client;
use App\Model\Commande;
use App\Model\Produit;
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

final class TableauBordControllerTest extends TestCase
{
    private SimplePdo $db;
    private Session $session;
    private Authentification $auth;
    private string $dateHier;
    private string $dateAujourdhui;
    private string $dateDemain;
    /** @var Engine&\PHPUnit\Framework\MockObject\MockObject */
    private $app;

    protected function setUp(): void
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $this->dateHier = $aujourdhui->modify('-1 day')->format('Y-m-d');
        $this->dateAujourdhui = $aujourdhui->format('Y-m-d');
        $this->dateDemain = $aujourdhui->modify('+1 day')->format('Y-m-d');
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $this->db->exec('CREATE TABLE _migrations (name TEXT NOT NULL UNIQUE, applied_at TEXT NOT NULL)');
        $sql = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($sql);
        $apply = new \ReflectionMethod(MigrateCommand::class, 'applyMigration');
        $apply->setAccessible(true);
        $apply->invoke(new MigrateCommand([]), $this->db, 'spices.sql', $sql);
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261211100000_corbeille_produits.sql');
        self::assertIsString($migration);
        $this->db->exec($migration);

        $this->db->exec("INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
            VALUES (1, 2, 'Gestionnaire', 'manager@example.test', 'hash', CURRENT_TIMESTAMP)");
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (1, 'Client')");
        $this->db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Épices')");
        $this->db->exec("INSERT INTO produits
            (id, id_categorie, sku, nom, prix_ariary, libelle_unite, quantite_stock)
            VALUES (1, 1, 'P-1', 'Poivre', 100, 'sachet', 2)");
        $dateCommandeEnRetard = $aujourdhui->modify('-8 days')->format('Y-m-d');
        $this->db->exec("INSERT INTO commandes
            (id, reference, id_client, cree_par, statut, commande_le)
            VALUES
                (1, 'CMD-1', 1, 1, 'draft', '{$this->dateAujourdhui} 10:00:00'),
                (2, 'CMD-2', 1, 1, 'completed', '{$this->dateHier} 10:00:00'),
                (3, 'CMD-3', 1, 1, 'completed', '{$this->dateDemain} 10:00:00'),
                (4, 'CMD-4', 1, 1, 'cancelled', '{$this->dateAujourdhui} 12:00:00'),
                (5, 'CMD-5', 1, 1, 'confirmed', '{$dateCommandeEnRetard} 10:00:00')");
        $this->db->exec("INSERT INTO lignes_commande
            (id_commande, id_produit, nom_produit, libelle_unite, quantite, prix_unitaire_ariary)
            VALUES
                (2, 1, 'Poivre', 'sachet', 2, 100),
                (3, 1, 'Poivre', 'sachet', 3, 100)");
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_tableau_test_']);
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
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

    public function testManagerDashboardShowsActiveCountsAndOrderStatuses(): void
    {
        $request = new Request();
        $request->query->setData([
            'periode' => 'personnalisee',
            'date_debut' => $this->dateHier,
            'date_fin' => $this->dateAujourdhui,
        ]);
        $dateHier = $this->dateHier;
        $dateAujourdhui = $this->dateAujourdhui;
        $this->app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $this->app->method('request')->willReturn($request);
        $this->app->expects(self::once())->method('render')->with(
            'tableau_bord',
            self::callback(static function (array $data) use ($dateHier, $dateAujourdhui): bool {
                self::assertSame(1, $data['total_utilisateurs']);
                self::assertSame(1, $data['total_clients']);
                self::assertSame(1, $data['total_produits']);
                self::assertSame(5, $data['total_commandes']);
                self::assertSame(1, $data['alerte_stock_bas']);
                self::assertSame(1, $data['alerte_commandes_retard']);
                self::assertSame([
                    'chiffre_affaires' => 200,
                    'nombre_commandes' => 1,
                    'panier_moyen' => 200,
                ], $data['indicateurs']);
                self::assertSame([1, 0, 1, 1], array_column($data['commandes_par_statut'], 'total'));
                self::assertSame([
                    [
                        'date' => $dateHier,
                        'libelle' => (new \DateTimeImmutable($dateHier))->format('d/m'),
                        'chiffre_affaires' => 200,
                    ],
                    [
                        'date' => $dateAujourdhui,
                        'libelle' => (new \DateTimeImmutable($dateAujourdhui))->format('d/m'),
                        'chiffre_affaires' => 0,
                    ],
                ], $data['ventes_par_jour']);

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', true);
                $view->set('peut_consulter_tableau_bord', true);
                $view->set('peut_gerer_comptes', false);
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $html = $view->fetch('tableau_bord', array_merge(['base_url' => '/'], $data));

                self::assertStringContainsString('value="personnalisee" selected', $html);
                self::assertStringContainsString('Chiffre d’affaires par jour', $html);
                self::assertStringContainsString('<polyline', $html);
                self::assertStringContainsString('Chiffre d’affaires ÷ commandes terminées', $html);
                self::assertStringContainsString('Stock bas', $html);
                self::assertStringContainsString('⚠', $html);
                self::assertStringContainsString('/?stock_bas=1', $html);
                self::assertStringContainsString('Commandes en retard', $html);
                self::assertStringContainsString('⏰', $html);
                self::assertStringContainsString('/commandes?retard=1', $html);
                return true;
            })
        );
        $controller = new TableauBordController(
            $this->app,
            new Client($this->db),
            new Commande($this->db),
            new Produit($this->db),
            new Utilisateur($this->db),
            $this->auth,
            new Autorisation(),
            new Config([])
        );

        $controller->afficher();
    }

    public function testInvalidCustomDateRangeReturnsValidationErrorWithoutMetrics(): void
    {
        $request = new Request();
        $request->query->setData([
            'periode' => 'personnalisee',
            'date_debut' => '2026-13-40',
            'date_fin' => $this->dateAujourdhui,
        ]);
        $this->app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'response'])->getMock();
        $this->app->method('request')->willReturn($request);
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $response->expects(self::once())->method('status')->with(422);
        $this->app->method('response')->willReturn($response);
        $this->app->expects(self::once())->method('render')->with(
            'tableau_bord',
            self::callback(static function (array $data): bool {
                return $data['indicateurs'] === null
                    && $data['erreur'] !== ''
                    && $data['date_debut'] === '2026-13-40';
            })
        );

        $this->controleur()->afficher();
    }

    private function controleur(): TableauBordController
    {
        return new TableauBordController(
            $this->app,
            new Client($this->db),
            new Commande($this->db),
            new Produit($this->db),
            new Utilisateur($this->db),
            $this->auth,
            new Autorisation(),
            new Config([])
        );
    }
}
