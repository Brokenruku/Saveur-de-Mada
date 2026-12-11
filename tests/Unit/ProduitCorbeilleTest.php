<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientController;
use App\Controller\ProduitController;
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

final class ProduitCorbeilleTest extends TestCase
{
    private SimplePdo $db;
    private Produit $produits;
    private Commande $commandes;
    private Session $session;
    private Authentification $auth;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => ':memory:']]));
        foreach (['20261207000000_epices.sql', '20261208110000_images_produits.sql'] as $fichier) {
            $sql = file_get_contents(__DIR__ . '/../../migrations/' . $fichier);
            self::assertIsString($sql);
            $this->db->exec($sql);
        }
        $this->db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Epices')");
        $this->db->exec("INSERT INTO produits (id, id_categorie, sku, nom, prix_ariary, libelle_unite, quantite_stock, est_actif, supprime_le)
            VALUES (1, 1, 'A', 'Poivre', 100, 'sachet', 2, 1, NULL),
                   (2, 1, 'B', 'Vanille', 200, 'sachet', 2, 1, NULL),
                   (3, 1, 'C', 'Ancien', 300, 'sachet', 2, 0, '2026-01-01')");
        $this->db->exec("INSERT INTO clients (id, nom) VALUES (1, 'Client')");
        $this->db->exec("INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
            VALUES (1, 3, 'Admin', 'admin@example.test', 'hash', CURRENT_TIMESTAMP)");
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261211100000_corbeille_produits.sql');
        self::assertIsString($migration);
        $this->db->exec($migration);
        $this->produits = new Produit($this->db);
        $this->commandes = new Commande($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_produit_corbeille_test_']);
        $this->session->set('utilisateur_id', 1);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
        $this->auth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $this->session);
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testMigrationPreservesExistingRowsAndBusinessActiveState(): void
    {
        self::assertCount(3, $this->db->runQuery('SELECT * FROM produits')->fetchAll());
        self::assertSame(['Ancien'], array_column($this->produits->listerSupprimes(), 'nom'));
        self::assertTrue($this->produits->traiterCorbeille(3, 1, true));
        self::assertNull($this->produits->trouverActif(3));
        self::assertSame(0, (int) $this->db->runQuery('SELECT est_actif FROM produits WHERE id = 3')->fetchColumn());
    }

    public function testLifecyclePreservesOrdersAndPreventsUseWithOrWithoutOrder(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 2]]);
        self::assertNotNull($id);
        $historique = $this->commandes->lignes($id);
        self::assertTrue($this->produits->supprimer(1, 1));
        self::assertFalse($this->produits->supprimer(1, 1));
        self::assertNull($this->produits->trouverActif(1));
        self::assertNotContains(1, array_column($this->produits->lister(), 'id'));
        self::assertNotContains(1, array_column($this->commandes->produitsCommandables(), 'id'));
        self::assertNull($this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]));
        self::assertFalse($this->commandes->modifierBrouillon($id, 1, null, [['id_produit' => 1, 'quantite' => 1]]));
        self::assertTrue($this->produits->traiterCorbeille(1, 1, true));
        self::assertSame($historique, $this->commandes->lignes($id));
        self::assertNotNull($this->produits->trouverActif(1));
        self::assertTrue($this->produits->supprimer(1, 1));
        self::assertTrue($this->produits->supprimer(2, 1));
        foreach ([1, 2] as $produitId) {
            self::assertTrue($this->produits->traiterCorbeille($produitId, 1, false));
            self::assertFalse($this->produits->traiterCorbeille($produitId, 1, true));
            self::assertFalse($this->produits->traiterCorbeille($produitId, 1, false));
            self::assertNull($this->produits->trouverActif($produitId));
            self::assertNotContains($produitId, array_column($this->produits->listerSupprimes(), 'id'));
            self::assertNotContains($produitId, array_column($this->commandes->produitsCommandables(), 'id'));
            self::assertNull($this->commandes->creer(1, 1, null, [['id_produit' => $produitId, 'quantite' => 1]]));
            self::assertFalse($this->commandes->modifierBrouillon($id, 1, null, [['id_produit' => $produitId, 'quantite' => 1]]));
        }
        self::assertSame($historique, $this->commandes->lignes($id));
        self::assertSame(2, (int) $this->db->runQuery('SELECT COUNT(*) FROM produits WHERE id IN (1, 2) AND suppression_definitive_le IS NOT NULL AND est_actif = 1')->fetchColumn());
        self::assertSame(1, (int) $this->db->runQuery('SELECT COUNT(*) FROM lignes_commande WHERE id_commande = ? AND id_produit = 1', [$id])->fetchColumn());
        self::assertSame(
            ['suppression', 'restauration', 'suppression', 'suppression', 'suppression_definitive', 'suppression_definitive'],
            $this->db->runQuery("SELECT action FROM journaux_audit WHERE type_entite = 'produit' ORDER BY id")->fetchAll(\PDO::FETCH_COLUMN)
        );
    }

    public function testControllerRequiresRolesCsrfAndConfirmation(): void
    {
        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::exactly(8))->method('halt')->withConsecutive(
            [403, 'Accès interdit.'], [403, 'Accès interdit.'], [403, 'Accès interdit.'],
            [403, 'Formulaire expiré ou invalide.'], [422, 'Confirme la suppression du produit.'],
            [403, 'Formulaire expiré ou invalide.'], [403, 'Formulaire expiré ou invalide.'],
            [422, 'Confirme la suppression définitive du produit.']
        );
        $controller = new ProduitController($app, $this->produits, $this->auth, new Autorisation(), new Config([]));
        $this->db->exec('UPDATE utilisateurs SET id_role = 1 WHERE id = 1');
        $controller->supprimer(1);
        $controller->restaurer(1);
        $this->db->exec('UPDATE utilisateurs SET id_role = 2 WHERE id = 1');
        $controller->supprimerDefinitivement(1);
        $request->data->setData(['csrf' => 'invalid']);
        $controller->supprimer(1);
        $request->data->setData(['csrf' => $this->auth->jetonCsrf()]);
        $controller->supprimer(1);
        $this->db->exec('UPDATE utilisateurs SET id_role = 3 WHERE id = 1');
        $request->data->setData(['csrf' => 'invalid', 'confirmation' => 'oui']);
        $controller->restaurer(1);
        $controller->supprimerDefinitivement(1);
        $request->data->setData(['csrf' => $this->auth->jetonCsrf()]);
        $controller->supprimerDefinitivement(1);
        self::assertNotNull($this->produits->trouverActif(1));
    }

    public function testAdminActionsAndSharedView(): void
    {
        $request = new Request();
        $request->data->setData(['csrf' => $this->auth->jetonCsrf(), 'confirmation' => 'oui']);
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::exactly(4))->method('status')->with(303);
        $response->expects(self::exactly(4))->method('header')->withConsecutive(
            ['Location', '/'], ['Location', '/clients/corbeille?etat=produit_restaure'],
            ['Location', '/'], ['Location', '/clients/corbeille?etat=produit_supprime']
        );
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'response'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $controller = new ProduitController($app, $this->produits, $this->auth, new Autorisation(), new Config([]));
        $this->db->exec('UPDATE utilisateurs SET id_role = 2 WHERE id = 1');
        $controller->supprimer(1);
        $this->db->exec('UPDATE utilisateurs SET id_role = 3 WHERE id = 1');
        $controller->restaurer(1);
        $controller->supprimer(1);

        $appVue = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render'])->getMock();
        $appVue->method('request')->willReturn($request);
        $appVue->expects(self::once())->method('render')->with('layout/corbeille', self::callback(
            static function (array $data): bool {
                return in_array('Poivre', array_column($data['produits'], 'nom'), true);
            }
        ));
        (new ClientController($appVue, new Client($this->db), $this->auth, new Autorisation(), new Config([]), $this->produits))->corbeille();

        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('layout/corbeille', [
            'base_url' => '/', 'clients' => [], 'produits' => $this->produits->listerSupprimes(),
            'csrf' => $this->auth->jetonCsrf(), 'message' => '',
        ]);
        self::assertStringContainsString('produits/corbeille/1/restaurer', $html);
        self::assertStringContainsString('produits/corbeille/1/supprimer', $html);
        self::assertStringContainsString('workspace-outline', $html);
        $controller->supprimerDefinitivement(1);
        self::assertFalse($this->produits->traiterCorbeille(1, 1, true));
    }

    public function testDefinitiveStateIsExcludedEvenIfDeletionDateIsCleared(): void
    {
        self::assertTrue($this->produits->supprimer(1, 1));
        self::assertTrue($this->produits->traiterCorbeille(1, 1, false));
        $this->db->exec('UPDATE produits SET supprime_le = NULL WHERE id = 1');
        self::assertNull($this->produits->trouverActif(1));
        self::assertNotContains(1, array_column($this->produits->lister(), 'id'));
        self::assertNotContains(1, array_column($this->commandes->produitsCommandables(), 'id'));
        self::assertNull($this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]));
        self::assertFalse($this->produits->supprimer(1, 1));
    }
}
