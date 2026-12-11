<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $message */
/** @var list<array{id:int,nom:string,email:?string,supprime_le:string}> $clients */
$titre = 'Corbeille des clients';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Corbeille des clients</h1>
<p>Les clients restent ici jusqu'à leur restauration ou leur suppression définitive.</p>
<?php if ($message !== ''): ?>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($clients === []): ?>
    <p>La corbeille est vide.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Clients supprimés" tabindex="0">
        <table>
            <thead><tr><th>Nom</th><th>E-mail</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['supprime_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td class="corbeille-actions">
                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/corbeille/<?= $client['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button class="workspace-outline" type="submit">Restaurer</button>
                        </form>
                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/corbeille/<?= $client['id'] ?>/supprimer">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <label><input type="checkbox" name="confirmation" value="oui" required> Confirmer</label>
                            <button class="workspace-outline" type="submit">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Retour aux clients</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
