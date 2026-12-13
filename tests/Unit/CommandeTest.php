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
        foreach ([
            '20261207000000_epices',
            '20261208110000_images_produits',
            '20261211100000_corbeille_produits',
            '20261213093000_historique_statuts_commandes',
        ] as $m) {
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
            'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
             VALUES (1, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
            [1, 'Test', 'test@example.test', 'hash']
        );
        $this->db->runQuery(
            'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
             VALUES (2, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
            [2, '<script>alert(1)</script>', 'acteur@example.test', 'hash2']
        );
        $this->commandes = new Commande($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_commandes_test_']);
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

    public function testDraftCommandCanBeModifiedButUnavailableProductsLeaveItUnchanged(): void
    {
        $id = $this->commandes->creer(1, 1, 'note originale', [['id_produit' => 1, 'quantite' => 2]]);
        self::assertNotNull($id);

        self::assertFalse($this->commandes->modifierBrouillon(
            $id,
            1,
            'ne doit pas être enregistré',
            [['id_produit' => 999, 'quantite' => 1]]
        ));
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('note originale', $commande['notes']);
        self::assertSame('Poivre', $this->commandes->lignes($id)[0]['nom_produit']);
        self::assertSame(2, $this->commandes->lignes($id)[0]['quantite']);

        self::assertTrue($this->commandes->modifierBrouillon(
            $id,
            1,
            'note modifiée',
            [['id_produit' => 2, 'quantite' => 3]]
        ));
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('note modifiée', $commande['notes']);
        self::assertSame('Vanille <b>', $this->commandes->lignes($id)[0]['nom_produit']);
        self::assertSame(3, $this->commandes->lignes($id)[0]['quantite']);
        self::assertSame(36000, $commande['total']);

        $this->db->runQuery("UPDATE commandes SET statut = 'confirmed' WHERE id = ?", [$id]);
        self::assertFalse($this->commandes->modifierBrouillon(
            $id,
            1,
            'modification interdite',
            [['id_produit' => 1, 'quantite' => 1]]
        ));
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('note modifiée', $commande['notes']);
        self::assertSame('Vanille <b>', $this->commandes->lignes($id)[0]['nom_produit']);
    }

    /** @dataProvider transitionsStatut */
    public function testStatusTransitionsAreEnforced(string $depart, string $cible, bool $autorisee): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        $this->db->runQuery('UPDATE commandes SET statut = ? WHERE id = ?', [$depart, $id]);

        self::assertSame($autorisee, $this->commandes->changerStatut($id, $depart, $cible, 1));
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame($autorisee ? $cible : $depart, $commande['statut']);
        self::assertCount($autorisee ? 1 : 0, $this->commandes->historiqueStatuts($id));
    }

    /** @return array<string,array{string,string,bool}> */
    public static function transitionsStatut(): array
    {
        return [
            'accepter brouillon' => ['draft', 'confirmed', true],
            'annuler brouillon' => ['draft', 'cancelled', true],
            'terminer acceptée' => ['confirmed', 'completed', true],
            'annuler acceptée' => ['confirmed', 'cancelled', true],
            'terminer brouillon' => ['draft', 'completed', false],
            'réaccepter' => ['confirmed', 'confirmed', false],
            'annuler terminée' => ['completed', 'cancelled', false],
            'réactiver annulée' => ['cancelled', 'confirmed', false],
            'statut invalide' => ['draft', 'invalide', false],
        ];
    }

    public function testStatusUpdateRejectsStaleAndDeletedOrders(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        self::assertTrue($this->commandes->changerStatut($id, 'draft', 'confirmed', 1));
        self::assertFalse($this->commandes->changerStatut($id, 'draft', 'cancelled', 1));
        $this->db->runQuery('UPDATE commandes SET supprime_le = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
        self::assertFalse($this->commandes->changerStatut($id, 'confirmed', 'completed', 1));
        self::assertCount(1, $this->commandes->historiqueStatuts($id));
    }

    public function testHistoryInsertFailureRollsBackStatusUpdate(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        try {
            $this->commandes->changerStatut($id, 'draft', 'confirmed', 999);
            self::fail('L’utilisateur inexistant doit être refusé par la clé étrangère.');
        } catch (\PDOException $e) {
            self::assertFalse($this->db->inTransaction());
        }

        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('draft', $commande['statut']);
        self::assertSame([], $this->commandes->historiqueStatuts($id));
    }

    public function testHistoryIsOrderedAndEscapedInOrderDetail(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        self::assertTrue($this->commandes->changerStatut($id, 'draft', 'confirmed', 2));
        self::assertTrue($this->commandes->changerStatut($id, 'confirmed', 'completed', 2));
        $historique = $this->commandes->historiqueStatuts($id);
        self::assertSame(['draft', 'confirmed'], array_column($historique, 'ancien_statut'));
        self::assertSame(['confirmed', 'completed'], array_column($historique, 'nouveau_statut'));
        self::assertSame('<script>alert(1)</script>', $historique[0]['utilisateur']);

        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', true);
        $view->set('peut_consulter_commandes', true);
        $view->set('est_connecte', true);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('commandes/detail', [
            'base_url' => '/',
            'commande' => $commande,
            'lignes' => $this->commandes->lignes($id),
            'historique_statuts' => $historique,
            'peut_changer_statut' => false,
            'csrf_statut' => '',
            'peut_modifier' => false,
        ]);
        self::assertStringContainsString('Historique des statuts', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('Brouillon', $html);
        self::assertStringContainsString('Acceptée', $html);
        self::assertStringContainsString('Terminée', $html);
    }

    public function testStatusEndpointRecordsTheConnectedUserNotTheOrderCreator(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        $this->session->set('utilisateur_id', 2);
        $this->session->set('auth_empreinte', hash('sha256', 'hash2'));
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'statut' => 'confirmed',
        ], ['response']);
        $response = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $response->expects(self::once())->method('status')->with(303);
        $response->expects(self::once())->method('header')->with('Location', '/commandes/' . $id);
        $this->app->method('response')->willReturn($response);

        $controller->changerStatut((string) $id);

        self::assertSame(2, (int) $this->db->runQuery(
            'SELECT id_utilisateur FROM historique_statuts_commandes WHERE id_commande = ?',
            [$id]
        )->fetchColumn());
    }

    public function testManagerCanChangeStatusAndSeeAvailableActions(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        $this->db->exec('UPDATE utilisateurs SET id_role = 2 WHERE id = 1');
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'statut' => 'confirmed',
        ], ['response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $reponse->expects(self::once())->method('status')->with(303);
        $reponse->expects(self::once())->method('header')->with('Location', '/commandes/' . $id);
        $this->app->method('response')->willReturn($reponse);
        $controller->changerStatut((string) $id);
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('confirmed', $commande['statut']);
        self::assertSame(1, (int) $this->db->runQuery(
            'SELECT id_utilisateur FROM historique_statuts_commandes WHERE id_commande = ?',
            [$id]
        )->fetchColumn());

        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', true);
        $view->set('peut_consulter_commandes', true);
        $view->set('est_connecte', true);
        $view->set('csrf_deconnexion', '');
        $data = [
            'base_url' => '/', 'commande' => $commande, 'lignes' => $this->commandes->lignes($id),
            'historique_statuts' => $this->commandes->historiqueStatuts($id),
            'peut_changer_statut' => true, 'csrf_statut' => 'jeton',
        ];
        $html = $view->fetch('commandes/detail', $data);
        self::assertStringContainsString('Acceptée', $html);
        self::assertStringContainsString('value="completed">Terminer', $html);
        self::assertStringContainsString('value="cancelled">Annuler', $html);
        self::assertStringNotContainsString('value="confirmed">Accepter', $html);
        $data['peut_changer_statut'] = false;
        self::assertStringNotContainsString('/statut', $view->fetch('commandes/detail', $data));
    }

    public function testStatusEndpointAllowsAdminsButChecksCsrfAndTransitions(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'statut' => 'confirmed',
        ], ['halt']);
        $this->app->expects(self::once())->method('halt')->with(403, 'Accès interdit.');
        $controller->changerStatut((string) $id);

        $controller = $this->controleur([
            'csrf' => 'invalide', 'statut' => 'confirmed',
        ], ['halt']);
        $this->db->exec('UPDATE utilisateurs SET id_role = 3 WHERE id = 1');
        $this->app->expects(self::once())->method('halt')->with(403, 'Formulaire expiré ou invalide.');
        $controller->changerStatut((string) $id);

        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'statut' => 'completed',
        ], ['halt']);
        $this->app->expects(self::once())->method('halt')->with(422, 'Changement de statut impossible pour cette commande.');
        $controller->changerStatut((string) $id);
        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('draft', $commande['statut']);
        self::assertSame(0, (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM historique_statuts_commandes WHERE id_commande = ?',
            [$id]
        )->fetchColumn());
    }

    public function testOrderListFiltersByStatusAndSortsByDate(): void
    {
        $premiere = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        $deuxieme = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        $troisieme = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($premiere);
        self::assertNotNull($deuxieme);
        self::assertNotNull($troisieme);

        $this->db->runQuery(
            "UPDATE commandes SET statut = 'confirmed', commande_le = '2026-12-03 10:00:00' WHERE id = ?",
            [$premiere]
        );
        $this->db->runQuery(
            "UPDATE commandes SET statut = 'completed', commande_le = '2026-12-01 10:00:00' WHERE id = ?",
            [$deuxieme]
        );
        $this->db->runQuery(
            "UPDATE commandes SET statut = 'confirmed', commande_le = '2026-12-02 10:00:00' WHERE id = ?",
            [$troisieme]
        );

        self::assertSame(
            [$troisieme, $premiere],
            array_column($this->commandes->lister('confirmed', 'date_asc'), 'id')
        );
        self::assertSame(
            [$premiere, $troisieme],
            array_column($this->commandes->lister('confirmed', 'date_desc'), 'id')
        );
        self::assertSame(
            [$premiere, $troisieme, $deuxieme],
            array_column($this->commandes->lister('invalide', 'invalide'), 'id')
        );
    }

    public function testListControllerAppliesStatusAndDateQueryParameters(): void
    {
        $premiere = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        $deuxieme = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($premiere);
        self::assertNotNull($deuxieme);
        $this->db->runQuery(
            "UPDATE commandes SET statut = 'confirmed', commande_le = '2026-12-01 10:00:00' WHERE id = ?",
            [$premiere]
        );
        $this->db->runQuery(
            "UPDATE commandes SET statut = 'completed', commande_le = '2026-12-02 10:00:00' WHERE id = ?",
            [$deuxieme]
        );
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['render'], ['statut' => 'confirmed', 'tri' => 'date_asc']);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/liste',
            self::callback(static function (array $data) use ($premiere): bool {
                return $data['statut'] === 'confirmed'
                    && $data['tri'] === 'date_asc'
                    && array_column($data['commandes'], 'id') === [$premiere];
            })
        );

        $controller->liste();
    }

    public function testOverdueOrdersAreFilteredAndListedByDatabaseQuery(): void
    {
        $dateRetard = date('Y-m-d H:i:s', time() - (8 * 86400));
        $dateRecente = date('Y-m-d H:i:s');
        $idsEnRetard = [];
        foreach ([
            ['RETARD-DRAFT', 'draft', $dateRetard],
            ['RETARD-CONFIRMED', 'confirmed', $dateRetard],
            ['RETARD-COMPLETED', 'completed', $dateRetard],
            ['RECENTE-CONFIRMED', 'confirmed', $dateRecente],
        ] as [$reference, $statut, $date]) {
            $this->db->runQuery(
                'INSERT INTO commandes (reference, id_client, cree_par, statut, commande_le)
                 VALUES (?, 1, 1, ?, ?)',
                [$reference, $statut, $date]
            );
            if (strpos($reference, 'RETARD-') === 0 && $statut !== 'completed') {
                $idsEnRetard[] = (int) $this->db->lastInsertId();
            }
        }

        self::assertSame(2, $this->commandes->compterActives('tous', true));
        self::assertSame(
            $idsEnRetard,
            array_column($this->commandes->lister('tous', 'date_asc', null, 0, true), 'id')
        );

        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['render'], ['retard' => '1', 'tri' => 'date_asc']);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/liste',
            self::callback(static function (array $data) use ($idsEnRetard): bool {
                self::assertTrue($data['retard']);
                self::assertSame(2, $data['total_commandes']);
                self::assertSame($idsEnRetard, array_column($data['commandes'], 'id'));

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', true);
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $html = $view->fetch('commandes/liste', array_merge(['base_url' => '/'], $data));
                self::assertStringContainsString('name="retard" value="1" checked', $html);
                self::assertStringContainsString('7 jours minimum', $html);
                return true;
            })
        );

        $controller->liste();
    }

    public function testCommandListPaginatesAndKeepsFiltersInNavigationLinks(): void
    {
        $ids = [];
        for ($i = 1; $i <= 12; $i++) {
            $this->db->runQuery(
                'INSERT INTO commandes (reference, id_client, cree_par, statut, commande_le)
                 VALUES (?, 1, 1, ?, ?)',
                [sprintf('PAGE-%02d', $i), 'confirmed', sprintf('2026-12-%02d 10:00:00', $i)]
            );
            $ids[] = (int) $this->db->lastInsertId();
        }
        $this->db->runQuery(
            'INSERT INTO commandes (reference, id_client, cree_par, statut, commande_le)
             VALUES (?, 1, 1, ?, ?)',
            ['PAGE-CANCELLED', 'cancelled', '2026-12-13 10:00:00']
        );

        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur(
            [],
            ['render'],
            ['statut' => 'confirmed', 'tri' => 'date_asc', 'page' => '900']
        );
        $this->app->expects(self::once())->method('render')->with(
            'commandes/liste',
            self::callback(function (array $data) use ($ids): bool {
                self::assertSame(2, $data['page']);
                self::assertSame(2, $data['total_pages']);
                self::assertSame(12, $data['total_commandes']);
                self::assertSame([$ids[10], $ids[11]], array_column($data['commandes'], 'id'));

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', true);
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $html = $view->fetch('commandes/liste', array_merge([
                    'base_url' => '/',
                ], $data));

                self::assertStringContainsString('Page 2 sur 2', $html);
                self::assertStringContainsString(
                    'commandes?page=1&amp;statut=confirmed&amp;tri=date_asc',
                    $html
                );
                return true;
            })
        );

        $controller->liste();
    }

    public function testDraftCommandEditFormLoadsCurrentValues(): void
    {
        $id = $this->commandes->creer(1, 1, 'À vérifier', [['id_produit' => 1, 'quantite' => 2]]);
        self::assertNotNull($id);
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['render']);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/nouveau',
            self::callback(function (array $data) use ($id): bool {
                if ($data['edition'] !== true
                    || $data['id_commande'] !== $id
                    || $data['id_client'] !== '1'
                    || $data['notes'] !== 'À vérifier'
                    || $data['lignes'] !== [['produit' => '1', 'quantite' => '2']]) {
                    return false;
                }

                $view = new View(dirname(__DIR__, 2) . '/app/views');
                $view->set('peut_consulter_clients', false);
                $view->set('peut_consulter_commandes', true);
                $view->set('est_connecte', true);
                $view->set('csrf_deconnexion', '');
                $html = $view->fetch('commandes/nouveau', array_merge([
                    'base_url' => '/',
                    'csp_nonce' => 'nonce',
                ], $data));

                return strpos($html, 'action="/commandes/' . $id . '/modifier"') !== false
                    && strpos($html, 'Enregistrer les modifications') !== false;
            })
        );

        $controller->formulaireModification((string) $id);
    }

    public function testControllerModifiesDraftAndRejectsOtherStatuses(): void
    {
        $id = $this->commandes->creer(1, 1, null, [['id_produit' => 1, 'quantite' => 1]]);
        self::assertNotNull($id);
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(),
            'id_client' => '1',
            'notes' => 'Modifiée',
            'produit' => ['2'],
            'quantite' => ['2'],
            'lignes_fin' => 'oui',
        ], ['response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $reponse->expects(self::once())->method('status')->with(303);
        $reponse->expects(self::once())->method('header')->with('Location', '/commandes/' . $id);
        $this->app->method('response')->willReturn($reponse);

        $controller->modifier((string) $id);

        $commande = $this->commandes->trouverActive($id);
        self::assertNotNull($commande);
        self::assertSame('Modifiée', $commande['notes']);
        self::assertSame(24000, $commande['total']);

        $this->db->runQuery("UPDATE commandes SET statut = 'confirmed' WHERE id = ?", [$id]);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(),
            'id_client' => '1',
            'notes' => 'Ne pas modifier',
            'produit' => ['1'],
            'quantite' => ['1'],
            'lignes_fin' => 'oui',
        ], ['halt']);
        $this->app->expects(self::once())->method('halt')->with(
            409,
            'Seules les commandes en brouillon peuvent être modifiées.'
        );
        $controller->modifier((string) $id);
        self::assertSame('Modifiée', $this->commandes->trouverActive($id)['notes'] ?? null);
    }

    public function testControllerCreatesOrderMergingDuplicateProducts(): void
    {
        $this->session->set('utilisateur_id', 1);
        $data = [
            'csrf' => $this->auth->jetonCsrf(),
            'id_client' => '1',
            'produit' => ['1', '1', '', '', ''],
            'quantite' => ['2', '3', '', '', ''],
            'lignes_fin' => 'oui',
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
            'lignes_fin' => 'oui',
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

    public function testMoreThanFiveLinesAreSaved(): void
    {
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'id_client' => '1',
            'produit' => ['1', '1', '1', '1', '1', '2'],
            'quantite' => ['1', '1', '1', '1', '1', '2'],
            'lignes_fin' => 'oui',
        ], ['response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status', 'header', 'send'])->getMock();
        $reponse->expects(self::once())->method('status')->with(303);
        $this->app->method('response')->willReturn($reponse);

        $controller->creer();

        $lignes = $this->commandes->lignes(1);
        self::assertCount(2, $lignes);
        self::assertSame(5, $lignes[0]['quantite']);
        self::assertSame(2, $lignes[1]['quantite']);
        $commande = $this->commandes->trouverActive(1);
        self::assertNotNull($commande);
        self::assertSame(49000, $commande['total']);
    }

    public function testInvalidAdditionalLinePreservesAllEntries(): void
    {
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'id_client' => '1',
            'produit' => ['1', '1', '1', '1', '1', '2'],
            'quantite' => ['1', '1', '1', '1', '1', '0'],
            'lignes_fin' => 'oui',
        ], ['render', 'response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $reponse->expects(self::once())->method('status')->with(422);
        $this->app->method('response')->willReturn($reponse);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/nouveau',
            self::callback(static function (array $data): bool {
                return count($data['lignes']) === 6
                    && $data['lignes'][5] === ['produit' => '2', 'quantite' => '0'];
            })
        );
        $controller->creer();
        self::assertSame([], $this->commandes->lister());
    }

    public function testTruncatedSubmissionDoesNotCreateOrder(): void
    {
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([
            'csrf' => $this->auth->jetonCsrf(), 'id_client' => '1',
            'produit' => ['1'], 'quantite' => ['1'],
        ], ['render', 'response']);
        $reponse = $this->getMockBuilder(\flight\net\Response::class)->disableOriginalConstructor()
            ->onlyMethods(['status'])->getMock();
        $reponse->expects(self::once())->method('status')->with(422);
        $this->app->method('response')->willReturn($reponse);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/nouveau',
            self::callback(static function (array $data): bool {
                return $data['erreur'] !== '' && count($data['lignes']) === 1;
            })
        );
        $controller->creer();
        self::assertSame([], $this->commandes->lister());
    }

    public function testCreationFormStartsWithOneLineAndLoadsNonceProtectedScript(): void
    {
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['render']);
        $this->app->expects(self::once())->method('render')->with(
            'commandes/nouveau',
            self::callback(static function (array $data): bool {
                return $data['lignes'] === [['produit' => '', 'quantite' => '']];
            })
        );
        $controller->formulaireCreation();

        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('peut_consulter_commandes', true);
        $view->set('est_connecte', true);
        $view->set('csrf_deconnexion', '');
        $html = $view->fetch('commandes/nouveau', [
            'base_url' => '/boutique/', 'csrf' => 'jeton', 'csp_nonce' => 'nonce',
            'erreur' => '', 'id_client' => '', 'notes' => '',
            'lignes' => [['produit' => '', 'quantite' => '']],
            'clients' => [], 'produits' => $this->commandes->produitsCommandables(),
        ]);
        self::assertSame(1, substr_count($html, 'name="produit[]"'));
        self::assertStringContainsString('id="ajouter-ligne"', $html);
        self::assertStringContainsString('nonce="nonce" src="/boutique/assets/js/commande.js"', $html);
        $document = new \DOMDocument();
        self::assertTrue($document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new \DOMXPath($document);
        $bouton = $xpath->query('//fieldset/button[@id="ajouter-ligne"]');
        self::assertNotFalse($bouton);
        self::assertSame(1, $bouton->length);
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
            'historique_statuts' => [],
            'peut_modifier' => true,
        ]);
        self::assertStringContainsString('Vanille &lt;b&gt;', $html);
        self::assertStringContainsString('&lt;i&gt;x&lt;/i&gt;', $html);
        self::assertStringContainsString('href="/commandes"', $html);
        self::assertStringContainsString('commandes/' . $id . '/modifier', $html);
        $commande['statut'] = 'confirmed';
        $html = $view->fetch('commandes/detail', [
            'base_url' => '/', 'commande' => $commande, 'lignes' => $this->commandes->lignes($id),
            'historique_statuts' => [],
            'peut_modifier' => true,
        ]);
        self::assertStringNotContainsString('commandes/' . $id . '/modifier', $html);
    }

    public function testAdminCanCreateAndConsultOrders(): void
    {
        $this->db->exec('UPDATE utilisateurs SET id_role = 3 WHERE id = 1');
        $this->session->set('utilisateur_id', 1);
        $controller = $this->controleur([], ['halt', 'render']);
        $this->app->expects(self::never())->method('halt');
        $this->app->expects(self::exactly(2))->method('render')->willReturnCallback(
            static function (string $vue, array $donnees): void {
                self::assertContains($vue, ['commandes/nouveau', 'commandes/liste']);
                if ($vue === 'commandes/nouveau') {
                    self::assertSame('', $donnees['erreur']);
                } else {
                    self::assertTrue($donnees['peut_gerer']);
                    self::assertTrue($donnees['peut_changer_statut']);
                }
            }
        );
        $controller->formulaireCreation();
        $controller->liste();
    }

    /** @var Engine&\PHPUnit\Framework\MockObject\MockObject */
    private $app;

    /**
     * @param array<string,mixed> $data
     * @param list<string> $methodes
     * @param array<string,mixed> $query
     */
    private function controleur(array $data, array $methodes, array $query = []): CommandeController
    {
        $request = new Request();
        $request->data->setData($data);
        $request->query->setData($query);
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
