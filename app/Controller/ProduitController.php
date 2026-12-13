<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Produit;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class ProduitController
{
    private const PRODUITS_PAR_PAGE = 6;

    private Engine $app;
    private Produit $produits;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Produit $produits,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->produits = $produits;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function liste(): void
    {
        $categories = $this->produits->categoriesActives();
        $peutGerer = $this->utilisateurPeutGerer();
        $stockBasDemande = $this->app->request()->query->__get('stock_bas');
        $stockBas = $peutGerer && $stockBasDemande === '1';

        $valeurRecherche = $this->app->request()->query->__get('q');
        $recherche = is_string($valeurRecherche) ? trim($valeurRecherche) : '';

        $valeurCategorie = $this->app->request()->query->__get('categorie');
        $categorieDemandee = filter_var(
            $valeurCategorie,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $categorieId = $categorieDemandee === false ? null : (int) $categorieDemandee;
        if ($categorieId !== null && !in_array($categorieId, array_column($categories, 'id'), true)) {
            $categorieId = null;
        }

        $triDemande = $this->app->request()->query->__get('tri');
        $trisAutorises = ['nom_asc', 'nom_desc', 'prix_asc', 'prix_desc'];
        $tri = is_string($triDemande) && in_array($triDemande, $trisAutorises, true)
            ? $triDemande
            : 'nom_asc';

        $valeurPage = $this->app->request()->query->__get('page');
        $pageDemandee = filter_var($valeurPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pageDemandee = $pageDemandee === false ? 1 : (int) $pageDemandee;

        $totalPages = max(
            1,
            (int) ceil(
                $this->produits->compterActifs($recherche, $categorieId, $stockBas)
                / self::PRODUITS_PAR_PAGE
            )
        );
        $page = min($pageDemandee, $totalPages);
        $decalage = ($page - 1) * self::PRODUITS_PAR_PAGE;

        $this->app->render('produits/liste', [
            'produits' => $this->produits->lister(
                self::PRODUITS_PAR_PAGE,
                $decalage,
                $recherche,
                $categorieId,
                $tri,
                $stockBas
            ),
            'page' => $page,
            'total_pages' => $totalPages,
            'recherche' => $recherche,
            'categories' => $categories,
            'categorie' => $categorieId,
            'tri' => $tri,
            'peut_gerer' => $peutGerer,
            'stock_bas' => $stockBas,
        ]);
    }

    /** @param string|int $id */
    public function detail($id): void
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $produit = $identifiant === false ? null : $this->produits->trouverActif((int) $identifiant);

        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('produits/introuvable');
            return;
        }

        $peutGerer = $this->utilisateurPeutGerer();
        $this->app->render('produits/detail', [
            'produit' => $produit,
            'peut_gerer' => $peutGerer,
            'csrf' => $peutGerer ? $this->auth->jetonCsrf() : '',
        ]);
    }

    /** @param string|int $id */
    public function supprimer($id): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }
        if ($this->app->request()->data->__get('confirmation') !== 'oui') {
            $this->app->halt(422, 'Confirme la suppression du produit.');
            return;
        }
        $produit = $this->trouverActifDepuisRoute($id);
        $utilisateur = $this->auth->utilisateur();
        if ($produit === null || $utilisateur === null) {
            return;
        }
        if (!$this->produits->supprimer($produit['id'], $utilisateur['id'])) {
            $this->app->response()->status(404);
            $this->app->render('produits/introuvable');
            return;
        }
        $this->rediriger('');
    }

    /** @param string|int $id */
    public function restaurer($id): void
    {
        $this->actionCorbeille($id, true);
    }

    /** @param string|int $id */
    public function supprimerDefinitivement($id): void
    {
        $this->actionCorbeille($id, false);
    }

    /** @param string|int $id */
    private function actionCorbeille($id, bool $restaurer): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->rediriger('connexion');
            return;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'corbeille.gerer')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }
        if (!$this->csrfValide()) {
            return;
        }
        if (!$restaurer && $this->app->request()->data->__get('confirmation') !== 'oui') {
            $this->app->halt(422, 'Confirme la suppression définitive du produit.');
            return;
        }
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($identifiant === false || !$this->produits->traiterCorbeille((int) $identifiant, $utilisateur['id'], $restaurer)) {
            $this->app->response()->status(404);
            $this->app->render('produits/introuvable');
            return;
        }
        $this->rediriger('clients/corbeille?etat=' . ($restaurer ? 'produit_restaure' : 'produit_supprime'));
    }

    public function formulaireCreation(): void
    {
        if (!$this->peutGerer()) {
            return;
        }

        $categories = $this->produits->categoriesActives();
        $this->afficherFormulaire($this->champsVides($categories), null, '');
    }

    public function creer(): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }

        $champs = $this->lireChamps();
        $erreur = $this->validerChamps($champs, null);
        if ($erreur !== null) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($champs, null, $erreur);
            return;
        }

        $id = $this->produits->creer(
            (int) $champs['categorie_id'],
            $champs['sku'],
            $champs['nom'],
            $this->valeurOptionnelle($champs['description']),
            $this->valeurOptionnelle($champs['origine']),
            $champs['libelle_unite'],
            (int) $champs['prix_ariary'],
            (int) $champs['quantite_stock'],
            $this->valeurOptionnelle($champs['image'])
        );

        $this->rediriger('produits/' . $id);
    }

    /** @param string|int $id */
    public function formulaireModification($id): void
    {
        if (!$this->peutGerer()) {
            return;
        }

        $produit = $this->trouverActifDepuisRoute($id);
        if ($produit === null) {
            return;
        }

        $this->afficherFormulaire($this->champsDepuisProduit($produit), $produit['id'], '');
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        if (!$this->peutGerer() || !$this->csrfValide()) {
            return;
        }

        $produit = $this->trouverActifDepuisRoute($id);
        if ($produit === null) {
            return;
        }

        $champs = $this->lireChamps();
        $erreur = $this->validerChamps($champs, $produit['id']);
        if ($erreur !== null) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($champs, $produit['id'], $erreur);
            return;
        }

        $this->produits->modifier(
            $produit['id'],
            (int) $champs['categorie_id'],
            $champs['sku'],
            $champs['nom'],
            $this->valeurOptionnelle($champs['description']),
            $this->valeurOptionnelle($champs['origine']),
            $champs['libelle_unite'],
            (int) $champs['prix_ariary'],
            (int) $champs['quantite_stock'],
            $this->valeurOptionnelle($champs['image'])
        );

        $this->rediriger('produits/' . $produit['id']);
    }

    /**
     * @param string|int $id
     * @return array{id:int,id_categorie:int,sku:string,nom:string,categorie:string,description:?string,origine:?string,prix_ariary:int,quantite_stock:int,libelle_unite:string,image:?string}|null
     */
    private function trouverActifDepuisRoute($id): ?array
    {
        $identifiant = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $produit = $identifiant === false ? null : $this->produits->trouverActif((int) $identifiant);

        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('produits/introuvable');
        }

        return $produit;
    }

    /**
     * @param array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string} $champs
     */
    private function afficherFormulaire(array $champs, ?int $id, string $erreur): void
    {
        $this->app->render('produits/formulaire', [
            'champs' => $champs,
            'categories' => $this->produits->categoriesActives(),
            'id' => $id,
            'erreur' => $erreur,
            'csrf' => $this->auth->jetonCsrf(),
        ]);
    }

    /**
     * @param list<array{id:int,nom:string}> $categories
     * @return array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string}
     */
    private function champsVides(array $categories): array
    {
        return [
            'sku' => '',
            'nom' => '',
            'categorie_id' => isset($categories[0]) ? (string) $categories[0]['id'] : '',
            'description' => '',
            'origine' => '',
            'libelle_unite' => '',
            'prix_ariary' => '',
            'quantite_stock' => '0',
            'image' => '',
        ];
    }

    /**
     * @param array{id:int,id_categorie:int,sku:string,nom:string,categorie:string,description:?string,origine:?string,prix_ariary:int,quantite_stock:int,libelle_unite:string,image:?string} $produit
     * @return array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string}
     */
    private function champsDepuisProduit(array $produit): array
    {
        return [
            'sku' => $produit['sku'],
            'nom' => $produit['nom'],
            'categorie_id' => (string) $produit['id_categorie'],
            'description' => $produit['description'] ?? '',
            'origine' => $produit['origine'] ?? '',
            'libelle_unite' => $produit['libelle_unite'],
            'prix_ariary' => (string) $produit['prix_ariary'],
            'quantite_stock' => (string) $produit['quantite_stock'],
            'image' => $produit['image'] ?? '',
        ];
    }

    /**
     * @return array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string}
     */
    private function lireChamps(): array
    {
        $data = $this->app->request()->data;
        return [
            'sku' => $this->texte($data->__get('sku')),
            'nom' => $this->texte($data->__get('nom')),
            'categorie_id' => $this->texte($data->__get('categorie_id')),
            'description' => $this->texte($data->__get('description')),
            'origine' => $this->texte($data->__get('origine')),
            'libelle_unite' => $this->texte($data->__get('libelle_unite')),
            'prix_ariary' => $this->texte($data->__get('prix_ariary')),
            'quantite_stock' => $this->texte($data->__get('quantite_stock')),
            'image' => $this->texte($data->__get('image')),
        ];
    }

    /**
     * @param array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string} $champs
     */
    private function validerChamps(array $champs, ?int $id): ?string
    {
        $categorieId = filter_var(
            $champs['categorie_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $prix = filter_var($champs['prix_ariary'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $stock = filter_var($champs['quantite_stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $categories = array_column($this->produits->categoriesActives(), 'id');

        if ($champs['sku'] === '' || strlen($champs['sku']) > 100
            || $champs['nom'] === '' || strlen($champs['nom']) > 150
            || $champs['libelle_unite'] === '' || strlen($champs['libelle_unite']) > 100
            || strlen($champs['description']) > 5000 || strlen($champs['origine']) > 150
            || !is_int($categorieId) || !in_array($categorieId, $categories, true)
            || $prix === false || $stock === false || !$this->imageValide($champs['image'])) {
            return 'Vérifie les champs obligatoires, la catégorie, le prix, le stock et le chemin de l’image.';
        }

        if (!$this->produits->skuDisponible($champs['sku'], $id)) {
            return 'Cette référence produit est déjà utilisée.';
        }

        return null;
    }

    private function imageValide(string $image): bool
    {
        if ($image === '') {
            return true;
        }

        if (preg_match('~\Aassets/images/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:png|jpe?g|webp|gif)\z~iD', $image) !== 1) {
            return false;
        }

        $racine = dirname(__DIR__, 2);
        $chemin = $racine . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $image);
        return is_file($chemin);
    }

    private function csrfValide(): bool
    {
        if (!$this->auth->verifierCsrf($this->app->request()->data->__get('csrf'))) {
            $this->app->halt(403, 'Formulaire expiré ou invalide.');
            return false;
        }

        return true;
    }

    private function peutGerer(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $this->rediriger('connexion');
            return false;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'produits.gerer')) {
            $this->app->halt(403, 'Accès interdit.');
            return false;
        }
        return true;
    }

    private function utilisateurPeutGerer(): bool
    {
        $utilisateur = $this->auth->utilisateur();
        return $utilisateur !== null
            && $this->autorisation->permet($utilisateur['role'], 'produits.gerer');
    }

    private function rediriger(string $chemin): void
    {
        $response = $this->app->response();
        $response->status(303);
        $response->header('Location', $this->config->baseUrl() . $chemin);
        $response->send();
    }

    /** @param mixed $valeur */
    private function texte($valeur): string
    {
        return is_string($valeur) ? trim($valeur) : '';
    }

    private function valeurOptionnelle(string $valeur): ?string
    {
        return $valeur === '' ? null : $valeur;
    }
}
