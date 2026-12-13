<?php

/** @var string $titre */
/** @var string $base_url */
/** @var bool $peut_consulter_clients */
/** @var bool $peut_consulter_commandes */
/** @var bool $peut_consulter_tableau_bord */
/** @var bool $peut_gerer_comptes */
/** @var bool $peut_gerer_corbeille */
/** @var bool $peut_consulter_journal */
/** @var bool $est_connecte */
/** @var string $csrf_deconnexion */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Saveur de Mada</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>assets/css/layout.css">
    <?php if (!empty($style_auth)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>assets/css/auth.css">
    <?php endif; ?>
    <?php if (!empty($style_catalogue)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>assets/css/catalogue.css">
    <?php endif; ?>
    <?php if (empty($style_auth) && empty($style_catalogue)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>assets/css/workspace.css">
    <?php endif; ?>
</head>

<body<?= !empty($style_auth) ? ' class="auth-page"' : (!empty($style_catalogue) ? ' class="catalogue-page"' : ' class="workspace-page"') ?>>
    <header>
        <nav>
            <a class="site-brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Saveur de Mada</a>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Accueil</a>
            <?php if (!$est_connecte): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Connexion</a>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">Créer un compte</a>
            <?php endif; ?>
            <?php if ($peut_consulter_clients): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Clients</a>
            <?php endif; ?>
            <?php if ($peut_consulter_commandes ?? false): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes">Commandes</a>
            <?php endif; ?>
            <?php if ($peut_consulter_tableau_bord ?? false): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>tableau-de-bord">Tableau de bord</a>
            <?php endif; ?>
            <?php if ($peut_gerer_comptes ?? false): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>comptes">Comptes</a>
            <?php endif; ?>
            <?php if ($peut_consulter_journal ?? false): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>admin/journal">Journal</a>
            <?php endif; ?>
            <?php if ($peut_gerer_corbeille ?? false): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/corbeille">Corbeille</a>
            <?php endif; ?>
            <?php if ($est_connecte): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">Mon espace</a>
                <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf_deconnexion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button type="submit">Se déconnecter</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main>