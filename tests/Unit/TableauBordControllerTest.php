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
use flight\Session;
use PHPUnit\Framework\TestCase;

final class TableauBordControllerTest extends TestCase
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

        $this->db->exec("INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash)
            VALUES (1, 2, 'Gestionnaire', 'manager@example.test', 'hash')");
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (1, 'Client')");
        $this->db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Épices')");
        $this->db->exec("INSERT INTO produits
            (id, id_categorie, sku, nom, prix_ariary, libelle_unite, quantite_stock)
            VALUES (1, 1, 'P-1', 'Poivre', 100, 'sachet', 2)");
        $this->db->exec("INSERT INTO commandes
            (id, reference, id_client, cree_par, statut)
            VALUES (1, 'CMD-1', 1, 1, 'draft'), (2, 'CMD-2', 1, 1, 'completed')");
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_tableau_test_']);
        $this->session->set('utilisateur_id', 1);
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
        $this->app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render'])->getMock();
        $this->app->expects(self::once())->method('render')->with(
            'tableau_bord',
            self::callback(static function (array $data): bool {
                return $data['total_utilisateurs'] === 1
                    && $data['total_clients'] === 1
                    && $data['total_produits'] === 1
                    && $data['total_commandes'] === 2
                    && $data['commandes_par_statut'][0]['total'] === 1;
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
}
