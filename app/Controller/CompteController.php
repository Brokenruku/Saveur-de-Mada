<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class CompteController
{
    private Engine $app;
    private Utilisateur $utilisateurs;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Utilisateur $utilisateurs,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->utilisateurs = $utilisateurs;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function liste(): void
    {
        $administrateur = $this->administrateur();
        if ($administrateur === null) {
            return;
        }

        $modification = $this->app->request()->query->__get('modifie');
        $this->app->render('comptes/liste', [
            'utilisateurs' => $this->utilisateurs->listerPourGestion(),
            'erreur' => '',
            'message' => $modification === '1' ? 'Les accès du compte ont été mis à jour.' : '',
            'csrf' => $this->auth->jetonCsrf(),
            'id_administrateur' => $administrateur['id'],
        ]);
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        $administrateur = $this->administrateur();
        if ($administrateur === null) {
            return;
        }
        if (!$this->csrfValide()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($identifiant === false) {
            $this->app->response()->status(404);
            $this->app->render('comptes/introuvable');
            return;
        }
        if ((int) $identifiant === $administrateur['id']) {
            $this->app->halt(403, 'Vous ne pouvez pas modifier vos propres accès.');
            return;
        }

        $data = $this->app->request()->data;
        $role = $data->__get('role');
        $actif = $data->__get('est_actif');
        if (!is_string($role) || !in_array($role, Utilisateur::ROLES_COMPTE, true)
            || !is_string($actif) || !in_array($actif, ['0', '1'], true)) {
            $this->app->response()->status(422);
            $this->afficherListe(
                $administrateur,
                'Choisissez un rôle et un état de compte valides.',
                ''
            );
            return;
        }

        if (!$this->utilisateurs->modifierAcces(
            (int) $identifiant,
            $role,
            $actif === '1',
            $administrateur['id']
        )) {
            $this->app->response()->status(409);
            $this->afficherListe(
                $administrateur,
                'Modification impossible : vérifiez le compte et conservez au moins un administrateur actif.',
                ''
            );
            return;
        }

        $response = $this->app->response();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . 'comptes?modifie=1');
        $response->send();
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    private function administrateur(): ?array
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $response = $this->app->response();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . 'connexion');
            $response->send();
            return null;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'comptes.gerer')) {
            $this->app->halt(403, 'Accès interdit.');
            return null;
        }

        return $utilisateur;
    }

    private function csrfValide(): bool
    {
        if (!$this->auth->verifierCsrf($this->app->request()->data->__get('csrf'))) {
            $this->app->halt(403, 'Formulaire expiré ou invalide.');
            return false;
        }

        return true;
    }

    /**
     * @param array{id:int,nom:string,email:string,role:string} $administrateur
     */
    private function afficherListe(array $administrateur, string $erreur, string $message): void
    {
        $this->app->render('comptes/liste', [
            'utilisateurs' => $this->utilisateurs->listerPourGestion(),
            'erreur' => $erreur,
            'message' => $message,
            'csrf' => $this->auth->jetonCsrf(),
            'id_administrateur' => $administrateur['id'],
        ]);
    }
}
