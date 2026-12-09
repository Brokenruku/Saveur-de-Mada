<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class AuthentificationController
{
    private Engine $app;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(Engine $app, Authentification $auth, Autorisation $autorisation, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function formulaireInscription(): void
    {
        $this->afficherInscription('', '', '', 'user');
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
        $role = $data->__get('role');
        $nom = is_string($nom) ? trim($nom) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $motDePasse = is_string($motDePasse) ? $motDePasse : '';
        $confirmation = is_string($confirmation) ? $confirmation : '';
        $role = is_string($role) ? $role : '';

        if ($nom === '' || strlen($nom) > 100 || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($motDePasse) < 8 || strlen($motDePasse) > 72
            || $motDePasse !== $confirmation || !in_array($role, Utilisateur::ROLES_COMPTE, true)) {
            $this->app->response()->status(422);
            $this->afficherInscription($nom, $email, 'Vérifiez le nom, l’e-mail, le rôle et les mots de passe (8 à 72 octets).', $role);
            return;
        }

        if (!$this->auth->inscrire($nom, $email, $motDePasse, $role)) {
            $this->app->response()->status(422);
            $this->afficherInscription($nom, $email, 'Impossible de créer ce compte. Vérifiez vos informations ou connectez-vous.', $role);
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
        if (!$this->autorisation->permet($utilisateur['role'], 'espace.acceder')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $modification = $this->app->request()->query->__get('modifie');
        $message = $modification === '1' ? 'Votre compte a été mis à jour.' : '';
        $this->afficherEspace($utilisateur, $utilisateur['nom'], $utilisateur['email'], '', $message);
    }

    public function modifierCompte(): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->rediriger('connexion');
            return;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'espace.acceder')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }
        if (!$this->csrfValide()) {
            return;
        }

        $data = $this->app->request()->data;
        $nom = $data->__get('nom');
        $email = $data->__get('email');
        $motDePasseActuel = $data->__get('mot_de_passe_actuel');
        $nouveauMotDePasse = $data->__get('nouveau_mot_de_passe');
        $confirmation = $data->__get('confirmation_mot_de_passe');

        $nom = is_string($nom) ? trim($nom) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $motDePasseActuel = is_string($motDePasseActuel) ? $motDePasseActuel : '';
        $nouveauMotDePasse = is_string($nouveauMotDePasse) ? $nouveauMotDePasse : '';
        $confirmation = is_string($confirmation) ? $confirmation : '';

        $erreur = '';
        if ($nom === '' || strlen($nom) > 100 || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || $motDePasseActuel === '' || strlen($motDePasseActuel) > 72) {
            $erreur = 'Vérifiez votre nom, votre e-mail et votre mot de passe actuel.';
        } elseif (($nouveauMotDePasse !== '' || $confirmation !== '')
            && (strlen($nouveauMotDePasse) < 8 || strlen($nouveauMotDePasse) > 72
                || $nouveauMotDePasse !== $confirmation)) {
            $erreur = 'Le nouveau mot de passe doit contenir 8 à 72 caractères et les deux saisies doivent correspondre.';
        } elseif (!$this->auth->verifierMotDePasseActuel($utilisateur['id'], $motDePasseActuel)) {
            $erreur = 'Le mot de passe actuel est incorrect.';
        } elseif (!$this->auth->emailDisponible($email, $utilisateur['id'])) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($erreur !== '') {
            $this->app->response()->status(422);
            $this->afficherEspace($utilisateur, $nom, $email, $erreur, '');
            return;
        }

        $nouveauMotDePasse = $nouveauMotDePasse === '' ? null : $nouveauMotDePasse;
        if (!$this->auth->modifierCompte(
            $utilisateur['id'],
            $nom,
            $email,
            $motDePasseActuel,
            $nouveauMotDePasse
        )) {
            $this->app->response()->status(422);
            $this->afficherEspace(
                $utilisateur,
                $nom,
                $email,
                'La mise à jour a échoué. Vérifiez le mot de passe actuel et l’adresse e-mail.',
                ''
            );
            return;
        }

        $this->rediriger('espace?modifie=1');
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

    private function afficherInscription(string $nom, string $email, string $erreur, string $role): void
    {
        $this->app->render('auth/inscription', [
            'nom' => $nom, 'email' => $email, 'erreur' => $erreur, 'role' => $role,
            'csrf' => $this->auth->jetonCsrf(), 'visiteur' => $this->auth->utilisateur() === null,
        ]);
    }

    private function afficherConnexion(string $email, string $erreur, bool $inscription): void
    {
        $this->app->render('auth/connexion', [
            'email' => $email, 'erreur' => $erreur, 'inscription' => $inscription,
            'csrf' => $this->auth->jetonCsrf(), 'visiteur' => $this->auth->utilisateur() === null,
        ]);
    }

    /**
     * @param array{id:int,nom:string,email:string,role:string} $utilisateur
     */
    private function afficherEspace(
        array $utilisateur,
        string $nom,
        string $email,
        string $erreur,
        string $message
    ): void {
        $this->app->render('auth/espace', [
            'utilisateur' => $utilisateur,
            'nom' => $nom,
            'email' => $email,
            'erreur' => $erreur,
            'message' => $message,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }
}
