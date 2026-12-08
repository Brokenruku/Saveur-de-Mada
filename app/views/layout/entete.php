<?php
/** @var string $titre */
/** @var string $base_url */
/** @var bool $peut_consulter_clients */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Saveur de Mada</title>
</head>
<body>
<header>
    <nav>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Accueil</a>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits">Produits</a>
        <?php if ($peut_consulter_clients): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Clients</a>
        <?php endif; ?>
    </nav>
</header>
<main>
