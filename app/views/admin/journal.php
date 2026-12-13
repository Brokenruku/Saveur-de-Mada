<?php
/** @var string $base_url */
/** @var int $page */
/** @var int $total_pages */
/** @var int $total_entrees */
/** @var list<array{id:int,acteur:?string,action:string,type_entite:string,id_entite:int,entite:?string,details:?string,cree_le:string}> $journal */
/** @var list<string> $actions */
/** @var list<array{id:int,nom:string}> $acteurs */
/** @var string $action */
/** @var int|null $utilisateur */
/** @var string $date_debut */
/** @var string $date_fin */
/** @var string $erreur_filtres */
$titre = 'Journal d’audit';
$libellesActions = [
    'suppression' => 'Suppression logique',
    'suppression_definitive' => 'Suppression définitive',
    'restauration' => 'Restauration',
    'changement_role' => 'Changement de rôle',
];
$types = ['utilisateur' => 'Compte', 'client' => 'Client', 'produit' => 'Produit'];
$filtresPagination = [
    'action' => $action,
    'utilisateur' => $utilisateur ?? '',
    'date_debut' => $date_debut,
    'date_fin' => $date_fin,
];
require __DIR__ . '/../layout/entete.php';
?>
<h1>Journal d’audit</h1>
<form method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>admin/journal" class="journal-filters">
    <div>
        <label for="filtre-action">Action</label>
        <select id="filtre-action" name="action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $actionDisponible): ?>
                <option value="<?= htmlspecialchars($actionDisponible, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $action === $actionDisponible ? ' selected' : '' ?>>
                    <?= htmlspecialchars($libellesActions[$actionDisponible] ?? $actionDisponible, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="filtre-utilisateur">Utilisateur (acteur)</label>
        <select id="filtre-utilisateur" name="utilisateur">
            <option value="">Tous les utilisateurs</option>
            <?php foreach ($acteurs as $acteurDisponible): ?>
                <option value="<?= $acteurDisponible['id'] ?>"<?= $utilisateur === $acteurDisponible['id'] ? ' selected' : '' ?>>
                    <?= htmlspecialchars($acteurDisponible['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="filtre-date-debut">Date de début</label>
        <input id="filtre-date-debut" type="date" name="date_debut" value="<?= htmlspecialchars($date_debut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    </div>
    <div>
        <label for="filtre-date-fin">Date de fin</label>
        <input id="filtre-date-fin" type="date" name="date_fin" value="<?= htmlspecialchars($date_fin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    </div>
    <button type="submit">Filtrer</button>
</form>
<?php if ($erreur_filtres !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur_filtres, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<p><?= $total_entrees ?> entrée(s) correspondant aux filtres.</p>
<?php if ($journal === []): ?>
    <p>Aucune action ne correspond aux filtres.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Journal des actions" tabindex="0">
        <table>
            <thead>
                <tr><th>Date</th><th>Acteur</th><th>Action</th><th>Élément concerné</th><th>Détails</th></tr>
            </thead>
            <tbody>
            <?php foreach ($journal as $entree): ?>
                <?php
                $detailsDecode = $entree['details'] === null ? null : json_decode($entree['details'], true);
                $detailsValides = $entree['action'] === 'changement_role'
                    && is_array($detailsDecode)
                    && count($detailsDecode) === 2
                    && isset($detailsDecode['ancien_role'], $detailsDecode['nouveau_role'])
                    && is_string($detailsDecode['ancien_role'])
                    && is_string($detailsDecode['nouveau_role'])
                    && in_array($detailsDecode['ancien_role'], ['user', 'manager', 'admin'], true)
                    && in_array($detailsDecode['nouveau_role'], ['user', 'manager', 'admin'], true);
                if ($detailsValides) {
                    $detailsAffiches = 'Rôle : ' . $detailsDecode['ancien_role']
                        . ' → ' . $detailsDecode['nouveau_role'];
                } else {
                    $detailsAffiches = '—';
                }
                ?>
                <tr>
                    <td><?= htmlspecialchars($entree['cree_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($entree['acteur'] ?? 'Système ou compte supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($libellesActions[$entree['action']] ?? $entree['action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td>
                        <?= htmlspecialchars($types[$entree['type_entite']] ?? $entree['type_entite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        #<?= $entree['id_entite'] ?>
                        <?php if ($entree['entite'] !== null): ?>
                            — <?= htmlspecialchars($entree['entite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($detailsAffiches, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total_pages > 1): ?>
        <nav class="journal-pagination" aria-label="Pagination du journal">
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars($base_url . 'admin/journal?' . http_build_query(array_merge($filtresPagination, ['page' => $page - 1])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= $page ?> sur <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a href="<?= htmlspecialchars($base_url . 'admin/journal?' . http_build_query(array_merge($filtresPagination, ['page' => $page + 1])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
