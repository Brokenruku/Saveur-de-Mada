<?php
/** @var string $base_url */
/** @var bool $peut_gerer */
/** @var list<array{id:int,nom:string,email:?string,telephone:?string}> $clients */
$titre = 'Clients';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Clients</h1>
<?php if ($peut_gerer): ?>
    <p>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/nouveau">
            Ajouter un client
        </a>
    </p>
<?php endif; ?>
<?php if ($clients === []): ?>
    <p>Aucun client pour le moment.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $client): ?>
            <tr>
                <td><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>"><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                <td><?= htmlspecialchars($client['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($client['telephone'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">Retour à mon espace</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
