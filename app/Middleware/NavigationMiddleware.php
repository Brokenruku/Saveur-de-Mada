<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Service\Authentification;
use App\Service\Autorisation;
use App\Model\PreferenceUtilisateur;
use flight\Engine;

final class NavigationMiddleware
{
    private Engine $app;
    private Authentification $auth;
    private Autorisation $autorisation;
    private PreferenceUtilisateur $preferences;

    public function __construct(Engine $app, Authentification $auth, Autorisation $autorisation, PreferenceUtilisateur $preferences)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->preferences = $preferences;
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

        $preferences = $estConnecte
            ? $this->preferences->lire($utilisateur['id'])
            : ['langue' => 'fr', 'notifications_activees' => true];
        $this->app->view()->set('preferences', $preferences);
        $this->app->view()->set('langue', $preferences['langue']);
        $this->app->view()->set('est_connecte', $estConnecte);
        $this->app->view()->set(
            'csrf_deconnexion',
            $estConnecte ? $this->auth->jetonCsrf() : ''
        );
    }
}
