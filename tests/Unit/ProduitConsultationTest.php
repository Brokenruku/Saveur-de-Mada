<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProduitController;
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

final class ProduitConsultationTest extends TestCase
{
    private SimplePdo $db;
    private Produit $produits;
    private Session $session;
    private Authentification $auth;
    private Config $config;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        foreach (['20261207000000_epices.sql', '20261208110000_images_produits.sql', '20261208120000_catalogue_images.sql', '20261211100000_corbeille_produits.sql'] as $fichier) {
            $sql = file_get_contents(__DIR__ . '/../../migrations/' . $fichier);
            self::assertIsString($sql);
            $this->db->exec($sql);
        }
        $seed = file_get_contents(__DIR__ . '/../../database/seed.sql');
        self::assertIsString($seed);
        $this->db->exec($seed);
        $this->produits = new Produit($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_produits_test_']);
        $this->auth = new Authentification(
            new Utilisateur($this->db),
            new TentativeConnexion($this->db),
            $this->session
        );
        $this->config = new Config([
            'app' => [
                'base_url' => '/boutique/',
            ],
        ]);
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
            'recherche' => '', 'categories' => $this->produits->categoriesActives(),
            'categorie' => null, 'tri' => 'nom_asc', 'peut_gerer' => false, 'stock_bas' => false,
        ]);
        self::assertStringContainsString('/boutique/assets/images/poivre-noir-en-grains.png', $html);
        self::assertStringContainsString('/boutique/assets/images/clous-de-girofle.png', $html);
        self::assertStringContainsString('/boutique/produits/' . $produits[0]['id'], $html);
        self::assertStringContainsString('href="/boutique/assets/css/catalogue.css"', $html);
        self::assertSame(count($produits), substr_count($html, 'class="produit-card"'));
        self::assertStringContainsString('Poivre blanc', $html);
        self::assertStringNotContainsString('Poivre vert', $html);
        $this->db->runQuery('UPDATE produits SET nom = ?, image = ? WHERE sku = ?', ['<epice>', 'assets/images/"test".png', 'POIVRE-NOIR-100']);
        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/', 'produits' => $this->produits->lister(), 'page' => 1, 'total_pages' => 1,
            'recherche' => '', 'categories' => $this->produits->categoriesActives(),
            'categorie' => null, 'tri' => 'nom_asc', 'peut_gerer' => false, 'stock_bas' => false,
        ]);
        self::assertStringContainsString('&lt;epice&gt;', $html);
        self::assertStringNotContainsString('<epice>', $html);
        self::assertStringContainsString('assets/images/&quot;test&quot;.png', $html);
        $this->db->exec("UPDATE produits SET est_actif = 0 WHERE sku = 'POIVRE-NOIR-100'");
        $this->db->exec("UPDATE categories SET supprime_le = '2026-01-01' WHERE nom = 'Herbes'");
        self::assertCount(17, $this->produits->lister());
    }

    public function testCatalogueCardShowsPlaceholderWhenImageIsMissing(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('produits/liste', [
            'base_url' => '/boutique/', 'page' => 1, 'total_pages' => 1,
            'recherche' => '', 'categories' => [], 'categorie' => null,
            'tri' => 'nom_asc', 'peut_gerer' => false, 'stock_bas' => false,
            'produits' => [[
                'id' => 42, 'nom' => 'Vanille', 'categorie' => 'Épices',
                'prix_ariary' => 15000, 'libelle_unite' => 'sachet', 'image' => null,
            ]],
        ]);
        self::assertStringContainsString('Image à venir', $html);
        self::assertStringContainsString('/boutique/produits/42', $html);
        self::assertStringContainsString('15 000 Ar', $html);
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
            'peut_gerer' => false,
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
            'peut_gerer' => false,
            'stock_bas' => false,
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
                    && $data['peut_gerer'] === false
                    && $data['categories'] !== [];
            })
        );
        $this->controller($app)->liste();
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

        $this->controller($app)->liste();
    }

    public function testManagerCanOpenDatabaseFilteredLowStockCatalogue(): void
    {
        $this->db->exec('UPDATE produits SET quantite_stock = 99');
        $this->db->exec("UPDATE produits SET quantite_stock = 5 WHERE sku = 'POIVRE-BLANC-100'");
        $this->db->exec("UPDATE produits SET quantite_stock = 6 WHERE sku = 'POIVRE-NOIR-100'");
        self::assertSame(1, $this->produits->compterStockBas());
        self::assertSame(
            ['Poivre blanc en grains'],
            array_column($this->produits->lister(5, 0, '', null, 'nom_asc', true), 'nom')
        );

        $this->creerUtilisateur('manager', 2);
        $request = new Request();
        $request->query->setData(['stock_bas' => '1']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with(
            'produits/liste',
            self::callback(static function (array $data): bool {
                return $data['stock_bas'] === true
                    && $data['total_pages'] === 1
                    && array_column($data['produits'], 'nom') === ['Poivre blanc en grains'];
            })
        );

        $this->controller($app)->liste();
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

        $this->controller($app)->detail($id);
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

        $this->controller($app)->detail('999');
    }

    public function testManagerCanCreateProductWithCsrf(): void
    {
        $this->creerUtilisateur('manager', 2);
        $categorieId = $this->produits->categoriesActives()[0]['id'];
        $request = new Request();
        $request->data->setData([
            'csrf' => $this->auth->jetonCsrf(),
            'sku' => 'TEST-PRODUIT-001',
            'nom' => 'Produit de test',
            'categorie_id' => (string) $categorieId,
            'description' => 'Description du produit',
            'origine' => 'Madagascar',
            'libelle_unite' => 'sachet',
            'prix_ariary' => '12000',
            'quantite_stock' => '8',
            'image' => 'assets/images/poivre-noir-en-grains.png',
        ]);
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::once())->method('status')->with(303);
        $response->expects(self::once())->method('header')->with(
            'Location',
            self::callback(static function (string $location): bool {
                return strpos($location, '/boutique/produits/') === 0;
            })
        );
        $response->expects(self::once())->method('send');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'response'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $this->controller($app)->creer();

        $produit = $this->db->runQuery(
            'SELECT nom, description, origine, prix_ariary, quantite_stock, image FROM produits WHERE sku = ?',
            ['TEST-PRODUIT-001']
        )->fetch(\PDO::FETCH_ASSOC);
        self::assertIsArray($produit);
        self::assertSame('Produit de test', $produit['nom']);
        self::assertSame('Description du produit', $produit['description']);
        self::assertSame('Madagascar', $produit['origine']);
        self::assertSame(12000, (int) $produit['prix_ariary']);
        self::assertSame(8, (int) $produit['quantite_stock']);
        self::assertSame('assets/images/poivre-noir-en-grains.png', $produit['image']);
    }

    public function testManagerCanModifyProductWithCsrf(): void
    {
        $this->creerUtilisateur('manager', 2);
        $id = (int) $this->db->runQuery(
            'SELECT id FROM produits WHERE sku = ?',
            ['POIVRE-NOIR-100']
        )->fetchColumn();
        $produit = $this->produits->trouverActif($id);
        self::assertNotNull($produit);
        $request = new Request();
        $request->data->setData([
            'csrf' => $this->auth->jetonCsrf(),
            'sku' => $produit['sku'],
            'nom' => 'Poivre noir modifié',
            'categorie_id' => (string) $produit['id_categorie'],
            'description' => 'Description mise à jour',
            'origine' => 'Madagascar',
            'libelle_unite' => $produit['libelle_unite'],
            'prix_ariary' => '13500',
            'quantite_stock' => '12',
            'image' => $produit['image'] ?? '',
        ]);
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::once())->method('status')->with(303);
        $response->expects(self::once())->method('header')->with('Location', '/boutique/produits/' . $id);
        $response->expects(self::once())->method('send');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'response'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $this->controller($app)->modifier((string) $id);

        $updated = $this->produits->trouverActif($id);
        self::assertNotNull($updated);
        self::assertSame('Poivre noir modifié', $updated['nom']);
        self::assertSame(13500, $updated['prix_ariary']);
        self::assertSame(12, $updated['quantite_stock']);
    }

    public function testManagerProductCreationRejectsInvalidCsrfToken(): void
    {
        $this->creerUtilisateur('manager', 2);
        $request = new Request();
        $request->data->setData(['sku' => 'TEST-PRODUIT-INVALID']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('halt')->with(403, 'Formulaire expiré ou invalide.');

        $this->controller($app)->creer();

        self::assertTrue($this->produits->skuDisponible('TEST-PRODUIT-INVALID'));
    }

    public function testManagersAndAdminsCanOpenProductManagementForms(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['halt', 'render'])->getMock();
        $app->expects(self::never())->method('halt');
        $app->expects(self::exactly(2))->method('render')->willReturnCallback(
            static function (string $vue, array $donnees): void {
                self::assertSame('produits/formulaire', $vue);
            }
        );
        $controller = $this->controller($app);

        $this->creerUtilisateur('manager', 2);
        $controller->formulaireCreation();
        $this->creerUtilisateur('admin', 3);
        $controller->formulaireCreation();
    }

    private function controller(Engine $app): ProduitController
    {
        return new ProduitController($app, $this->produits, $this->auth, new Autorisation(), $this->config);
    }

    /** @param 'user'|'manager'|'admin' $role */
    private function creerUtilisateur(string $role, int $id): void
    {
        $roles = ['user' => 1, 'manager' => 2, 'admin' => 3];
        $this->db->runQuery(
            'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
             VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
            [$id, $roles[$role], 'Utilisateur de test', 'produit-' . $id . '@example.test', 'hash']
        );
        $this->session->set('utilisateur_id', $id);
        $this->session->set('auth_empreinte', hash('sha256', 'hash'));
    }
}
