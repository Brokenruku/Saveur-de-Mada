<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var array{nom:string,email:string,role:string} $utilisateur */
/** @var string $nom */
/** @var string $email */
/** @var string $erreur */
/** @var string $message */
/** @var callable(string):string $tr */
$titre = 'Mon espace';
$style_auth = true;
$roles = ['user' => 'Utilisateur', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'];
$preferences = $preferences ?? ['langue' => 'fr', 'notifications_activees' => true];
require __DIR__ . '/../layout/entete.php';
?>
<div class="profil">
    <div class="profil-heading">
        <h1><?= $tr('Mon espace') ?></h1>
        <p><?= $tr('Retrouvez et modifiez vos informations personnelles.') ?></p>
    </div>
    <div class="profil-layout">
        <aside class="profil-card" aria-label="Résumé du profil">
            <div class="profil-avatar" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none">
                    <circle cx="24" cy="17" r="8" stroke="currentColor" stroke-width="2"></circle>
                    <path d="M9 40c1-8 7-13 15-13s14 5 15 13" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                </svg>
            </div>
            <h2><?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
            <p class="profil-email"><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p class="profil-role"><?= htmlspecialchars($roles[$utilisateur['role']] ?? $utilisateur['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <form class="profil-logout" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button type="submit"><?= $tr('Se déconnecter') ?> <span aria-hidden="true">↗</span></button>
            </form>
        </aside>
        <section class="profil-content" aria-labelledby="profil-informations">
            <?php if ($erreur !== ''): ?>
                <p class="auth-message auth-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php elseif ($message !== ''): ?>
                <p class="auth-message auth-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>
            <form class="auth-form profil-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <div class="profil-section-heading">
                    <h2 id="profil-informations"><?= $tr('Informations personnelles') ?></h2>
                </div>
                <label for="nom"><?= $tr('Nom') ?>
                    <input id="nom" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" autocomplete="name" required>
                </label>
                <label for="email"><?= $tr('E-mail') ?>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="254" autocomplete="email" required>
                </label>
                <p>Une nouvelle adresse ne remplace celle-ci qu’après confirmation du lien envoyé à la nouvelle adresse.</p>
                <div class="profil-section-heading profil-security">
                    <h2><?= $tr('Sécurité') ?></h2>
                    <p>Le mot de passe actuel est nécessaire pour enregistrer. Laissez le nouveau vide pour le conserver.</p>
                </div>
                <label for="mot_de_passe_actuel"><?= $tr('Mot de passe actuel') ?>
                    <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" required>
                </label>
                <label for="nouveau_mot_de_passe"><?= $tr('Nouveau mot de passe') ?>
                    <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">
                </label>
                <label for="confirmation_mot_de_passe"><?= $tr('Confirmer le nouveau mot de passe') ?>
                    <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="8" maxlength="72">
                </label>
                <button class="auth-button" type="submit"><?= $tr('Enregistrer les modifications') ?> <span aria-hidden="true">↗</span></button>
            </form>
            <form class="auth-form profil-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace/preferences">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <div class="profil-section-heading"><h2><?= $tr('Préférences') ?></h2></div>
                <label for="langue"><?= $tr('Langue') ?>
                    <select id="langue" name="langue">
                        <option value="fr"<?= $preferences['langue'] === 'fr' ? ' selected' : '' ?>><?= $tr('Français') ?></option>
                        <option value="mg"<?= $preferences['langue'] === 'mg' ? ' selected' : '' ?>><?= $tr('Malgache') ?></option>
                    </select>
                </label>
                <label for="notifications_activees"><?= $tr('Notifications') ?>
                    <select id="notifications_activees" name="notifications_activees">
                        <option value="1"<?= $preferences['notifications_activees'] ? ' selected' : '' ?>><?= $tr('Activées') ?></option>
                        <option value="0"<?= !$preferences['notifications_activees'] ? ' selected' : '' ?>><?= $tr('Désactivées') ?></option>
                    </select>
                </label>
                <button class="auth-button" type="submit"><?= $tr('Enregistrer les préférences') ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
