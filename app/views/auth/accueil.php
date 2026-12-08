<?php
/** @var array{nom:string}|null $utilisateur */
/** @var string $base_url */
$titre = 'Accueil';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Saveur de Mada</h1>
<?php if ($utilisateur !== null): ?>
    <p>Bonjour <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">Accéder à mon espace</a></p>
<?php else: ?>
    <p>Vous consultez l’accueil en tant que visiteur.</p>
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Connexion</a></p>
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">Créer un compte</a></p>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
