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

        $total = $this->journal->compter();
        $totalPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $pageDemande = $this->app->request()->query->__get('page');
        $page = is_string($pageDemande) && ctype_digit($pageDemande)
            ? max(1, (int) $pageDemande)
            : 1;
        $page = min($page, $totalPages);

        $this->app->render('admin/journal', [
            'journal' => $this->journal->lister(self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
            'page' => $page,
            'total_pages' => $totalPages,
            'total_entrees' => $total,
        ]);
    }
}
