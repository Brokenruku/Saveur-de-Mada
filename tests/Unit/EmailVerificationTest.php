<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\JetonUtilisateur;
use App\Model\TentativeConnexion;
use App\Model\Utilisateur;
use App\Controller\AuthentificationController;
use App\Service\Authentification;
use App\Service\EnvoiEmailVerification;
use App\Service\VerificationEmail;
use App\Service\Autorisation;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

final class EmailVerificationTest extends TestCase
{
    private SimplePdo $db;
    private Utilisateur $utilisateurs;
    private Authentification $auth;
    private VerificationEmail $verification;
    private Session $session;
    /** @var list<string> */
    private array $liens = [];

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => ':memory:'],
        ]));
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($schema);
        $this->db->exec($schema);
        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash) VALUES (?, ?, ?)',
            ['Compte historique', 'historique@example.test', password_hash('motdepasse123', PASSWORD_DEFAULT)]
        );
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261211120000_verification_email.sql');
        self::assertIsString($migration);
        $this->db->exec($migration);

        $config = new Config([
            'app' => ['env' => 'development', 'url' => 'http://localhost:8000'],
        ]);
        $this->utilisateurs = new Utilisateur($this->db);
        $this->session = new Session(['test_mode' => true, 'prefix' => 'saveur_email_verification_test_']);
        $this->auth = new Authentification(
            $this->utilisateurs,
            new TentativeConnexion($this->db),
            $this->session
        );
        $envoi = $this->getMockBuilder(EnvoiEmailVerification::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['envoyer'])
            ->getMock();
        $envoi->method('envoyer')->willReturnCallback(function (string $email, string $url): bool {
            $this->liens[] = $url;
            return true;
        });
        $this->verification = new VerificationEmail(
            $this->utilisateurs,
            new JetonUtilisateur($this->db),
            $envoi,
            $config
        );
    }

    protected function tearDown(): void
    {
        $id = $this->session->id();
        if ($id !== null) {
            $this->session->destroy($id);
        }
    }

    public function testRegistrationNeedsConfirmationAndLegacyAccountsStayVerified(): void
    {
        $dates = $this->db->runQuery(
            'SELECT cree_le, email_verifie_le FROM utilisateurs WHERE email = ?',
            ['historique@example.test']
        )->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($dates);
        self::assertSame($dates['cree_le'], $dates['email_verifie_le']);
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123'));
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        self::assertNull($this->db->runQuery(
            'SELECT email_verifie_le FROM utilisateurs WHERE email = ?',
            ['marie@example.test']
        )->fetchColumn());
        self::assertFalse($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        self::assertTrue($this->auth->derniereConnexionEmailNonVerifie());

        $jeton = $this->jetonDuLien($this->liens[0]);
        self::assertTrue($this->verification->jetonValide($jeton));
        self::assertTrue($this->verification->confirmer($jeton));
        self::assertFalse($this->verification->confirmer($jeton));
        self::assertTrue($this->auth->connecter('marie@example.test', 'motdepasse123', '127.0.0.1'));
        self::assertFalse($this->auth->derniereConnexionEmailNonVerifie());
    }

    public function testResendReplacesThePreviousToken(): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123'));
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        $premier = $this->jetonDuLien($this->liens[0]);
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        $second = $this->jetonDuLien($this->liens[1]);

        self::assertFalse($this->verification->jetonValide($premier));
        self::assertTrue($this->verification->jetonValide($second));
        self::assertFalse($this->verification->demanderVerification('inconnu@example.test', '127.0.0.1'));
    }

    public function testExpiredVerificationTokenCannotBeUsed(): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123'));
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        $jeton = $this->jetonDuLien($this->liens[0]);
        $this->db->exec("UPDATE jetons_utilisateur SET expire_le = datetime('now', '-1 second')");

        self::assertFalse($this->verification->jetonValide($jeton));
        self::assertFalse($this->verification->confirmer($jeton));
        self::assertNull($this->db->runQuery(
            'SELECT email_verifie_le FROM utilisateurs WHERE email = ?',
            ['marie@example.test']
        )->fetchColumn());
    }

    public function testOpeningConfirmationLinkDoesNotConsumeTheToken(): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123'));
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        $jeton = $this->jetonDuLien($this->liens[0]);
        $request = new Request();
        $request->query->setData(['jeton' => $jeton]);
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects(self::exactly(2))->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $app->expects(self::once())->method('render')->with(
            'auth/confirmer_email',
            self::callback(static function (array $data): bool {
                return $data['valide'] === true;
            })
        );

        (new AuthentificationController(
            $app,
            $this->auth,
            new Autorisation(),
            $this->verification,
            new Config(['app' => ['base_url' => '/']])
        ))->formulaireConfirmerEmail();

        self::assertTrue($this->verification->jetonValide($jeton));
    }

    public function testEmailChangeKeepsOldAddressUntilNewAddressConfirms(): void
    {
        self::assertTrue($this->auth->inscrire('Marie', 'marie@example.test', 'motdepasse123'));
        self::assertTrue($this->verification->demanderVerification('marie@example.test', '127.0.0.1'));
        $this->verification->confirmer($this->jetonDuLien($this->liens[0]));
        $id = (int) $this->db->runQuery(
            'SELECT id FROM utilisateurs WHERE email = ?',
            ['marie@example.test']
        )->fetchColumn();

        self::assertTrue($this->verification->demanderChangement($id, 'nouveau@example.test', '127.0.0.1'));
        self::assertSame('marie@example.test', $this->db->runQuery(
            'SELECT email FROM utilisateurs WHERE id = ?',
            [$id]
        )->fetchColumn());
        self::assertTrue($this->verification->confirmer($this->jetonDuLien($this->liens[1])));
        self::assertSame('nouveau@example.test', $this->db->runQuery(
            'SELECT email FROM utilisateurs WHERE id = ?',
            [$id]
        )->fetchColumn());
        self::assertFalse($this->verification->demanderChangement($id, 'historique@example.test', '127.0.0.1'));
    }

    private function jetonDuLien(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $parametres);
        self::assertArrayHasKey('jeton', $parametres);
        self::assertIsString($parametres['jeton']);
        return $parametres['jeton'];
    }
}
