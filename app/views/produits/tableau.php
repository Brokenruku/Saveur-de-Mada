<?php
/** @var string $base_url */
/** @var callable(string):string $tr */
/** @var list<array{id:int,nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
?>
<?php if ($produits === []): ?>
    <p class="catalogue-empty"><?= $tr('Aucun produit ne correspond à votre recherche.') ?></p>
<?php else: ?>
    <div class="produit-grid">
        <?php foreach ($produits as $produit): ?>
            <article class="produit-card">
                <a class="produit-link" href="<?= htmlspecialchars($base_url . 'produits/' . $produit['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <div class="produit-image">
                    <?php if ($produit['image'] !== null && $produit['image'] !== ''): ?>
                        <img src="<?= htmlspecialchars($base_url . $produit['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span><?= $tr('Image à venir') ?></span>
                    <?php endif; ?>
                </div>
                <div class="produit-info">
                    <p class="produit-categorie"><?= htmlspecialchars($produit['categorie'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <h3><?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                    <div class="produit-bottom">
                        <p class="produit-prix"><?= number_format($produit['prix_ariary'], 0, ',', ' ') ?> Ar <span>/ <?= htmlspecialchars($produit['libelle_unite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></p>
                        <span class="produit-arrow" aria-hidden="true">↗</span>
                    </div>
                </div>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
