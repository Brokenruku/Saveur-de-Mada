<?php

/** @var string $base_url */
/** @var string $csrf */
/** @var string $nom */
/** @var string $email */
/** @var string $erreur */
/** @var string $role */
/** @var bool $visiteur */
$titre = 'Inscription';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Créer un compte</h1>
<?php if ($erreur !== ''): ?><p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <p><label>Nom <input name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="100" autocomplete="name"></label></p>
    <p><label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="254" autocomplete="email"></label></p>
    <p><label>Mot de passe <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password"></label></p>
    <p><label>Confirmation <input type="password" name="confirmation" required minlength="8" autocomplete="new-password"></label></p>
    <p><label>Rôle
        <select name="role" required>
            <option value="" disabled<?= !in_array($role, ['user', 'manager', 'admin'], true) ? ' selected' : '' ?>>Choisir un rôle</option>
            <option value="user"<?= $role === 'user' ? ' selected' : '' ?>>Utilisateur</option>
            <option value="manager"<?= $role === 'manager' ? ' selected' : '' ?>>Gestionnaire</option>
            <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Administrateur</option>
        </select>
    </label></p>
    <button type="submit">Créer mon compte</button>
</form>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Déjà inscrit ? Se connecter</a></p>
<?php if ($visiteur): ?><p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Continuer en tant que visiteur</a></p><?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php';