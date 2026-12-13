<?php
/** @var string $base_url */
/** @var int $page */
/** @var int $total_pages */
/** @var int $total_entrees */
/** @var list<array{id:int,acteur:?string,action:string,type_entite:string,id_entite:int,entite:?string,details:?string,cree_le:string}> $journal */
$titre = 'Journal d’audit';
$actions = [
    'suppression' => 'Suppression logique',
    'suppression_definitive' => 'Suppression définitive',
    'restauration' => 'Restauration',
    'changement_role' => 'Changement de rôle',
];
$types = ['utilisateur' => 'Compte', 'client' => 'Client', 'produit' => 'Produit'];
require __DIR__ . '/../layout/entete.php';
?>
<h1>Journal d’audit</h1>
<p>Historique des actions enregistrées dans l’application. <?= $total_entrees ?> entrée(s).</p>
<?php if ($journal === []): ?>
    <p>Aucune action enregistrée.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Journal des actions" tabindex="0">
        <table>
            <thead>
                <tr><th>Date</th><th>Acteur</th><th>Action</th><th>Élément concerné</th><th>Détails</th></tr>
            </thead>
            <tbody>
            <?php foreach ($journal as $entree): ?>
                <?php
                $details = $entree['details'];
                $detailsDecode = $details === null ? null : json_decode($details, true);
                if (is_array($detailsDecode)
                    && isset($detailsDecode['ancien_role'], $detailsDecode['nouveau_role'])
                    && is_string($detailsDecode['ancien_role'])
                    && is_string($detailsDecode['nouveau_role'])) {
                    $detailsAffiches = 'Rôle : ' . $detailsDecode['ancien_role']
                        . ' → ' . $detailsDecode['nouveau_role'];
                } else {
                    $detailsAffiches = $details ?? '—';
                }
                ?>
                <tr>
                    <td><?= htmlspecialchars($entree['cree_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($entree['acteur'] ?? 'Système ou compte supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($actions[$entree['action']] ?? $entree['action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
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
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>admin/journal?page=<?= $page - 1 ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= $page ?> sur <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>admin/journal?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
