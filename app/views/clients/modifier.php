<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $erreur */
/** @var array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string} $client */
$titre = 'Modifier un client';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Modifier le client</h1>

<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

<form class="workspace-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>/modifier">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="nom">Nom *</label>
    <input id="nom" name="nom" required value="<?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" value="<?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="telephone">Téléphone</label>
    <input id="telephone" name="telephone" value="<?= htmlspecialchars($client['telephone'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="adresse">Adresse</label>
    <input id="adresse" name="adresse" value="<?= htmlspecialchars($client['adresse'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes"><?= htmlspecialchars($client['notes'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

    <button type="submit">Enregistrer</button>
</form>

<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>">Annuler</a></p>

<?php require __DIR__ . '/../layout/pied.php'; ?>
