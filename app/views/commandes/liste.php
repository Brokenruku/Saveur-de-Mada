<?php
/** @var string $base_url */
/** @var callable(string):string $tr */
/** @var bool $peut_gerer */
/** @var bool $peut_changer_statut */
/** @var string $csrf_statut */
/** @var string $statut */
/** @var bool $retard */
/** @var string $tri */
/** @var int $page */
/** @var int $total_pages */
/** @var int $total_commandes */
/** @var list<array{id:int,reference:string,statut:string,commande_le:string,client:string,total:int}> $commandes */
$titre = 'Commandes';
$parametresPagination = [];
if ($statut !== 'tous') {
    $parametresPagination[] = 'statut=' . rawurlencode($statut);
}
if ($retard) {
    $parametresPagination[] = 'retard=1';
}
if ($tri !== 'date_desc') {
    $parametresPagination[] = 'tri=' . rawurlencode($tri);
}
$suffixePagination = $parametresPagination === [] ? '' : '&amp;' . implode('&amp;', $parametresPagination);
require __DIR__ . '/../layout/entete.php';
?>
<h1><?= $tr('Commandes') ?></h1>
<?php if ($peut_gerer): ?>
    <p><a class="workspace-action" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/nouvelle"><?= $tr('Créer une commande') ?></a></p>
<?php endif; ?>
<form class="workspace-filters" method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes">
    <div>
    <label for="statut"><?= $tr('Filtrer par statut') ?></label>
    <select id="statut" name="statut">
        <option value="tous"<?= $statut === 'tous' ? ' selected' : '' ?>><?= $tr('Tous les statuts') ?></option>
        <option value="draft"<?= $statut === 'draft' ? ' selected' : '' ?>><?= $tr('Brouillon') ?></option>
        <option value="confirmed"<?= $statut === 'confirmed' ? ' selected' : '' ?>><?= $tr('Acceptée') ?></option>
        <option value="completed"<?= $statut === 'completed' ? ' selected' : '' ?>><?= $tr('Terminée') ?></option>
        <option value="cancelled"<?= $statut === 'cancelled' ? ' selected' : '' ?>><?= $tr('Annulée') ?></option>
    </select>
    </div>
    <div>
    <label for="tri"><?= $tr('Trier par date') ?></label>
    <select id="tri" name="tri">
        <option value="date_desc"<?= $tri === 'date_desc' ? ' selected' : '' ?>><?= $tr('Plus récentes') ?></option>
        <option value="date_asc"<?= $tri === 'date_asc' ? ' selected' : '' ?>><?= $tr('Plus anciennes') ?></option>
    </select>
    </div>
    <div>
    <label for="retard"><?= $tr('Commandes en retard (7 jours minimum)') ?></label>
    <input id="retard" type="checkbox" name="retard" value="1"<?= $retard ? ' checked' : '' ?>>
    </div>
    <button type="submit"><?= $tr('Appliquer') ?></button>
    <?php if ($statut !== 'tous' || $tri !== 'date_desc' || $retard): ?>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes"><?= $tr('Effacer les filtres') ?></a>
    <?php endif; ?>
</form>
<p><?= $total_commandes ?> commande<?= $total_commandes > 1 ? 's' : '' ?></p>
<?php if ($commandes === []): ?>
    <p><?= $tr('Aucune commande ne correspond à ces critères.') ?></p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Liste des commandes" tabindex="0"><table>
        <thead><tr><th><?= $tr('Référence') ?></th><th><?= $tr('Client') ?></th><th><?= $tr('Statut') ?></th><th><?= $tr('Date') ?></th><th><?= $tr('Total (Ar)') ?></th><?php if ($peut_changer_statut ?? false): ?><th><?= $tr('Actions') ?></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/<?= $commande['id'] ?>"><?= htmlspecialchars($commande['reference'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                <td><?= htmlspecialchars($commande['client'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= $tr(\App\Model\Commande::LIBELLES_STATUTS[$commande['statut']] ?? $commande['statut']) ?></td>
                <td><?= htmlspecialchars($commande['commande_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= number_format($commande['total'], 0, ',', ' ') ?></td>
                <?php if ($peut_changer_statut ?? false): ?>
                    <td><?php require __DIR__ . '/actions_statut.php'; ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php if ($total_pages > 1): ?>
    <nav aria-label="Pagination des commandes">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes?page=<?= $page - 1 ?><?= $suffixePagination ?>"><?= $tr('Précédent') ?></a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes?page=<?= $page + 1 ?><?= $suffixePagination ?>"><?= $tr('Suivant') ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
