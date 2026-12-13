<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\NavigationMiddleware;
use App\Model\TentativeConnexion;
use App\Model\PreferenceUtilisateur;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\template\View;
use PHPUnit\Framework\TestCase;

final class CorbeilleNavigationTest extends TestCase
{
    /** @dataProvider roles */
    public function testNavigationReserveLaCorbeilleAuxAdministrateurs(int $roleId, bool $visible): void
    {
        $db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => ':memory:']]));
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($schema);
        $db->exec($schema);
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261213220000_preferences_utilisateur.sql');
        self::assertIsString($migration);
        $db->exec($migration);
        $session = new Session(['test_mode' => true, 'prefix' => 'saveur_nav_corbeille_test_']);
        if ($roleId !== 0) {
            $db->runQuery(
                'INSERT INTO utilisateurs (id, id_role, nom, email, mot_de_passe_hash, email_verifie_le)
                 VALUES (1, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
                [$roleId, 'Test', 'test@example.test', 'hash']
            );
            $session->set('utilisateur_id', 1);
            $session->set('auth_empreinte', hash('sha256', 'hash'));
        }
        $auth = new Authentification(new Utilisateur($db), new TentativeConnexion($db), $session);
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['view'])->getMock();
        $app->method('view')->willReturn($view);
        (new NavigationMiddleware($app, $auth, new Autorisation(), new PreferenceUtilisateur($db)))->before([]);

        foreach ([[], ['style_auth' => true], ['style_catalogue' => true]] as $style) {
            $html = $view->fetch('layout/entete', array_merge(['base_url' => '/boutique/', 'titre' => 'Test'], $style));
            if ($visible) {
                self::assertStringContainsString('href="/boutique/clients/corbeille">Corbeille</a>', $html);
                self::assertStringContainsString('href="/boutique/admin/journal">Journal</a>', $html);
            } else {
                self::assertStringNotContainsString('/clients/corbeille', $html);
                self::assertStringNotContainsString('/admin/journal', $html);
            }
        }
        $id = $session->id();
        if ($id !== null) {
            $session->destroy($id);
        }
    }

    /** @return array<string,array{int,bool}> */
    public static function roles(): array
    {
        return ['visiteur' => [0, false], 'user' => [1, false], 'manager' => [2, false], 'admin' => [3, true]];
    }

    public function testListeClientsAfficheLaCorbeilleSeulementDansLeHeader(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('clients/liste', [
            'base_url' => '/boutique/', 'peut_gerer' => true, 'peut_voir_corbeille' => true,
            'peut_gerer_corbeille' => true, 'peut_consulter_clients' => true,
            'est_connecte' => true, 'csrf_deconnexion' => 'jeton',
            'page' => 1, 'total_pages' => 1, 'total_clients' => 0,
            'recherche' => '', 'filtre_email' => 'tous', 'filtre_telephone' => 'tous',
            'tri' => 'nom_asc', 'clients' => [],
        ]);
        self::assertSame(1, substr_count($html, 'href="/boutique/clients/corbeille"'));
        self::assertStringContainsString('href="/boutique/clients/nouveau"', $html);
    }

    public function testSectionsEtActionsDeLaCorbeille(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set('peut_consulter_clients', false);
        $view->set('est_connecte', false);
        $view->set('csrf_deconnexion', '');
        $data = [
            'base_url' => '/boutique/', 'csrf' => 'jeton', 'message' => '',
            'clients' => [['id' => 1, 'nom' => '<Client>', 'email' => null, 'supprime_le' => '2026-01-01']],
            'produits' => [['id' => 2, 'nom' => '<Produit>', 'sku' => 'P-2', 'supprime_le' => '2026-01-02']],
        ];
        $html = $view->fetch('layout/corbeille', $data);
        self::assertStringContainsString('<section class="corbeille-section" aria-labelledby="corbeille-clients">', $html);
        self::assertStringContainsString('<section class="corbeille-section" aria-labelledby="corbeille-produits">', $html);
        self::assertStringContainsString('&lt;Client&gt;', $html);
        self::assertStringContainsString('&lt;Produit&gt;', $html);
        foreach (['clients/corbeille/1', 'produits/corbeille/2'] as $url) {
            self::assertStringContainsString('method="post" action="/boutique/' . $url . '/restaurer"', $html);
            self::assertStringContainsString('method="post" action="/boutique/' . $url . '/supprimer"', $html);
        }
        self::assertSame(4, substr_count($html, 'name="csrf" value="jeton"'));
        self::assertSame(2, substr_count($html, 'name="confirmation" value="oui" required'));
        self::assertSame(4, substr_count($html, 'class="workspace-outline" type="submit"'));

        $data['clients'] = [];
        $data['produits'] = [];
        $vide = $view->fetch('layout/corbeille', $data);
        self::assertStringContainsString('Aucun client dans la corbeille.', $vide);
        self::assertStringContainsString('Aucun produit dans la corbeille.', $vide);
    }
}
