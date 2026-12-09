<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var array{nom:string,role:string} $utilisateur */
/** @var string $nom */
/** @var string $email */
/** @var string $erreur */
/** @var string $message */
$titre = 'Mon espace';
$style_auth = true;
require __DIR__ . '/../layout/entete.php';
?>
<<<<<<< Updated upstream
<h1>Mon espace</h1>
<p>Bienvenue <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    (<?= htmlspecialchars($utilisateur['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>).</p>
<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php elseif ($message !== ''): ?>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<h2>Modifier mon profil et mon mot de passe</h2>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <label for="nom">Nom</label>
    <input id="nom" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" required>

    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="254" required>

    <label for="mot_de_passe_actuel">Mot de passe actuel (obligatoire pour enregistrer)</label>
    <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" required>

    <label for="nouveau_mot_de_passe">Nouveau mot de passe (laisser vide pour le conserver)</label>
    <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">

    <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
    <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">

    <button type="submit">Enregistrer les modifications</button>
</form>
<form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <button type="submit">Se déconnecter</button>
</form>
=======
<div class="auth-shell">
    <aside class="auth-story">
        <p class="auth-eyebrow">Saveur de Mada · Madagascar</p>
        <h2>Votre espace, <span>à votre image.</span></h2>
        <p>Retrouvez ici les informations de votre compte.</p>
        <div class="auth-story-image" aria-hidden="true"></div>
        <p class="auth-story-caption">Épices choisies avec soin <span>✦</span></p>
    </aside>
    <section class="auth-content" aria-labelledby="auth-titre">
        <div class="auth-content-inner">
            <p class="auth-eyebrow">Votre compte</p>
            <h1 id="auth-titre">Mon espace</h1>
            <p class="auth-intro">Bienvenue <?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                (<?= htmlspecialchars($utilisateur['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>).</p>
            <?php if ($erreur !== ''): ?>
                <p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php elseif ($message !== ''): ?>
                <p class="auth-message auth-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>
            <h2>Modifier mon profil et mon mot de passe</h2>
            <form class="auth-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label for="nom">Nom
                    <input id="nom" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" required>
                </label>
                <label for="email">E-mail
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="254" required>
                </label>
                <label for="mot_de_passe_actuel">Mot de passe actuel (obligatoire pour enregistrer)
                    <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" required>
                </label>
                <label for="nouveau_mot_de_passe">Nouveau mot de passe (laisser vide pour le conserver)
                    <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">
                </label>
                <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe
                    <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">
                </label>
                <button class="auth-button" type="submit">Enregistrer les modifications <span aria-hidden="true">↗</span></button>
            </form>
            <form class="auth-logout" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button type="submit">Se déconnecter</button>
            </form>
        </div>
    </section>
</div>
>>>>>>> Stashed changes
<?php require __DIR__ . '/../layout/pied.php'; ?>
