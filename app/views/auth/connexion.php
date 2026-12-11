<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $email */
/** @var string $erreur */
/** @var bool $inscription */
/** @var bool $reinitialise */
/** @var bool $email_verifie */
/** @var bool $visiteur */
$titre = 'Connexion';
$style_auth = true;
require __DIR__ . '/../layout/entete.php';
?>
<div class="auth-shell">
    <aside class="auth-story">
        <p class="auth-eyebrow">Saveur de Mada</p>
        <h2>Les saveurs d’ici, <span>tout simplement.</span></h2>
        <p>Un espace pour retrouver et partager les épices qui font notre richesse.</p>
        <div class="auth-story-image" aria-hidden="true"></div>
        <p class="auth-story-caption">Épices choisies avec soin</p>
    </aside>
    <section class="auth-content" aria-labelledby="auth-titre">
        <div class="auth-content-inner">
            <p class="auth-eyebrow">Ravi de vous retrouver</p>
            <h1 id="auth-titre">Connexion</h1>
            <p class="auth-intro">Connectez-vous pour accéder à votre espace.</p>
            <?php if ($inscription): ?><p class="auth-message auth-success" role="status">Compte créé. Vous pouvez vous connecter.</p><?php endif; ?>
            <?php if ($reinitialise): ?><p class="auth-message auth-success" role="status">Mot de passe modifié. Vous pouvez vous connecter.</p><?php endif; ?>
            <?php if ($email_verifie): ?><p class="auth-message auth-success" role="status">Adresse e-mail confirmée. Vous pouvez vous connecter.</p><?php endif; ?>
            <?php if ($erreur !== ''): ?><p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <?php if (strpos($erreur, 'Confirmez votre adresse') === 0): ?>
                <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>email-verification">Renvoyer le lien de vérification</a></p>
            <?php endif; ?>
            <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required autocomplete="username" placeholder="vous@exemple.com"></label>
                <label>Mot de passe <input type="password" name="mot_de_passe" required autocomplete="current-password" placeholder="Votre mot de passe"></label>
                <button class="auth-button" type="submit">Se connecter <span aria-hidden="true">↗</span></button>
            </form>
            <div class="auth-links">
                <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>mot-de-passe-oublie">Mot de passe oublié</a></p>
                <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>email-verification">Vérifier mon adresse e-mail</a></p>
                <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>inscription">Pas encore de compte ?</a></p>
                <?php if ($visiteur): ?><p><a class="auth-visitor" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Continuer en tant que visiteur <span aria-hidden="true">→</span></a></p><?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
