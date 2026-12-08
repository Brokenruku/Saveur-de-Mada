<?php
/** @var string $base_url */
/** @var bool $peut_gerer */
/** @var list<array{id:int,reference:string,statut:string,commande_le:string,client:string,total:int}> $commandes */
$titre = 'Commandes';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Commandes</h1>
<?php if ($peut_gerer): ?>
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/nouvelle">Créer une commande</a></p>
<?php endif; ?>
<?php if ($commandes === []): ?>
    <p>Aucune commande pour le moment.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Référence</th><th>Client</th><th>Statut</th><th>Date</th><th>Total (Ar)</th></tr></thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/<?= $commande['id'] ?>"><?= htmlspecialchars($commande['reference'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                <td><?= htmlspecialchars($commande['client'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($commande['commande_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= number_format($commande['total'], 0, ',', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
