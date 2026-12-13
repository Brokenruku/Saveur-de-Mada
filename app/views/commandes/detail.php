<?php
/** @var string $base_url */
/** @var array{id:int,reference:string,statut:string,commande_le:string,notes:?string,id_client:int,client:string,createur:string,total:int} $commande */
/** @var list<array{nom_produit:string,libelle_unite:string,quantite:int,prix_unitaire_ariary:int,sous_total:int}> $lignes */
/** @var list<array{ancien_statut:string,nouveau_statut:string,utilisateur:string,change_le:string}> $historique_statuts */
/** @var bool $peut_changer_statut */
/** @var string $csrf_statut */
/** @var bool $peut_modifier */
$titre = 'Détail de la commande';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Commande <?= htmlspecialchars($commande['reference'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
<dl>
    <dt>Client</dt>
    <dd><?= htmlspecialchars($commande['client'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Statut</dt>
    <dd><?= htmlspecialchars(\App\Model\Commande::LIBELLES_STATUTS[$commande['statut']] ?? $commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Date</dt>
    <dd><?= htmlspecialchars($commande['commande_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Créée par</dt>
    <dd><?= htmlspecialchars($commande['createur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Notes</dt>
    <dd><?= htmlspecialchars($commande['notes'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
</dl>
<div class="table-scroll" role="region" aria-label="Lignes de commande" tabindex="0"><table>
    <thead><tr><th>Produit</th><th>Unité</th><th>Quantité</th><th>Prix unitaire (Ar)</th><th>Sous-total (Ar)</th></tr></thead>
    <tbody>
    <?php foreach ($lignes as $ligne): ?>
        <tr>
            <td><?= htmlspecialchars($ligne['nom_produit'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($ligne['libelle_unite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= $ligne['quantite'] ?></td>
            <td><?= number_format($ligne['prix_unitaire_ariary'], 0, ',', ' ') ?></td>
            <td><?= number_format($ligne['sous_total'], 0, ',', ' ') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<p><strong>Total : <?= number_format($commande['total'], 0, ',', ' ') ?> Ar</strong></p>
<section aria-labelledby="historique-statuts-titre">
    <h2 id="historique-statuts-titre">Historique des statuts</h2>
    <?php if ($historique_statuts === []): ?>
        <p>Aucun changement de statut enregistré.</p>
    <?php else: ?>
        <ol>
            <?php foreach ($historique_statuts as $changement): ?>
                <li>
                    <time><?= htmlspecialchars($changement['change_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></time>
                    —
                    <?= htmlspecialchars(\App\Model\Commande::LIBELLES_STATUTS[$changement['ancien_statut']] ?? $changement['ancien_statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    → <?= htmlspecialchars(\App\Model\Commande::LIBELLES_STATUTS[$changement['nouveau_statut']] ?? $changement['nouveau_statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    (par <?= htmlspecialchars($changement['utilisateur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
<?php if (($peut_modifier ?? false) && $commande['statut'] === 'draft'): ?>
    <p>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/<?= $commande['id'] ?>/modifier">
            Modifier la commande
        </a>
    </p>
<?php endif; ?>
<?php if ($peut_changer_statut ?? false): ?>
    <?php require __DIR__ . '/actions_statut.php'; ?>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes">Retour à la liste</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
