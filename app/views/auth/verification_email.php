<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $email */
/** @var string $message */
/** @var string $erreur */
/** @var bool $demande */
/** @var bool $simulation */
$titre = 'Vérification de l’adresse e-mail';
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
            <h1 id="auth-titre">Vérifier mon adresse e-mail</h1>
            <p class="auth-intro">
                <?php if ($simulation): ?>
                    En développement, le lien est enregistré dans <code>app/cache/verification-email/</code>.
                <?php else: ?>
                    Saisissez l’adresse utilisée lors de l’inscription pour recevoir un lien de confirmation.
                <?php endif; ?>
            </p>
            <?php if ($message !== ''): ?><p class="auth-message auth-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($erreur !== ''): ?><p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!$demande): ?>
                <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>email-verification/renvoyer">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required maxlength="254" autocomplete="email"></label>
                    <button class="auth-button" type="submit">Renvoyer le lien</button>
                </form>
            <?php endif; ?>
            <div class="auth-links"><p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Retour à la connexion</a></p></div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
