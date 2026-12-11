<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $message */
/** @var list<array{id:int,nom:string,email:?string,supprime_le:string}> $clients */
/** @var list<array{id:int,nom:string,sku:string,supprime_le:string}> $produits */
$titre = 'Corbeille';
require __DIR__ . '/entete.php';
?>
<h1>Corbeille</h1>
<?php if ($message !== ''): ?>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<section class="corbeille-section" aria-labelledby="corbeille-clients">
<h2 id="corbeille-clients">Clients</h2>
<?php if ($clients === []): ?>
    <p>Aucun client dans la corbeille.</p>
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
</section>
<section class="corbeille-section" aria-labelledby="corbeille-produits">
<h2 id="corbeille-produits">Produits</h2>
<?php if ($produits === []): ?>
    <p>Aucun produit dans la corbeille.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Produits supprimés" tabindex="0">
        <table>
            <thead><tr><th>Nom</th><th>Référence</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($produits as $produit): ?>
                <tr>
                    <td><?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($produit['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($produit['supprime_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td class="corbeille-actions">
                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/corbeille/<?= $produit['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button class="workspace-outline" type="submit">Restaurer</button>
                        </form>
                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/corbeille/<?= $produit['id'] ?>/supprimer">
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
</section>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Retour aux clients</a></p>
<?php require __DIR__ . '/pied.php'; ?>
