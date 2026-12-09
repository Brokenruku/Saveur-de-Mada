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
    private const CLIENTS_PAR_PAGE = 10;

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

        $query = $this->app->request()->query;
        $valeurRecherche = $query->__get('q');
        $recherche = is_string($valeurRecherche) ? trim($valeurRecherche) : '';

        $valeurEmail = $query->__get('email');
        $filtreEmail = is_string($valeurEmail) && in_array($valeurEmail, ['avec', 'sans'], true)
            ? $valeurEmail
            : 'tous';

        $valeurTelephone = $query->__get('telephone');
        $filtreTelephone = is_string($valeurTelephone)
            && in_array($valeurTelephone, ['avec', 'sans'], true)
                ? $valeurTelephone
                : 'tous';

        $valeurTri = $query->__get('tri');
        $trisAutorises = ['nom_asc', 'nom_desc', 'date_desc', 'date_asc'];
        $tri = is_string($valeurTri) && in_array($valeurTri, $trisAutorises, true)
            ? $valeurTri
            : 'nom_asc';

        $valeurPage = $query->__get('page');
        $pageDemandee = filter_var($valeurPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pageDemandee = $pageDemandee === false ? 1 : (int) $pageDemandee;
        $totalClients = $this->clients->compterActifs($recherche, $filtreEmail, $filtreTelephone);
        $totalPages = max(1, (int) ceil($totalClients / self::CLIENTS_PAR_PAGE));
        $page = min($pageDemandee, $totalPages);
        $decalage = ($page - 1) * self::CLIENTS_PAR_PAGE;

        $utilisateur = $this->auth->utilisateur();
        $this->app->render('clients/liste', [
            'clients' => $this->clients->lister(
                self::CLIENTS_PAR_PAGE,
                $decalage,
                $recherche,
                $filtreEmail,
                $filtreTelephone,
                $tri
            ),
            'page' => $page,
            'total_pages' => $totalPages,
            'total_clients' => $totalClients,
            'recherche' => $recherche,
            'filtre_email' => $filtreEmail,
            'filtre_telephone' => $filtreTelephone,
            'tri' => $tri,
            'peut_gerer' => $utilisateur !== null
                && $this->autorisation->permet($utilisateur['role'], 'clients.gerer'),
        ]);
    }

    public function formulaireCreation(): void
    {
        if (!$this->peutGerer()) {
            return;
        }

        $this->afficherFormulaireCreation('', '', '', '', '', '');
    }

    public function creer(): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }

        $data = $this->app->request()->data;
        $nom = $this->texte($data->__get('nom'));
        $email = $this->texte($data->__get('email'));
        $telephone = $this->texte($data->__get('telephone'));
        $adresse = $this->texte($data->__get('adresse'));
        $notes = $this->texte($data->__get('notes'));

        if ($nom === '' || ($email !== '' &&
            (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false))) {
            $this->app->response()->status(422);
            $this->afficherFormulaireCreation(
                'Vérifie le nom et l’adresse e-mail.',
                $nom,
                $email,
                $telephone,
                $adresse,
                $notes
            );
            return;
        }

        $this->clients->creer(
            $nom,
            $email === '' ? null : $email,
            $telephone === '' ? null : $telephone,
            $adresse === '' ? null : $adresse,
            $notes === '' ? null : $notes
        );

        $this->rediriger('clients');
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
        $utilisateur = $this->auth->utilisateur();

        $this->app->render('clients/detail', [
            'client' => $client,
            'peut_gerer' => $utilisateur !== null
            && $this->autorisation->permet($utilisateur['role'], 'clients.gerer'),
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        if (!$this->peutGerer()) {
            return;
        }

        $client = $this->trouverActifDepuisRoute($id);
        if ($client === null) {
            return;
        }

        $this->afficherFormulaireModification($client, '');
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }

        $client = $this->trouverActifDepuisRoute($id);
        if ($client === null) {
            return;
        }

        $data = $this->app->request()->data;
        $nom = $this->texte($data->__get('nom'));
        $email = $this->texte($data->__get('email'));
        $telephone = $this->texte($data->__get('telephone'));
        $adresse = $this->texte($data->__get('adresse'));
        $notes = $this->texte($data->__get('notes'));

        if ($nom === '' || ($email !== '' &&
            (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false))) {
            $this->app->response()->status(422);
            $client['nom'] = $nom;
            $client['email'] = $email === '' ? null : $email;
            $client['telephone'] = $telephone === '' ? null : $telephone;
            $client['adresse'] = $adresse === '' ? null : $adresse;
            $client['notes'] = $notes === '' ? null : $notes;
            $this->afficherFormulaireModification($client, 'Vérifie le nom et l’adresse e-mail.');
            return;
        }

        $this->clients->modifier(
            $client['id'],
            $nom,
            $email === '' ? null : $email,
            $telephone === '' ? null : $telephone,
            $adresse === '' ? null : $adresse,
            $notes === '' ? null : $notes
        );

        $this->rediriger('clients/' . $client['id']);
    }

    /** @param string|int $id */
    public function supprimer($id): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }

        if ($this->app->request()->data->__get('confirmation') !== 'oui') {
            $this->app->halt(422, 'Confirme la suppression du client.');
            return;
        }

        $client = $this->trouverActifDepuisRoute($id);
        if ($client === null) {
            return;
        }

        if (!$this->clients->supprimer($client['id'])) {
            $this->afficherIntrouvable();
            return;
        }

        $this->rediriger('clients');
    }

    /**
     * @param string|int $id
     * @return array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string}|null
     */
    private function trouverActifDepuisRoute($id): ?array
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $client = $identifiant === false ? null : $this->clients->trouverActif((int) $identifiant);

        if ($client === null) {
            $this->afficherIntrouvable();
        }

        return $client;
    }

    private function afficherFormulaireCreation(
        string $erreur,
        string $nom,
        string $email,
        string $telephone,
        string $adresse,
        string $notes
    ): void {
        $this->app->render('clients/nouveau', [
            'erreur' => $erreur,
            'nom' => $nom,
            'email' => $email,
            'telephone' => $telephone,
            'adresse' => $adresse,
            'notes' => $notes,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    /**
     * @param array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string} $client
     */
    private function afficherFormulaireModification(array $client, string $erreur): void
    {
        $this->app->render('clients/modifier', [
            'client' => $client,
            'erreur' => $erreur,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    private function afficherIntrouvable(): void
    {
        $this->app->response()->status(404);
        $this->app->render('clients/introuvable');
    }

    private function peutGerer(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $response = $this->app->response();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . 'connexion');
            $response->send();
            return false;
        }

        if (!$this->autorisation->permet($utilisateur['role'], 'clients.gerer')) {
            $this->app->halt(403, 'Accès interdit.');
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

    /** @param mixed $valeur */
    private function texte($valeur): string
    {
        return is_string($valeur) ? trim($valeur) : '';
    }

    private function rediriger(string $chemin): void
    {
        $response = $this->app->response();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . $chemin);
        $response->send();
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
