<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $email */
/** @var string $erreur */
/** @var bool $inscription */
/** @var bool $visiteur */
$titre = 'Connexion';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Connexion</h1>
<?php if ($inscription): ?><p>Compte créé. Vous pouvez vous connecter.</p><?php endif; ?>
<?php if ($erreur !== ''): ?><p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <p><label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required autocomplete="username"></label></p>
    <p><label>Mot de passe <input type="password" name="mot_de_passe" required autocomplete="current-password"></label></p>
    <button type="submit">Se connecter</button>
</form>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">Créer un compte</a></p>
<?php if ($visiteur): ?><p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Continuer en tant que visiteur</a></p><?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
