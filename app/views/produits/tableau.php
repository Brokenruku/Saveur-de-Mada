<?php
/** @var string $base_url */
/** @var list<array{nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
?>
<?php if ($produits === []): ?>
    <p>Aucun produit pour le moment.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Image</th><th>Nom</th><th>Catégorie</th><th>Prix</th></tr></thead>
        <tbody>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td>
                    <?php if ($produit['image'] !== null && $produit['image'] !== ''): ?>
                        <img src="<?= htmlspecialchars($base_url . $produit['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" width="100">
                    <?php else: ?>
                        Pas d'image
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($produit['categorie'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= $produit['prix_ariary'] ?> Ar / <?= htmlspecialchars($produit['libelle_unite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
