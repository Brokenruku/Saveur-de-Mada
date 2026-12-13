<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Service\Authentification;
use App\Service\Autorisation;
use flight\Engine;

final class NavigationMiddleware
{
    private Engine $app;
    private Authentification $auth;
    private Autorisation $autorisation;

    public function __construct(Engine $app, Authentification $auth, Autorisation $autorisation)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $utilisateur = $this->auth->utilisateur();
        $role = $utilisateur['role'] ?? 'visiteur';
        $this->app->view()->set('peut_consulter_clients', $this->autorisation->permet($role, 'clients.consulter'));
        $this->app->view()->set('peut_consulter_commandes', $this->autorisation->permet($role, 'commandes.consulter'));
        $this->app->view()->set(
            'peut_consulter_tableau_bord',
            $this->autorisation->permet($role, 'tableau_bord.consulter')
        );
        $this->app->view()->set('peut_gerer_comptes', $this->autorisation->permet($role, 'comptes.gerer'));
        $this->app->view()->set('peut_gerer_corbeille', $this->autorisation->permet($role, 'corbeille.gerer'));
        $this->app->view()->set('peut_consulter_journal', $this->autorisation->permet($role, 'journal.consulter'));
        $estConnecte = $utilisateur !== null;

        $this->app->view()->set('est_connecte', $estConnecte);
        $this->app->view()->set(
            'csrf_deconnexion',
            $estConnecte ? $this->auth->jetonCsrf() : ''
        );
    }
}
