<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\Autorisation;
use PHPUnit\Framework\TestCase;

final class AutorisationTest extends TestCase
{
    /**
     * @dataProvider droits
     */
    public function testDroitsParRole(string $role, string $action, bool $attendu): void
    {
        self::assertSame($attendu, (new Autorisation())->permet($role, $action));
    }

    /** @return array<string,array{string,string,bool}> */
    public static function droits(): array
    {
        return [
            'utilisateur clients' => ['user', 'clients.gerer', true],
            'gestionnaire clients' => ['manager', 'clients.gerer', true],
            'administrateur clients' => ['admin', 'clients.gerer', false],
            'utilisateur produits' => ['user', 'produits.consulter', true],
            'utilisateur modification produits' => ['user', 'produits.gerer', false],
            'gestionnaire produits' => ['manager', 'produits.gerer', true],
            'gestionnaire comptes' => ['manager', 'comptes.gerer', false],
            'administrateur comptes' => ['admin', 'comptes.gerer', true],
            'visiteur accueil' => ['visiteur', 'accueil.consulter', true],
            'visiteur espace' => ['visiteur', 'espace.acceder', false],
            'visiteur produits' => ['visiteur', 'produits.consulter', true],
            'utilisateur lecture clients' => ['user', 'clients.consulter', false],
            'gestionnaire lecture clients' => ['manager', 'clients.consulter', true],
            'administrateur lecture clients' => ['admin', 'clients.consulter', true],
            'administrateur lecture produits' => ['admin', 'produits.consulter', true],
            'administrateur lecture commandes' => ['admin', 'commandes.consulter', true],
            'role inconnu' => ['superadmin', 'comptes.gerer', false],
            'action inconnue' => ['admin', 'action.inconnue', false],
        ];
    }
}
