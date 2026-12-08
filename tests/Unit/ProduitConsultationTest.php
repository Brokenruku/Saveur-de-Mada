<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProduitController;
use App\Controller\AuthentificationController;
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
use flight\Session;
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class ProduitConsultationTest extends TestCase
{
    private SimplePdo $db;
    private Produit $produits;
    private Session $session;
    private Authentification $auth;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        foreach (['20261207000000_epices.sql', '20261208110000_images_produits.sql', '20261208120000_catalogue_images.sql'] as $fichier) {
            $sql = file_get_contents(__DIR__ . '/../../migrations/' . $fichier);
            self::assertIsString($sql);
            $this->db->exec($sql);
        }
        $seed = file_get_contents(__DIR__ . '/../../database/seed.sql');
        self::assertIsString($seed);
        $this->db->exec($seed);
        $this->produits = new Produit($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_produits_test_']);
        $this->auth = new Authentification(new Utilisateur($this->db), new TentativeConnexion($this->db), $this->session);
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testCatalogueShowsOneProductPerImageAndEscapesHtml(): void
    {
        $produits = $this->produits->lister();
        $fichiers = glob(dirname(__DIR__, 2) . '/public/assets/images/*.png');
        self::assertIsArray($fichiers);
        $images = [];
        foreach ($produits as $produit) {
            self::assertIsString($produit['image']);
            $images[] = basename($produit['image']);
        }
        sort($images);
        $attendues = array_map('basename', $fichiers);
        sort($attendues);
        self::assertSame($attendues, $images);
        self::assertCount(19, $produits);
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/', 'produits' => $produits, 'page' => 1, 'total_pages' => 1,
            'recherche' => '',
        ]);
        self::assertStringContainsString('/boutique/assets/images/poivre-noir-en-grains.png', $html);
        self::assertStringContainsString('/boutique/assets/images/clous-de-girofle.png', $html);
        self::assertStringContainsString('Poivre blanc', $html);
        self::assertStringNotContainsString('Poivre vert', $html);
        $this->db->runQuery('UPDATE produits SET nom = ?, image = ? WHERE sku = ?', ['<epice>', 'assets/images/"test".png', 'POIVRE-NOIR-100']);
        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/', 'produits' => $this->produits->lister(), 'page' => 1, 'total_pages' => 1,
            'recherche' => '',
        ]);
        self::assertStringContainsString('&lt;epice&gt;', $html);
        self::assertStringNotContainsString('<epice>', $html);
        self::assertStringContainsString('assets/images/&quot;test&quot;.png', $html);
        $this->db->exec("UPDATE produits SET est_actif = 0 WHERE sku = 'POIVRE-NOIR-100'");
        $this->db->exec("UPDATE categories SET supprime_le = '2026-01-01' WHERE nom = 'Herbes'");
        self::assertCount(17, $this->produits->lister());
    }

    public function testProductPagesUseLimitAndOffset(): void
    {
        $premierePage = $this->produits->lister(10, 0);
        $deuxiemePage = $this->produits->lister(10, 10);

        self::assertSame(19, $this->produits->compterActifs());
        self::assertCount(10, $premierePage);
        self::assertCount(9, $deuxiemePage);
        self::assertNotSame($premierePage[0]['nom'], $deuxiemePage[0]['nom']);
    }

    public function testProductSearchFiltersResultsAndCounts(): void
    {
        $resultats = $this->produits->lister(10, 0, 'POIVRE-NOIR-100');

        self::assertCount(1, $resultats);
        self::assertSame(1, $this->produits->compterActifs('POIVRE-NOIR-100'));
        self::assertSame([], $this->produits->lister(10, 0, 'aucun-produit-correspondant'));
        self::assertSame(0, $this->produits->compterActifs('aucun-produit-correspondant'));
    }

    public function testSearchFormAndPaginationKeepTheSearchTerm(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');

        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/',
            'produits' => $this->produits->lister(10, 0),
            'page' => 1,
            'total_pages' => 2,
            'recherche' => 'poivre blanc',
        ]);

        self::assertStringContainsString('name="q"', $html);
        self::assertStringContainsString('value="poivre blanc"', $html);
        self::assertStringContainsString('/boutique/produits?page=2&amp;q=poivre%20blanc', $html);
    }

    public function testVisitorCanSeeProductsOnHomeAndProductPage(): void
    {
        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::exactly(2))->method('render')->withConsecutive(
            ['auth/accueil', self::callback(static function (array $data): bool {
                return $data['utilisateur'] === null && count($data['produits']) === 19;
            })],
            ['produits/liste', self::callback(static function (array $data): bool {
                return count($data['produits']) === 10
                    && $data['page'] === 1
                    && $data['total_pages'] === 2
                    && $data['recherche'] === '';
            })]
        );
        (new AuthentificationController($app, $this->auth, new Autorisation(), new Config([]), $this->produits))->accueil();
        (new ProduitController($app, $this->produits))->liste();
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('auth/accueil', ['base_url' => '/', 'utilisateur' => null, 'produits' => $this->produits->lister()]);
        self::assertStringContainsString('Poivre blanc', $html);
        self::assertStringContainsString('/assets/images/poivre-blanc-en-grains.png', $html);
    }
}
