<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\JournalAudit;
use App\Service\Authentification;
use App\Service\Autorisation;
use App\Utils\Config;
use flight\Engine;

final class JournalAuditController
{
    private const PAR_PAGE = 25;

    private Engine $app;
    private JournalAudit $journal;
    private Authentification $auth;
    private Autorisation $autorisation;
    private Config $config;

    public function __construct(
        Engine $app,
        JournalAudit $journal,
        Authentification $auth,
        Autorisation $autorisation,
        Config $config
    ) {
        $this->app = $app;
        $this->journal = $journal;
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
        if (!$this->autorisation->permet($utilisateur['role'], 'journal.consulter')) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $query = $this->app->request()->query;
        $erreurFiltres = false;
        $actions = $this->journal->actions();
        $actionDemande = $query->__get('action');
        $action = is_string($actionDemande) && in_array($actionDemande, $actions, true)
            ? $actionDemande
            : null;
        if ($actionDemande !== null && $actionDemande !== '' && $action === null) {
            $erreurFiltres = true;
        }

        $acteurs = $this->journal->acteurs();
        $acteurDemande = $query->__get('utilisateur');
        $acteur = is_string($acteurDemande) && ctype_digit($acteurDemande)
            ? (int) $acteurDemande
            : null;
        if ($acteur !== null && !in_array($acteur, array_column($acteurs, 'id'), true)) {
            $acteur = null;
            $erreurFiltres = true;
        } elseif ($acteurDemande !== null && $acteurDemande !== '' && $acteur === null) {
            $erreurFiltres = true;
        }

        $dateDebutDemande = $query->__get('date_debut');
        $dateFinDemande = $query->__get('date_fin');
        $dateDebutSaisie = is_string($dateDebutDemande) && $this->dateValide($dateDebutDemande)
            ? $dateDebutDemande
            : '';
        $dateFinSaisie = is_string($dateFinDemande) && $this->dateValide($dateFinDemande)
            ? $dateFinDemande
            : '';
        if (($dateDebutDemande !== null && $dateDebutDemande !== '' && $dateDebutSaisie === '')
            || ($dateFinDemande !== null && $dateFinDemande !== '' && $dateFinSaisie === '')) {
            $erreurFiltres = true;
        }
        $dateDebut = $dateDebutSaisie === '' ? null : $dateDebutSaisie;
        $dateFin = $dateFinSaisie === '' ? null : $dateFinSaisie;
        if ($dateDebut !== null && $dateFin !== null && $dateDebut > $dateFin) {
            $erreurFiltres = true;
        }

        $total = $this->journal->compter($action, $acteur, $dateDebut, $dateFin);
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $pageDemande = $query->__get('page');
        $page = is_string($pageDemande) && ctype_digit($pageDemande)
            ? max(1, (int) $pageDemande)
            : 1;
        $page = min($page, $totalPages);

        $this->app->render('admin/journal', [
            'journal' => $this->journal->lister(
                self::PAR_PAGE,
                ($page - 1) * self::PAR_PAGE,
                $action,
                $acteur,
                $dateDebut,
                $dateFin
            ),
            'page' => $page,
            'total_pages' => $totalPages,
            'total_entrees' => $total,
            'actions' => $actions,
            'acteurs' => $acteurs,
            'action' => $action ?? '',
            'utilisateur' => $acteur,
            'date_debut' => $dateDebutSaisie,
            'date_fin' => $dateFinSaisie,
            'erreur_filtres' => $erreurFiltres
                ? 'Un ou plusieurs filtres sont invalides ou incohérents.'
                : '',
        ]);
    }

    private function dateValide(string $date): bool
    {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
            return false;
        }

        return checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }
}
