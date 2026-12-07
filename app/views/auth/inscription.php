<?php

/** @var string $base_url */
/** @var string $csrf */
/** @var string $nom */
/** @var string $email */
/** @var string $erreur */
$titre = 'Inscription';
require __DIR__ . '/entete.php';
?>
<h1>Créer un compte</h1>
<?php if ($erreur !== ''): ?><p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <p><label>Nom <input name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="100" autocomplete="name"></label></p>
    <p><label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="254" autocomplete="email"></label></p>
    <p><label>Mot de passe <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password"></label></p>
    <p><label>Confirmation <input type="password" name="confirmation" required minlength="8" autocomplete="new-password"></label></p>
    <button type="submit">Créer mon compte</button>
</form>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Déjà inscrit ? Se connecter</a></p>
<?php require __DIR__ . '/pied.php'; ?> 