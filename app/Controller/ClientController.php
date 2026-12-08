<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class ClientController
{
    private Engine $app;
    private Client $clients;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Client $clients,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->clients = $clients;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function liste(): void
    {
        if (!$this->peutConsulter()) {
            return;
        }
        $this->app->render('clients/liste', ['clients' => $this->clients->lister()]);
    }

    /** @param string|int $id */
    public function detail($id): void
    {
        if (!$this->peutConsulter()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $client = $identifiant === false ? null : $this->clients->trouverActif($identifiant);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('clients/introuvable');
            return;
        }
        $this->app->render('clients/detail', ['client' => $client]);
    }

    private function peutConsulter(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $response = $this->app->response();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . 'connexion');
            $response->send();
            return false;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'clients.consulter')) {
            $this->app->halt(403, 'Accès interdit.');
            return false;
        }
        return true;
    }
}
