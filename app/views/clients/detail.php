<?php
/** @var string $base_url */
/** @var array{id:int,nom:string,email:?string,telephone:?string,adresse:?string,notes:?string} $client */
$titre = 'Détail du client';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Détail du client</h1>
<dl>
    <dt>Nom</dt><dd><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>E-mail</dt><dd><?= htmlspecialchars($client['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Téléphone</dt><dd><?= htmlspecialchars($client['telephone'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Adresse</dt><dd><?= htmlspecialchars($client['adresse'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Notes</dt><dd><?= htmlspecialchars($client['notes'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
</dl>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Retour à la liste</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
