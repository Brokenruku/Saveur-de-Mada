<?php
/** @var int $total_utilisateurs */
/** @var int $total_clients */
/** @var int $total_produits */
/** @var int $total_commandes */
/** @var list<array{statut:string,libelle:string,total:int}> $commandes_par_statut */
$titre = 'Tableau de bord';
require __DIR__ . '/layout/entete.php';
?>
<h1>Tableau de bord</h1>
<section aria-label="Résumé de l’activité">
    <h2>Vue d’ensemble</h2>
    <ul>
        <li>Comptes actifs : <?= $total_utilisateurs ?></li>
        <li>Clients actifs : <?= $total_clients ?></li>
        <li>Produits actifs : <?= $total_produits ?></li>
        <li>Commandes enregistrées : <?= $total_commandes ?></li>
    </ul>
</section>
<section aria-label="Commandes par statut">
    <h2>Commandes par statut</h2>
    <table>
        <thead><tr><th>Statut</th><th>Nombre</th></tr></thead>
        <tbody>
        <?php foreach ($commandes_par_statut as $ligne): ?>
            <tr>
                <td><?= htmlspecialchars($ligne['libelle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= $ligne['total'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/layout/pied.php'; ?>
