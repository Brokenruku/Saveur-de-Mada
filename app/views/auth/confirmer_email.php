<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $jeton */
/** @var bool $valide */
/** @var string $erreur */
$titre = 'Confirmer l’adresse e-mail';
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
            <h1 id="auth-titre">Confirmer l’adresse e-mail</h1>
            <?php if (!$valide): ?>
                <p class="auth-message auth-error" role="alert">Ce lien est invalide, expiré ou déjà utilisé.</p>
                <div class="auth-links"><p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>email-verification">Demander un nouveau lien</a></p></div>
            <?php else: ?>
                <?php if ($erreur !== ''): ?><p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
                <p>Confirmez cette demande pour activer l’adresse associée à votre compte.</p>
                <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>email-verification/confirmer">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button class="auth-button" type="submit">Confirmer mon adresse</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
