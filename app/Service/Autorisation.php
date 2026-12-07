<?php

declare(strict_types=1);

namespace App\Service;

final class Autorisation
{
    private const DROITS = [
        'accueil.consulter' => ['visiteur', 'user', 'manager', 'admin'],
        'espace.acceder' => ['user', 'manager', 'admin'],
        'profil.gerer' => ['user', 'manager', 'admin'],
        'clients.consulter' => ['user', 'manager'],
        'clients.gerer' => ['user', 'manager'],
        'commandes.consulter' => ['user', 'manager'],
        'commandes.gerer' => ['user', 'manager'],
        'produits.consulter' => ['user', 'manager'],
        'produits.gerer' => ['manager'],
        'categories.consulter' => ['user', 'manager'],
        'categories.gerer' => ['manager'],
        'tableau_bord.consulter' => ['manager'],
        'comptes.gerer' => ['admin'],
    ];

    public function permet(string $role, string $action): bool
    {
        return isset(self::DROITS[$action])
            && in_array($role, self::DROITS[$action], true);
    }
}
