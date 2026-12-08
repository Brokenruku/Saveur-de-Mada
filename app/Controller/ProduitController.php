<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Produit;
use flight\Engine;

final class ProduitController
{
    private Engine $app;
    private Produit $produits;
    public function __construct(Engine $app, Produit $produits)
    {
        $this->app = $app;
        $this->produits = $produits;
    }

    public function liste(): void
    {
        $this->app->render('produits/liste', ['produits' => $this->produits->lister()]);
    }
}
