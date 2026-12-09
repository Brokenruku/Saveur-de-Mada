<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProduitController;
use App\Model\Produit;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class ProduitConsultationTest extends TestCase
{
    private SimplePdo $db;
    private Produit $produits;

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
            'recherche' => '', 'categories' => $this->produits->categoriesActives(),
            'categorie' => null, 'tri' => 'nom_asc',
        ]);
        self::assertStringContainsString('/boutique/assets/images/poivre-noir-en-grains.png', $html);
        self::assertStringContainsString('/boutique/assets/images/clous-de-girofle.png', $html);
        self::assertStringContainsString('/boutique/produits/' . $produits[0]['id'], $html);
        self::assertStringContainsString('Poivre blanc', $html);
        self::assertStringNotContainsString('Poivre vert', $html);
        $this->db->runQuery('UPDATE produits SET nom = ?, image = ? WHERE sku = ?', ['<epice>', 'assets/images/"test".png', 'POIVRE-NOIR-100']);
        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/', 'produits' => $this->produits->lister(), 'page' => 1, 'total_pages' => 1,
            'recherche' => '', 'categories' => $this->produits->categoriesActives(),
            'categorie' => null, 'tri' => 'nom_asc',
        ]);
        self::assertStringContainsString('&lt;epice&gt;', $html);
        self::assertStringNotContainsString('<epice>', $html);
        self::assertStringContainsString('assets/images/&quot;test&quot;.png', $html);
        $this->db->exec("UPDATE produits SET est_actif = 0 WHERE sku = 'POIVRE-NOIR-100'");
        $this->db->exec("UPDATE categories SET supprime_le = '2026-01-01' WHERE nom = 'Herbes'");
        self::assertCount(17, $this->produits->lister());
    }

    public function testProductDetailsIncludeOnlyAvailableProducts(): void
    {
        $id = (int) $this->db->runQuery(
            'SELECT id FROM produits WHERE sku = ?',
            ['POIVRE-NOIR-100']
        )->fetchColumn();

        $produit = $this->produits->trouverActif($id);
        self::assertNotNull($produit);
        self::assertSame('Poivre noir en grains', $produit['nom']);
        self::assertSame('Poivres', $produit['categorie']);
        self::assertSame('POIVRE-NOIR-100', $produit['sku']);
        self::assertNull($this->produits->trouverActif(999));

        $this->db->runQuery('UPDATE produits SET est_actif = 0 WHERE id = ?', [$id]);
        self::assertNull($this->produits->trouverActif($id));
    }

    public function testProductDetailViewEscapesProductContent(): void
    {
        $id = (int) $this->db->runQuery(
            'SELECT id FROM produits WHERE sku = ?',
            ['POIVRE-NOIR-100']
        )->fetchColumn();
        $this->db->runQuery(
            'UPDATE produits SET description = ?, origine = ? WHERE id = ?',
            ['<script>alert("x")</script>', 'Madagascar & environs', $id]
        );
        $produit = $this->produits->trouverActif($id);
        self::assertNotNull($produit);

        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('produits/detail', [
            'base_url' => '/boutique/',
            'produit' => $produit,
        ]);

        self::assertStringContainsString('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('Madagascar &amp; environs', $html);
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

    public function testCategoryFilterAndPriceSortWork(): void
    {
        $categories = $this->produits->categoriesActives();
        $poivres = array_values(array_filter(
            $categories,
            static function (array $category): bool {
                return $category['nom'] === 'Poivres';
            }
        ));
        self::assertCount(1, $poivres);
        $categorieId = $poivres[0]['id'];

        $resultatsCategorie = $this->produits->lister(10, 0, '', $categorieId);
        self::assertCount(2, $resultatsCategorie);
        self::assertSame(2, $this->produits->compterActifs('', $categorieId));
        self::assertSame(['Poivres', 'Poivres'], array_column($resultatsCategorie, 'categorie'));

        $prixCroissants = $this->produits->lister(null, 0, '', null, 'prix_asc');
        self::assertSame(8000, $prixCroissants[0]['prix_ariary']);
        self::assertSame(20000, $prixCroissants[count($prixCroissants) - 1]['prix_ariary']);
        $prixDecroissants = $this->produits->lister(null, 0, '', null, 'prix_desc');
        self::assertSame(20000, $prixDecroissants[0]['prix_ariary']);
        self::assertSame(8000, $prixDecroissants[count($prixDecroissants) - 1]['prix_ariary']);
    }

    public function testFiltersAndSortFormStateArePreservedInPagination(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $categories = $this->produits->categoriesActives();
        $categorieId = $categories[0]['id'];

        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/',
            'produits' => $this->produits->lister(10, 0),
            'page' => 1,
            'total_pages' => 2,
            'recherche' => 'poivre blanc',
            'categories' => $categories,
            'categorie' => $categorieId,
            'tri' => 'prix_desc',
        ]);

        self::assertStringContainsString('name="q"', $html);
        self::assertStringContainsString('value="poivre blanc"', $html);
        self::assertStringContainsString('name="categorie"', $html);
        self::assertStringContainsString('name="tri"', $html);
        self::assertStringContainsString('/boutique/?page=2&amp;q=poivre%20blanc&amp;categorie=' . $categorieId . '&amp;tri=prix_desc', $html);
    }

    public function testVisitorSeesPaginatedCatalogueOnHome(): void
    {
        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with(
            'produits/liste',
            self::callback(static function (array $data): bool {
                return count($data['produits']) === 5
                    && $data['page'] === 1
                    && $data['total_pages'] === 4
                    && $data['recherche'] === ''
                    && $data['categorie'] === null
                    && $data['tri'] === 'nom_asc'
                    && $data['categories'] !== [];
            })
        );
        (new ProduitController($app, $this->produits))->liste();
    }

    public function testControllerAppliesCategoryAndSort(): void
    {
        $categories = $this->produits->categoriesActives();
        $poivres = array_values(array_filter(
            $categories,
            static function (array $category): bool {
                return $category['nom'] === 'Poivres';
            }
        ));
        self::assertCount(1, $poivres);

        $request = new Request();
        $request->query->setData([
            'categorie' => (string) $poivres[0]['id'],
            'tri' => 'prix_desc',
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with(
            'produits/liste',
            self::callback(static function (array $data): bool {
                return count($data['produits']) === 2
                    && $data['total_pages'] === 1
                    && $data['categorie'] !== null
                    && $data['tri'] === 'prix_desc'
                    && $data['produits'][0]['nom'] === 'Poivre blanc en grains';
            })
        );

        (new ProduitController($app, $this->produits))->liste();
    }

    public function testControllerRendersProductDetail(): void
    {
        $id = (int) $this->db->runQuery(
            'SELECT id FROM produits WHERE sku = ?',
            ['POIVRE-NOIR-100']
        )->fetchColumn();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render'])->getMock();
        $app->expects(self::once())->method('render')->with(
            'produits/detail',
            self::callback(static function (array $data): bool {
                return $data['produit']['sku'] === 'POIVRE-NOIR-100';
            })
        );

        (new ProduitController($app, $this->produits))->detail($id);
    }

    public function testUnavailableProductDetailReturns404(): void
    {
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $response->expects(self::once())->method('status')->with(404);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['response', 'render'])->getMock();
        $app->method('response')->willReturn($response);
        $app->expects(self::once())->method('render')->with('produits/introuvable');

        (new ProduitController($app, $this->produits))->detail('999');
    }
}
