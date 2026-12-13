<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthentificationController;
use App\Controller\ClientController;
use App\Controller\CompteController;
use App\Controller\CommandeController;
use App\Controller\JournalAuditController;
use App\Controller\ProduitController;
use App\Controller\PreferenceController;
use App\Controller\ReinitialisationController;
use App\Controller\TableauBordController;
use App\Middleware\NavigationMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/', [ProduitController::class, 'liste']);
        $router->get('/produits/nouveau', [ProduitController::class, 'formulaireCreation']);
        $router->post('/produits', [ProduitController::class, 'creer']);
        $router->post('/produits/corbeille/@id:[0-9]+/restaurer', [ProduitController::class, 'restaurer']);
        $router->post('/produits/corbeille/@id:[0-9]+/supprimer', [ProduitController::class, 'supprimerDefinitivement']);
        $router->post('/produits/@id:[0-9]+/supprimer', [ProduitController::class, 'supprimer']);
        $router->get('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'formulaireModification']);
        $router->post('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'modifier']);
        $router->get('/produits/@id:[0-9]+', [ProduitController::class, 'detail']);
        $router->get('/inscription', [AuthentificationController::class, 'formulaireInscription']);
        $router->post('/inscription', [AuthentificationController::class, 'inscription']);
        $router->get('/connexion', [AuthentificationController::class, 'formulaireConnexion']);
        $router->post('/connexion', [AuthentificationController::class, 'connexion']);
        $router->get('/email-verification', [AuthentificationController::class, 'formulaireVerificationEmail']);
        $router->post('/email-verification/renvoyer', [AuthentificationController::class, 'renvoyerVerificationEmail']);
        $router->get('/email-verification/confirmer', [AuthentificationController::class, 'formulaireConfirmerEmail']);
        $router->post('/email-verification/confirmer', [AuthentificationController::class, 'confirmerEmail']);
        $router->get('/mot-de-passe-oublie', [ReinitialisationController::class, 'formulaireDemande']);
        $router->post('/mot-de-passe-oublie', [ReinitialisationController::class, 'demander']);
        $router->get('/reinitialiser-mot-de-passe', [ReinitialisationController::class, 'formulaireNouveauMotDePasse']);
        $router->post('/reinitialiser-mot-de-passe', [ReinitialisationController::class, 'modifierMotDePasse']);
        $router->post('/deconnexion', [AuthentificationController::class, 'deconnexion']);
        $router->get('/espace', [AuthentificationController::class, 'espace']);
        $router->post('/espace', [AuthentificationController::class, 'modifierCompte']);
        $router->post('/espace/preferences', [PreferenceController::class, 'modifier']);
        $router->get('/clients', [ClientController::class, 'liste']);
        $router->get('/clients/corbeille', [ClientController::class, 'corbeille']);
        $router->post('/clients/corbeille/@id:[0-9]+/restaurer', [ClientController::class, 'restaurer']);
        $router->post('/clients/corbeille/@id:[0-9]+/supprimer', [ClientController::class, 'supprimerDefinitivement']);
        $router->get('/clients/nouveau', [ClientController::class, 'formulaireCreation']);
        $router->post('/clients', [ClientController::class, 'creer']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'detail']);
        $router->get('/commandes', [CommandeController::class, 'liste']);
        $router->get('/commandes/nouvelle', [CommandeController::class, 'formulaireCreation']);
        $router->post('/commandes', [CommandeController::class, 'creer']);
        $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'detail']);
        $router->get('/commandes/@id:[0-9]+/modifier', [CommandeController::class, 'formulaireModification']);
        $router->post('/commandes/@id:[0-9]+/modifier', [CommandeController::class, 'modifier']);
        $router->post('/commandes/@id:[0-9]+/statut', [CommandeController::class, 'changerStatut']);
        $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'formulaireModification']);
        $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'modifier']);
        $router->post('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'supprimer']);
        $router->get('/comptes', [CompteController::class, 'liste']);
        $router->post('/comptes/@id:[0-9]+', [CompteController::class, 'modifier']);
        $router->get('/admin/journal', [JournalAuditController::class, 'afficher']);
        $router->get('/tableau-de-bord', [TableauBordController::class, 'afficher']);
    }
}, [SecurityHeadersMiddleware::class, NavigationMiddleware::class]);
