<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $email */
/** @var string $erreur */
/** @var bool $envoye */
$titre = 'Mot de passe oublié';
$style_auth = true;
require __DIR__ . '/../layout/entete.php';
?>
<div class="auth-shell">
    <aside class="auth-story">
        <p class="auth-eyebrow">Saveur de Mada</p>
        <h2>Les saveurs d’ici, <span>tout simplement.</span></h2>
        <div class="auth-story-image" aria-hidden="true"></div>
    </aside>
    <section class="auth-content" aria-labelledby="auth-titre">
        <div class="auth-content-inner">
            <h1 id="auth-titre">Mot de passe oublié</h1>
            <p class="auth-intro">Indiquez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>
            <p class="auth-intro">En développement, l’envoi est simulé.</p>
            <?php if ($envoye): ?>
                <p class="auth-message auth-success" role="status">Si cette adresse correspond à un compte, un lien de réinitialisation a été envoyé.</p>
            <?php endif; ?>
            <?php if ($erreur !== ''): ?><p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>mot-de-passe-oublie">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label>E-mail <input type="email" name="email" required maxlength="254" autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
                <button class="auth-button" type="submit">Envoyer le lien</button>
            </form>
            <div class="auth-links"><p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Retour à la connexion</a></p></div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
