<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Model\Commande;
use App\Model\Produit;
use App\Model\Utilisateur;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;
use DateTimeImmutable;

final class TableauBordController
{
    private Engine $app;
    private Client $clients;
    private Commande $commandes;
    private Produit $produits;
    private Utilisateur $utilisateurs;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        Client $clients,
        Commande $commandes,
        Produit $produits,
        Utilisateur $utilisateurs,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->clients = $clients;
        $this->commandes = $commandes;
        $this->produits = $produits;
        $this->utilisateurs = $utilisateurs;
        $this->auth = $auth;
        $this->autorisation = $autorisation;
        $this->config = $config;
    }

    public function afficher(): void
    {
        $utilisateur = $this->auth->utilisateur();
        if ($utilisateur === null) {
            $response = $this->app->response();
            $response->status(303);
            $response->header('Location', $this->config->baseUrl() . 'connexion');
            $response->send();
            return;
        }
        if (!$this->autorisation->permet($utilisateur['role'], 'tableau_bord.consulter')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $query = $this->app->request()->query;
        $periodeDemande = $query->__get('periode');
        $periode = is_string($periodeDemande) ? $periodeDemande : '30_jours';
        $dateDebutDemande = $query->__get('date_debut');
        $dateFinDemande = $query->__get('date_fin');
        $dateDebutSaisie = is_string($dateDebutDemande) ? $dateDebutDemande : '';
        $dateFinSaisie = is_string($dateFinDemande) ? $dateFinDemande : '';
        $erreur = '';

        if (!in_array($periode, ['7_jours', '30_jours', 'mois_en_cours', '12_mois', 'personnalisee'], true)) {
            $periode = '30_jours';
            $erreur = 'Période inconnue. Les 30 derniers jours sont affichés.';
        }

        $dates = $this->datesPeriode($periode, $dateDebutSaisie, $dateFinSaisie);
        if ($dates === null) {
            $this->app->response()->status(422);
            $this->app->render('tableau_bord', $this->donneesGenerales() + [
                'periode' => $periode,
                'date_debut' => $dateDebutSaisie,
                'date_fin' => $dateFinSaisie,
                'libelle_periode' => '',
                'erreur' => 'Indiquez des dates valides, une période maximale de 366 jours et une date de fin qui ne soit pas future.',
                'indicateurs' => null,
                'commandes_par_statut' => [],
                'ventes_par_jour' => [],
            ]);
            return;
        }

        if ($periode !== 'personnalisee') {
            $dateDebutSaisie = $dates['debut'];
            $dateFinSaisie = $dates['fin'];
        }

        $indicateurs = $this->commandes->indicateursTermines($dates['debut'], $dates['fin']);
        $statuts = $this->commandes->compterParStatutEntre($dates['debut'], $dates['fin']);
        $ventesParDate = [];
        foreach ($this->commandes->chiffreAffairesParJour($dates['debut'], $dates['fin']) as $vente) {
            $ventesParDate[$vente['date']] = $vente['chiffre_affaires'];
        }

        $ventesParJour = [];
        $jour = new DateTimeImmutable($dates['debut']);
        $dernierJour = new DateTimeImmutable($dates['fin']);
        while ($jour <= $dernierJour) {
            $date = $jour->format('Y-m-d');
            $ventesParJour[] = [
                'date' => $date,
                'libelle' => $jour->format('d/m'),
                'chiffre_affaires' => $ventesParDate[$date] ?? 0,
            ];
            $jour = $jour->modify('+1 day');
        }

        $commandesParStatut = [];
        foreach (Commande::STATUTS as $statut) {
            $commandesParStatut[] = [
                'statut' => $statut,
                'libelle' => Commande::LIBELLES_STATUTS[$statut],
                'total' => $statuts[$statut],
            ];
        }

        $this->app->render('tableau_bord', $this->donneesGenerales() + [
            'periode' => $periode,
            'date_debut' => $dateDebutSaisie,
            'date_fin' => $dateFinSaisie,
            'libelle_periode' => 'Du ' . $this->journeeFrancaise($dates['debut'])
                . ' au ' . $this->journeeFrancaise($dates['fin']),
            'erreur' => $erreur,
            'indicateurs' => $indicateurs,
            'commandes_par_statut' => $commandesParStatut,
            'ventes_par_jour' => $ventesParJour,
        ]);
    }

    /**
     * @return array{
     *     total_utilisateurs:int,
     *     total_clients:int,
     *     total_produits:int,
     *     total_commandes:int,
     *     alerte_stock_bas:int,
     *     alerte_commandes_retard:int
     * }
     */
    private function donneesGenerales(): array
    {
        return [
            'total_utilisateurs' => $this->utilisateurs->compterActifs(),
            'total_clients' => $this->clients->compterActifs(),
            'total_produits' => $this->produits->compterActifs(),
            'total_commandes' => $this->commandes->compterActives(),
            'alerte_stock_bas' => $this->produits->compterStockBas(),
            'alerte_commandes_retard' => $this->commandes->compterActives('tous', true),
        ];
    }

    /**
     * @return array{debut:string,fin:string}|null
     */
    private function datesPeriode(string $periode, string $debutSaisi, string $finSaisie): ?array
    {
        $aujourdhui = new DateTimeImmutable('today');
        switch ($periode) {
            case '7_jours':
                $debut = $aujourdhui->modify('-6 days');
                $fin = $aujourdhui;
                break;
            case '30_jours':
                $debut = $aujourdhui->modify('-29 days');
                $fin = $aujourdhui;
                break;
            case 'mois_en_cours':
                $debut = $aujourdhui->modify('first day of this month');
                $fin = $aujourdhui;
                break;
            case '12_mois':
                $debut = $aujourdhui->modify('first day of this month')->modify('-11 months');
                $fin = $aujourdhui;
                break;
            case 'personnalisee':
                $debut = $this->dateValide($debutSaisi);
                $fin = $this->dateValide($finSaisie);
                if ($debut === null || $fin === null || $debut > $fin
                    || $debut->diff($fin)->days > 365 || $fin > $aujourdhui) {
                    return null;
                }
                break;
            default:
                return null;
        }

        return ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')];
    }

    private function dateValide(string $date): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        $resultat = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = DateTimeImmutable::getLastErrors();
        if ($resultat === false || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $resultat->format('Y-m-d') !== $date) {
            return null;
        }

        return $resultat;
    }

    private function journeeFrancaise(string $date): string
    {
        return (new DateTimeImmutable($date))->format('d/m/Y');
    }
}
