<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var array{nom:string,role:string} $utilisateur */
$titre = 'Mon espace';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Mon espace</h1>
<p>Bienvenue <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    (<?= htmlspecialchars($utilisateur['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>).</p>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <button type="submit">Se déconnecter</button>
</form>
<?php require __DIR__ . '/../layout/pied.php'; ?>
