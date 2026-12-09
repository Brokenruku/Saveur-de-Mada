<?php

/** @var string $base_url */
$titre = 'Produit introuvable';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Produit introuvable</h1>
<p>Ce produit n'existe pas ou n'est plus disponible.</p>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour à la liste des produits</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
