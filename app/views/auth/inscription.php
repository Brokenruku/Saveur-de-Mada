<?php

/** @var string $base_url */
/** @var string $csrf */
/** @var string $nom */
/** @var string $email */
/** @var string $erreur */
/** @var string $role */
/** @var bool $visiteur */
$titre = 'Inscription';
$style_auth = true;
require __DIR__ . '/../layout/entete.php';
?>
<div class="auth-shell">
    <aside class="auth-story">
        <p class="auth-eyebrow">Saveur de Mada · Madagascar</p>
        <h2>Un monde de saveurs <span>à découvrir.</span></h2>
        <p>Rejoignez notre espace dédié aux épices et aux saveurs de Madagascar.</p>
        <div class="auth-story-image" aria-hidden="true"></div>
        <p class="auth-story-caption">Épices choisies avec soin <span>✦</span></p>
    </aside>
    <section class="auth-content" aria-labelledby="auth-titre">
        <div class="auth-content-inner">
            <p class="auth-eyebrow">Bienvenue chez nous</p>
            <h1 id="auth-titre">Créer un compte</h1>
            <p class="auth-intro">Quelques informations pour commencer.</p>
            <?php if ($erreur !== ''): ?><p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label>Nom <input name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="100" autocomplete="name" placeholder="Votre nom"></label>
                <label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="254" autocomplete="email" placeholder="vous@exemple.com"></label>
                <label>Mot de passe <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password" placeholder="8 caractères minimum"></label>
                <label>Confirmation <input type="password" name="confirmation" required minlength="8" autocomplete="new-password" placeholder="Confirmez votre mot de passe"></label>
                <label>Rôle
                    <select name="role" required>
                        <option value="" disabled<?= !in_array($role, ['user', 'manager', 'admin'], true) ? ' selected' : '' ?>>Choisir un rôle</option>
                        <option value="user"<?= $role === 'user' ? ' selected' : '' ?>>Utilisateur</option>
                        <option value="manager"<?= $role === 'manager' ? ' selected' : '' ?>>Gestionnaire</option>
                        <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                    </select>
                </label>
                <button class="auth-button" type="submit">Créer mon compte <span aria-hidden="true">↗</span></button>
            </form>
            <div class="auth-links">
                <p>Déjà inscrit ? <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Se connecter</a></p>
                <?php if ($visiteur): ?><p><a class="auth-visitor" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Continuer en tant que visiteur <span aria-hidden="true">→</span></a></p><?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/pied.php';