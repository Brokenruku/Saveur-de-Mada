<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\PreferenceUtilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class PreferenceController
{
    private Engine $app;
    private Authentification $auth;
    private Autorisation $autorisation;
    private PreferenceUtilisateur $preferences;
    private Config $config;

    public function __construct(
        Engine $app,
        Authentification $auth,
        Autorisation $autorisation,
        PreferenceUtilisateur $preferences,
        Config $config
    ) {
        $this->app = $app;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->preferences = $preferences;
        $this->config = $config;
    }

    public function modifier(): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->app->response()->status(303);
            $this->app->response()->header('Location', $this->config->baseUrl() . 'connexion');
            $this->app->response()->send();
            return;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'profil.gerer')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->auth->verifierCsrf($data->__get('csrf'))) {
            $this->app->halt(403, 'Formulaire expiré ou invalide.');
            return;
        }
        $langue = $data->__get('langue');
        $notifications = $data->__get('notifications_activees');
        if (!is_string($langue) || !in_array($langue, ['fr', 'mg'], true)
            || !in_array($notifications, ['0', '1'], true)) {
            $this->app->halt(422, 'Préférences invalides.');
            return;
        }
        $this->preferences->enregistrer($utilisateur['id'], $langue, $notifications === '1');
        $this->app->response()->status(303);
        $this->app->response()->header('Location', $this->config->baseUrl() . 'espace?preferences=1');
        $this->app->response()->send();
    }
}
