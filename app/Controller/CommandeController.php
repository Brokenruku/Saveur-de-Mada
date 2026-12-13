<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class CommandeController
{
    private const QUANTITE_MAX = 1000;
    private const COMMANDES_PAR_PAGE = 10;

    private Engine $app;
    private Commande $commandes;
    private Client $clients;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Commande $commandes,
        Client $clients,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->commandes = $commandes;
        $this->clients = $clients;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function liste(): void
    {
        if ($this->utilisateurAutorise('commandes.consulter') === null) {
            return;
        }

        $query = $this->app->request()->query;
        $valeurStatut = $query->__get('statut');
        $statut = is_string($valeurStatut) && in_array($valeurStatut, Commande::STATUTS, true)
            ? $valeurStatut
            : 'tous';
        $retardDemande = $query->__get('retard');
        $enRetard = $retardDemande === '1';
        $valeurTri = $query->__get('tri');
        $tri = is_string($valeurTri) && in_array($valeurTri, ['date_asc', 'date_desc'], true)
            ? $valeurTri
            : 'date_desc';

        $valeurPage = $query->__get('page');
        $pageDemandee = filter_var($valeurPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pageDemandee = $pageDemandee === false ? 1 : (int) $pageDemandee;
        $totalCommandes = $this->commandes->compterActives($statut, $enRetard);
        $totalPages = max(1, (int) ceil($totalCommandes / self::COMMANDES_PAR_PAGE));
        $page = min($pageDemandee, $totalPages);
        $decalage = ($page - 1) * self::COMMANDES_PAR_PAGE;

        $this->app->render('commandes/liste', [
            'commandes' => $this->commandes->lister(
                $statut,
                $tri,
                self::COMMANDES_PAR_PAGE,
                $decalage,
                $enRetard
            ),
            'statut' => $statut,
            'retard' => $enRetard,
            'tri' => $tri,
            'page' => $page,
            'total_pages' => $totalPages,
            'total_commandes' => $totalCommandes,
            'peut_gerer' => $this->peutGererSansReponse(),
            'peut_changer_statut' => $this->peutChangerStatut(),
            'csrf_statut' => $this->peutChangerStatut() ? $this->auth->jetonCsrf() : '',
        ]);
    }

    /** @param string|int $id */
    public function detail($id): void
    {
        if ($this->utilisateurAutorise('commandes.consulter') === null) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $identifiant === false ? null : $this->commandes->trouverActive((int) $identifiant);
        if ($commande === null) {
            $this->app->response()->status(404);
            $this->app->render('commandes/introuvable');
            return;
        }

        $this->app->render('commandes/detail', [
            'commande' => $commande,
            'lignes' => $this->commandes->lignes($commande['id']),
            'historique_statuts' => $this->commandes->historiqueStatuts($commande['id']),
            'peut_modifier' => $commande['statut'] === 'draft' && $this->peutGererSansReponse(),
            'peut_changer_statut' => $this->peutChangerStatut(),
            'csrf_statut' => $this->peutChangerStatut() ? $this->auth->jetonCsrf() : '',
        ]);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        if ($this->utilisateurAutorise('commandes.gerer') === null) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $identifiant === false ? null : $this->commandes->trouverActive((int) $identifiant);
        if ($commande === null) {
            $this->app->response()->status(404);
            $this->app->render('commandes/introuvable');
            return;
        }
        if ($commande['statut'] !== 'draft') {
            $this->app->halt(409, 'Seules les commandes en brouillon peuvent être modifiées.');
            return;
        }

        $lignes = [];
        foreach ($this->commandes->lignesPourModification($commande['id']) as $ligne) {
            $lignes[] = [
                'produit' => (string) $ligne['id_produit'],
                'quantite' => (string) $ligne['quantite'],
            ];
        }
        if ($lignes === []) {
            $lignes = [['produit' => '', 'quantite' => '']];
        }

        $this->afficherFormulaire(
            '',
            (string) $commande['id_client'],
            $commande['notes'] ?? '',
            $lignes,
            $commande['id'],
            $commande['reference']
        );
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        if ($this->utilisateurAutorise('commandes.gerer') === null || !$this->csrfValide()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $identifiant === false ? null : $this->commandes->trouverActive((int) $identifiant);
        if ($commande === null) {
            $this->app->response()->status(404);
            $this->app->render('commandes/introuvable');
            return;
        }
        if ($commande['statut'] !== 'draft') {
            $this->app->halt(409, 'Seules les commandes en brouillon peuvent être modifiées.');
            return;
        }

        $data = $this->app->request()->data;
        $client = $this->texte($data->__get('id_client'));
        $notes = $this->texte($data->__get('notes'));
        $saisies = $this->saisies($data->__get('produit'), $data->__get('quantite'));

        $erreur = '';
        $lignes = [];
        $idClient = filter_var($client, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($data->__get('lignes_fin') !== 'oui' || $saisies === null) {
            $erreur = 'Les lignes de commande sont incomplètes. Réessaie avec moins de lignes.';
        } elseif ($idClient === false) {
            $erreur = 'Choisis un client.';
        } elseif (strlen($notes) > 1000) {
            $erreur = 'Les notes sont limitées à 1000 caractères.';
        } else {
            $lignes = $this->lignesValides($saisies);
            if ($lignes === null || $lignes === []) {
                $erreur = 'Ajoute au moins un produit avec une quantité de 1 à ' . self::QUANTITE_MAX . '.';
            }
        }

        if ($erreur === '' && $idClient !== false && is_array($lignes)
            && $this->commandes->modifierBrouillon(
                $commande['id'],
                (int) $idClient,
                $notes === '' ? null : $notes,
                $lignes
            )) {
            $this->rediriger('commandes/' . $commande['id']);
            return;
        }

        $commandeActuelle = $this->commandes->trouverActive($commande['id']);
        if ($commandeActuelle === null) {
            $this->app->response()->status(404);
            $this->app->render('commandes/introuvable');
            return;
        }
        if ($commandeActuelle['statut'] !== 'draft') {
            $this->app->halt(409, 'La commande n’est plus en brouillon et ne peut pas être modifiée.');
            return;
        }

        if ($erreur === '') {
            $erreur = 'Le client ou un produit choisi n’est plus disponible.';
        }
        $this->app->response()->status(422);
        $this->afficherFormulaire(
            $erreur,
            $client,
            $notes,
            $saisies ?? [['produit' => '', 'quantite' => '']],
            $commande['id'],
            $commande['reference']
        );
    }

    /** @param string|int $id */
    public function changerStatut($id): void
    {
        $utilisateur = $this->utilisateurAutorise('commandes.changer_statut');
        if ($utilisateur === null || !$this->csrfValide()) {
            return;
        }

        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $identifiant === false ? null : $this->commandes->trouverActive((int) $identifiant);
        if ($commande === null) {
            $this->app->response()->status(404);
            $this->app->render('commandes/introuvable');
            return;
        }

        $statut = $this->app->request()->data->__get('statut');
        if (!is_string($statut) || !isset(Commande::TRANSITIONS[$commande['statut']][$statut])) {
            $this->app->halt(422, 'Changement de statut impossible pour cette commande.');
            return;
        }
        if (!$this->commandes->changerStatut(
            $commande['id'],
            $commande['statut'],
            $statut,
            $utilisateur['id']
        )) {
            $this->app->halt(409, 'La commande a changé. Actualise la page et réessaie.');
            return;
        }

        $this->rediriger('commandes/' . $commande['id']);
    }

    public function formulaireCreation(): void
    {
        if ($this->utilisateurAutorise('commandes.gerer') === null) {
            return;
        }

        $this->afficherFormulaire('', '', '', [['produit' => '', 'quantite' => '']]);
    }

    public function creer(): void
    {
        $utilisateur = $this->utilisateurAutorise('commandes.gerer');
        if ($utilisateur === null || !$this->csrfValide()) {
            return;
        }

        $data = $this->app->request()->data;
        $client = $this->texte($data->__get('id_client'));
        $notes = $this->texte($data->__get('notes'));
        $saisies = $this->saisies($data->__get('produit'), $data->__get('quantite'));

        $erreur = '';
        $lignes = [];
        $idClient = filter_var($client, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($data->__get('lignes_fin') !== 'oui' || $saisies === null) {
            $erreur = 'Les lignes de commande sont incomplètes. Réessaie avec moins de lignes.';
        } elseif ($idClient === false) {
            $erreur = 'Choisis un client.';
        } elseif (strlen($notes) > 1000) {
            $erreur = 'Les notes sont limitées à 1000 caractères.';
        } else {
            $lignes = $this->lignesValides($saisies);
            if ($lignes === null || $lignes === []) {
                $erreur = 'Ajoute au moins un produit avec une quantité de 1 à ' . self::QUANTITE_MAX . '.';
            }
        }

        $idCommande = null;
        if ($erreur === '' && $idClient !== false && is_array($lignes)) {
            $idCommande = $this->commandes->creer(
                (int) $idClient,
                $utilisateur['id'],
                $notes === '' ? null : $notes,
                $lignes
            );
            if ($idCommande === null) {
                $erreur = 'Le client ou un produit choisi n’est plus disponible.';
            }
        }

        if ($idCommande === null) {
            $this->app->response()->status(422);
            $this->afficherFormulaire(
                $erreur,
                $client,
                $notes,
                $saisies ?? [['produit' => '', 'quantite' => '']]
            );
            return;
        }

        $this->rediriger('commandes/' . $idCommande);
    }

    /**
     * @param list<array{produit:string,quantite:string}> $saisies
     * @return list<array{id_produit:int,quantite:int}>|null
     */
    private function lignesValides(array $saisies): ?array
    {
        $parProduit = [];
        foreach ($saisies as $saisie) {
            if ($saisie['produit'] === '' && $saisie['quantite'] === '') {
                continue;
            }
            $produit = filter_var($saisie['produit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantite = filter_var($saisie['quantite'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => self::QUANTITE_MAX],
            ]);
            if ($produit === false || $quantite === false) {
                return null;
            }
            $parProduit[$produit] = ($parProduit[$produit] ?? 0) + $quantite;
        }

        $lignes = [];
        foreach ($parProduit as $produit => $quantite) {
            if ($quantite > self::QUANTITE_MAX) {
                return null;
            }
            $lignes[] = ['id_produit' => $produit, 'quantite' => $quantite];
        }
        return $lignes;
    }

    /**
     * @param mixed $produits
     * @param mixed $quantites
     * @return list<array{produit:string,quantite:string}>|null
     */
    private function saisies($produits, $quantites): ?array
    {
        if (!is_array($produits) || !is_array($quantites) || count($produits) !== count($quantites)) {
            return null;
        }
        $produits = array_values($produits);
        $quantites = array_values($quantites);

        $saisies = [];
        for ($i = 0; $i < count($produits); $i++) {
            $saisies[] = [
                'produit' => $this->texte($produits[$i]),
                'quantite' => $this->texte($quantites[$i]),
            ];
        }
        return $saisies === [] ? null : $saisies;
    }

    /**
     * @param list<array{produit:string,quantite:string}> $lignes
     */
    private function afficherFormulaire(
        string $erreur,
        string $client,
        string $notes,
        array $lignes,
        ?int $idCommande = null,
        string $reference = ''
    ): void
    {
        $this->app->render('commandes/nouveau', [
            'erreur' => $erreur,
            'id_client' => $client,
            'notes' => $notes,
            'lignes' => $lignes,
            'edition' => $idCommande !== null,
            'id_commande' => $idCommande ?? 0,
            'reference' => $reference,
            'clients' => $this->clients->lister(),
            'produits' => $this->commandes->produitsCommandables(),
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    private function utilisateurAutorise(string $droit): ?array
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->rediriger('connexion');
            return null;
        }
        if (!$this->autorisation->permet($utilisateur['role'], $droit)) {
            $this->app->halt(403, 'Accès interdit.');
            return null;
        }
        return $utilisateur;
    }

    private function peutGererSansReponse(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        return $utilisateur !== null && $this->autorisation->permet($utilisateur['role'], 'commandes.gerer');
    }

    private function peutChangerStatut(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        return $utilisateur !== null && $this->autorisation->permet($utilisateur['role'], 'commandes.changer_statut');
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
}
