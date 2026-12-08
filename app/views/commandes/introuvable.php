<?php
/** @var string $base_url */
$titre = 'Commande introuvable';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Commande introuvable</h1>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes">Retour aux commandes</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
