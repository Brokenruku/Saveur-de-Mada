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
        $valeurRecherche = $this->app->request()->query->__get('q');
        $recherche = is_string($valeurRecherche) ? trim($valeurRecherche) : '';

        $valeurPage = $this->app->request()->query->__get('page');
        $pageDemandee = filter_var($valeurPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pageDemandee = $pageDemandee === false ? 1 : (int) $pageDemandee;

        $totalPages = max(
            1,
            (int) ceil($this->produits->compterActifs($recherche) / self::PRODUITS_PAR_PAGE)
        );
        $page = min($pageDemandee, $totalPages);
        $decalage = ($page - 1) * self::PRODUITS_PAR_PAGE;

        $this->app->render('produits/liste', [
            'produits' => $this->produits->lister(self::PRODUITS_PAR_PAGE, $decalage, $recherche),
            'page' => $page,
            'total_pages' => $totalPages,
            'recherche' => $recherche,
        ]);
    }
}
