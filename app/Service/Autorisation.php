<?php

declare(strict_types=1);

namespace App\Service;

final class Autorisation
{
    private const DROITS = [
        'accueil.consulter' => ['visiteur', 'user', 'manager', 'admin'],
        'espace.acceder' => ['user', 'manager', 'admin'],
        'profil.gerer' => ['user', 'manager', 'admin'],
        'clients.consulter' => ['user', 'manager', 'admin'],
        'clients.gerer' => ['user', 'manager', 'admin'],
        'corbeille.gerer' => ['admin'],
        'commandes.consulter' => ['user', 'manager', 'admin'],
        'commandes.gerer' => ['user', 'manager', 'admin'],
        'commandes.changer_statut' => ['manager', 'admin'],
        'produits.consulter' => ['visiteur', 'user', 'manager', 'admin'],
        'produits.gerer' => ['manager', 'admin'],
        'tableau_bord.consulter' => ['manager', 'admin'],
        'comptes.gerer' => ['admin'],
        'journal.consulter' => ['admin'],
    ];

    public function permet(string $role, string $action): bool
    {
        return isset(self::DROITS[$action])
            && in_array($role, self::DROITS[$action], true);
    }
}
