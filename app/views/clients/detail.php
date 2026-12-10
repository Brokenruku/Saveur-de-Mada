<?php

/** @var string $base_url */
/** @var array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string} $client */
/** @var bool $peut_gerer */
/** @var string $csrf */
$titre = 'Détail du client';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Détail du client</h1>
<dl>
    <dt>Nom</dt>
    <dd><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>E-mail</dt>
    <dd><?= htmlspecialchars($client['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Téléphone</dt>
    <dd><?= htmlspecialchars($client['telephone'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Adresse</dt>
    <dd><?= htmlspecialchars($client['adresse'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Notes</dt>
    <dd><?= htmlspecialchars($client['notes'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
</dl>
<?php if ($peut_gerer): ?>
    <p>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>/modifier">
            Modifier
        </a>
    </p>

    <form class="workspace-confirm" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>/supprimer">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <label>
            <input type="checkbox" name="confirmation" value="oui" required>
            Je confirme la suppression de ce client.
        </label>
        <button type="submit">Supprimer</button>
    </form>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Retour à la liste</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>