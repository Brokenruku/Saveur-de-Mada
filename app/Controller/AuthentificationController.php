<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Authentification;
use App\Utils\Config;
use flight\Engine;

final class AuthentificationController
{
    private Engine $app;
    private Authentification $auth;
    private Config $config;

    public function __construct(Engine $app, Authentification $auth, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->config = $config;
    }

    public function accueil(): void
    {
        $this->app->render('auth/accueil', ['utilisateur' => $this->auth->utilisateur()]);
    }

    public function formulaireInscription(): void
    {
        $this->afficherInscription('', '', '');
    }

    public function inscription(): void
    {
        if (!$this->csrfValide()) {
            return;
        }

        $data = $this->app->request()->data;
        $nom = $data->__get('nom');
        $email = $data->__get('email');
        $motDePasse = $data->__get('mot_de_passe');
        $confirmation = $data->__get('confirmation');
        $nom = is_string($nom) ? trim($nom) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $motDePasse = is_string($motDePasse) ? $motDePasse : '';
        $confirmation = is_string($confirmation) ? $confirmation : '';

        if ($nom === '' || strlen($nom) > 100 || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($motDePasse) < 8 || strlen($motDePasse) > 72
            || $motDePasse !== $confirmation) {
            $this->app->response()->status(422);
            $this->afficherInscription($nom, $email, 'Vérifiez le nom, l’e-mail et les mots de passe (8 à 72 octets).');
            return;
        }

        if (!$this->auth->inscrire($nom, $email, $motDePasse)) {
            $this->app->response()->status(422);
            $this->afficherInscription($nom, $email, 'Impossible de créer ce compte. Vérifiez vos informations ou connectez-vous.');
            return;
        }

        $this->rediriger('connexion');
    }

    public function formulaireConnexion(): void
    {
        $this->afficherConnexion('', '', $this->auth->inscriptionConfirmee());
    }

    public function connexion(): void
    {
        if (!$this->csrfValide()) {
            return;
        }
        $data = $this->app->request()->data;
        $email = $data->__get('email');
        $motDePasse = $data->__get('mot_de_passe');
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $motDePasse = is_string($motDePasse) ? $motDePasse : '';
        $ip = $this->app->request()->ip;

        if ($email === '' || strlen($email) > 254 || $motDePasse === '' || strlen($motDePasse) > 72) {
            $this->app->response()->status(422);
            $this->afficherConnexion($email, 'Identifiants incorrects.', false);
            return;
        }
        if ($this->auth->connexionLimitee($email, $ip)) {
            $this->app->response()->status(429);
            $this->afficherConnexion($email, 'Trop de tentatives. Réessayez dans quelques minutes.', false);
            return;
        }
        if (!$this->auth->connecter($email, $motDePasse, $ip)) {
            $this->app->response()->status(401);
            $this->afficherConnexion($email, 'Identifiants incorrects.', false);
            return;
        }

        $this->rediriger('espace');
    }

    public function espace(): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->rediriger('connexion');
            return;
        }
        if (!in_array($utilisateur['role'], ['user', 'manager', 'admin'], true)) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }
        $this->app->render('auth/espace', [
            'utilisateur' => $utilisateur,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    public function deconnexion(): void
    {
        if (!$this->csrfValide()) {
            return;
        }
        $this->auth->deconnecter();
        $this->rediriger('');
    }

    private function csrfValide(): bool
    {
        if (!$this->auth->verifierCsrf($this->app->request()->data->__get('csrf'))) {
            $this->app->halt(403, 'Formulaire expiré ou invalide.');
            return false;
        }
        return true;
    }

    private function rediriger(string $chemin): void
    {
        $response = $this->app->response();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . $chemin);
        $response->send();
    }

    private function afficherInscription(string $nom, string $email, string $erreur): void
    {
        $this->app->render('auth/inscription', [
            'nom' => $nom, 'email' => $email, 'erreur' => $erreur, 'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    private function afficherConnexion(string $email, string $erreur, bool $inscription): void
    {
        $this->app->render('auth/connexion', [
            'email' => $email, 'erreur' => $erreur, 'inscription' => $inscription,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }
}
