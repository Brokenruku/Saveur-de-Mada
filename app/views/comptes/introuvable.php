<?php
/** @var string $base_url */
$titre = 'Compte introuvable';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Compte introuvable</h1>
<p>Ce compte n’existe pas ou n’est plus disponible.</p>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>comptes">Retour à la gestion des comptes</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
