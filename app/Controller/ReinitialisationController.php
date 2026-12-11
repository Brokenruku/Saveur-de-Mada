<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Authentification;
use App\Service\Reinitialisation;
use App\Utils\Config;
use flight\Engine;

final class ReinitialisationController
{
    private Engine $app;
    private Authentification $auth;
    private Reinitialisation $reinitialisation;
    private Config $config;

    public function __construct(Engine $app, Authentification $auth, Reinitialisation $reinitialisation, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->reinitialisation = $reinitialisation;
        $this->config = $config;
    }

    public function formulaireDemande(): void
    {
        if ($this->verifierDisponibilite()) {
            $this->afficherDemande('', '', false);
        }
    }

    public function demander(): void
    {
        if (!$this->verifierDisponibilite() || !$this->csrfValide()) {
            return;
        }
        $valeur = $this->app->request()->data->__get('email');
        $email = is_string($valeur) ? strtolower(trim($valeur)) : '';
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->app->response()->status(422);
            $this->afficherDemande($email, 'Indiquez une adresse e-mail valide.', false);
            return;
        }
        $this->reinitialisation->demander($email, $this->app->request()->ip);
        $this->afficherDemande('', '', true);
    }

    public function formulaireNouveauMotDePasse(): void
    {
        if (!$this->verifierDisponibilite()) {
            return;
        }
        $this->protegerJeton();
        $valeur = $this->app->request()->query->__get('jeton');
        $jeton = is_string($valeur) ? $valeur : '';
        $this->afficherNouveauMotDePasse($jeton, '');
    }

    public function modifierMotDePasse(): void
    {
        if (!$this->verifierDisponibilite() || !$this->csrfValide()) {
            return;
        }
        $this->protegerJeton();
        $data = $this->app->request()->data;
        $jeton = $data->__get('jeton');
        $motDePasse = $data->__get('mot_de_passe');
        $confirmation = $data->__get('confirmation');
        $jeton = is_string($jeton) ? $jeton : '';
        $motDePasse = is_string($motDePasse) ? $motDePasse : '';
        $confirmation = is_string($confirmation) ? $confirmation : '';

        if (!$this->reinitialisation->jetonValide($jeton)) {
            $this->afficherNouveauMotDePasse($jeton, '');
            return;
        }
        if (strlen($motDePasse) < 8 || strlen($motDePasse) > 72 || $motDePasse !== $confirmation) {
            $this->app->response()->status(422);
            $this->afficherNouveauMotDePasse($jeton, 'Les mots de passe doivent correspondre et contenir 8 à 72 octets.');
            return;
        }
        if (!$this->reinitialisation->reinitialiser($jeton, $motDePasse)) {
            $this->afficherNouveauMotDePasse($jeton, '');
            return;
        }
        $response = $this->app->response();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . 'connexion?reinitialise=1');
        $response->send();
    }

    private function verifierDisponibilite(): bool
    {
        if (!$this->reinitialisation->disponible()) {
            $this->app->halt(503, 'La réinitialisation de mot de passe est indisponible.');
            return false;
        }
        return true;
    }

    private function csrfValide(): bool
    {
        if (!$this->auth->verifierCsrf($this->app->request()->data->__get('csrf'))) {
            $this->app->halt(403, 'Formulaire expiré ou invalide.');
            return false;
        }
        return true;
    }

    private function protegerJeton(): void
    {
        $this->app->response()->header('Cache-Control', 'no-store');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');
    }

    private function afficherDemande(string $email, string $erreur, bool $envoye): void
    {
        $this->app->render('auth/mot_de_passe_oublie', [
            'email' => $email, 'erreur' => $erreur, 'envoye' => $envoye, 'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    private function afficherNouveauMotDePasse(string $jeton, string $erreur): void
    {
        $valide = $this->reinitialisation->jetonValide($jeton);
        if (!$valide) {
            $this->app->response()->status(422);
        }
        $this->app->render('auth/reinitialiser_mot_de_passe', [
            'jeton' => $jeton, 'valide' => $valide, 'erreur' => $erreur, 'csrf' => $this->auth->jetonCsrf(),
        ]);
    }
}
