<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Model\Produit;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class TableauBordController
{
    private Engine $app;
    private Client $clients;
    private Commande $commandes;
    private Produit $produits;
    private Utilisateur $utilisateurs;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Client $clients,
        Commande $commandes,
        Produit $produits,
        Utilisateur $utilisateurs,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->clients = $clients;
        $this->commandes = $commandes;
        $this->produits = $produits;
        $this->utilisateurs = $utilisateurs;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function afficher(): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $response = $this->app->response();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . 'connexion');
            $response->send();
            return;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'tableau_bord.consulter')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $commandesParStatut = [];
        foreach (Commande::STATUTS as $statut) {
            $commandesParStatut[] = [
                'statut' => $statut,
                'libelle' => Commande::LIBELLES_STATUTS[$statut],
                'total' => $this->commandes->compterActives($statut),
            ];
        }

        $this->app->render('tableau_bord', [
            'total_utilisateurs' => $this->utilisateurs->compterActifs(),
            'total_clients' => $this->clients->compterActifs(),
            'total_produits' => $this->produits->compterActifs(),
            'total_commandes' => $this->commandes->compterActives(),
            'commandes_par_statut' => $commandesParStatut,
        ]);
    }
}
