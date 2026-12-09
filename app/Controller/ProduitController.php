<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Produit;
use flight\Engine;

final class ProduitController
{
    private const PRODUITS_PAR_PAGE = 5;

    private Engine $app;
    private Produit $produits;

    public function __construct(Engine $app, Produit $produits)
    {
        $this->app = $app;
        $this->produits = $produits;
    }

    public function liste(): void
    {
        $categories = $this->produits->categoriesActives();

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
            (int) ceil($this->produits->compterActifs($recherche, $categorieId) / self::PRODUITS_PAR_PAGE)
        );
        $page = min($pageDemandee, $totalPages);
        $decalage = ($page - 1) * self::PRODUITS_PAR_PAGE;

        $this->app->render('produits/liste', [
            'produits' => $this->produits->lister(
                self::PRODUITS_PAR_PAGE,
                $decalage,
                $recherche,
                $categorieId,
                $tri
            ),
            'page' => $page,
            'total_pages' => $totalPages,
            'recherche' => $recherche,
            'categories' => $categories,
            'categorie' => $categorieId,
            'tri' => $tri,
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

        $this->app->render('produits/detail', ['produit' => $produit]);
    }
}
