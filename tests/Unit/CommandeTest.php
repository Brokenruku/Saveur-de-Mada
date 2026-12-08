<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CommandeController;
use App\Model\Client;
use App\Model\Commande;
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

final class CommandeTest extends TestCase
{
    private SimplePdo $db;
    private Commande $commandes;
    private Session $session;
    private Authentification $auth;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        foreach (['20261207000000_epices', '20261208110000_images_produits'] as $m) {
            $sql = file_get_contents(__DIR__ . '/../../migrations/' . $m . '.sql');
            self::assertIsString($sql);
            $this->db->exec($sql);
        }
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (1, 'Client'), (2, 'Supprime')");
        $this->db->exec("UPDATE clients SET supprime_le = '2026-01-01' WHERE id = 2");
        $this->db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Epices')");
        $this->db->exec("INSERT INTO produits (id, id_categorie, sku, nom, prix_ariary, libelle_unite, quantite_stock)
            VALUES (1, 1, 'A', 'Poivre', 5000, 'sachet', 5), (2, 1, 'B', 'Vanille <b>', 12000, 'gousse', 5)");
        $this->db->exec("INSERT INTO produits (id, id_categorie, sku, nom, prix_ariary, libelle_unite, quantite_stock, est_actif)
            VALUES (3, 1, 'C', 'Inactif', 100, 'sachet', 5, 0)");
        $this->db->runQuery(
            'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash) VALUES (1, ?, ?, ?, ?)',
            [1, 'Test', 'test@example.test', 'hash']
        );
        $this->commandes = new Commande($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_commandes_test_']);
        $this->auth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $this->session);
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testCreatesOrderCopyingPricesAndComputingTotal(): void
    {
        $id = $this->commandes->creer(1, 1, 'note', [
            ['id_produit' => 1, 'quantite' => 2],
            ['id_produit' => 2, 'quantite' => 1],
        ]);
        self::assertNotNull($id);

        $this->db->exec('UPDATE produits SET prix_ariary = 99999 WHERE id = 1');
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('draft', $commande['statut']);
        self::assertSame(22000, $commande['total']);
        $lignes = $this->commandes->lignes($id);
        self::assertSame(5000, $lignes[0]['prix_unitaire_ariary']);
        self::assertSame('Poivre', $lignes[0]['nom_produit']);
        self::assertSame(10000, $lignes[0]['sous_total']);
        self::assertSame(22000, $this->commandes->lister()[0]['total']);
    }

    public function testRejectsInvalidClientOrProductWithoutPartialInsert(): void
    {
        self::assertNull($this->commandes->creer(2, 1, null, [['id_produit' => 1, 'quantite' => 1]]));
        self::assertNull($this->commandes->creer(1, 1, null, [['id_produit' => 3, 'quantite' => 1]]));
        self::assertNull($this->commandes->creer(1, 1, null, [
            ['id_produit' => 1, 'quantite' => 1],
            ['id_produit' => 999, 'quantite' => 1],
        ]));
        self::assertNull($this->commandes->creer(1, 1, null, []));
        self::assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM commandes')->fetchColumn());
        self::assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM lignes_commande')->fetchColumn());
    }

    public function testControllerCreatesOrderMergingDuplicateProducts(): void
    {
        $this->session->set('utilisateur_id', 1);
        $data = [
            'csrf' => $this->auth->jetonCsrf(),
            'id_client' => '1',
            'produit' => ['1', '1', '', '', ''],
            'quantite' => ['2', '3', '', '', ''],
        ];
        $controller = $this->controleur($data, ['render', 'response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $reponse->expects(self::once())->method('status')->with(303);
        $reponse->expects(self::once())->method('header')->with('Location', '/commandes/1');
        $this->app->method('response')->willReturn($reponse);

        $controller->creer();

        self::assertSame(5, $this->commandes->lignes(1)[0]['quantite']);
    }

    public function testControllerRejectsBadQuantityAndMissingCsrf(): void
    {
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'id_client' => '1',
            'produit' => ['1'], 'quantite' => ['0'],
        ], ['render', 'response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $reponse->expects(self::once())->method('status')->with(422);
        $this->app->method('response')->willReturn($reponse);
        $this->app->expects(self::once())->method('render')->with('commandes/nouveau');
        $controller->creer();
        self::assertSame([], $this->commandes->lister());

        $controller = $this->controleur(['id_client' => '1'], ['halt']);
        $this->app->expects(self::once())->method('halt')->with(403);
        $controller->creer();
    }

    public function testViewsEscapeContentAndNavigationHasLink(): void
    {
        $id = $this->commandes->creer(1, 1, '<i>x</i>', [['id_produit' => 2, 'quantite' => 1]]);
        self::assertNotNull($id);
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('peut_consulter_commandes', true);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('commandes/detail', [
            'base_url' => '/', 'commande' => $commande, 'lignes' => $this->commandes->lignes($id),
        ]);
        self::assertStringContainsString('Vanille &lt;b&gt;', $html);
        self::assertStringContainsString('&lt;i&gt;x&lt;/i&gt;', $html);
        self::assertStringContainsString('href="/commandes"', $html);
    }

    public function testAdminCannotCreateButCanConsult(): void
    {
        $this->db->exec('UPDATE utilisateurs SET id_role = 3 WHERE id = 1');
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['halt', 'render']);
        $this->app->expects(self::once())->method('halt')->with(403);
        $this->app->expects(self::once())->method('render')->with('commandes/liste');
        $controller->formulaireCreation();
        $controller->liste();
    }

    /** @var Engine&\PHPUnit\Framework\MockObject\MockObject */
    private $app;

    /**
     * @param array<string,mixed> $data
     * @param list<string> $methodes
     */
    private function controleur(array $data, array $methodes): CommandeController
    {
        $request = new Request();
        $request->data->setData($data);
        $this->app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(array_values(array_unique(array_merge($methodes, ['request']))))->getMock();
        $this->app->method('request')->willReturn($request);

        return new CommandeController(
            $this->app,
            $this->commandes,
            new Client($this->db),
            $this->auth,
            new Autorisation(),
            new Config([])
        );
    }
}
