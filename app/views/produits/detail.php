<?php

/** @var string $base_url */
/** @var bool $peut_gerer */
/** @var string $csrf */
/** @var array{id:int,id_categorie:int,sku:string,nom:string,categorie:string,description:?string,origine:?string,prix_ariary:int,quantite_stock:int,libelle_unite:string,image:?string} $produit */
$titre = $produit['nom'];
require __DIR__ . '/../layout/entete.php';
?>
<div class="product-detail">
<div class="product-detail-image">
<?php if ($produit['image'] !== null && $produit['image'] !== ''): ?>
    <img
        src="<?= htmlspecialchars($base_url . $produit['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        alt="<?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        width="300"
    >
<?php else: ?>
    <span>Image à venir</span>
<?php endif; ?>
</div>
<div class="product-detail-content">
<p class="product-detail-label">Notre sélection · <?= htmlspecialchars($produit['categorie'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<h1><?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
<dl>
    <dt>Catégorie</dt>
    <dd><?= htmlspecialchars($produit['categorie'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Référence</dt>
    <dd><?= htmlspecialchars($produit['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <dt>Prix</dt>
    <dd><?= $produit['prix_ariary'] ?> Ar / <?= htmlspecialchars($produit['libelle_unite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <?php if ($produit['origine'] !== null && $produit['origine'] !== ''): ?>
        <dt>Origine</dt>
        <dd><?= htmlspecialchars($produit['origine'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
    <?php endif; ?>
    <?php if ($produit['description'] !== null && $produit['description'] !== ''): ?>
        <dt>Description</dt>
        <dd><?= nl2br(htmlspecialchars($produit['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></dd>
    <?php endif; ?>
</dl>
<?php if ($peut_gerer): ?>
    <p><a class="workspace-action" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/<?= $produit['id'] ?>/modifier">Modifier ce produit</a></p>
    <form class="workspace-confirm" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/<?= $produit['id'] ?>/supprimer">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme la suppression de ce produit.</label>
        <button class="workspace-outline" type="submit">Supprimer</button>
    </form>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour à la liste des produits</a></p>
</div>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
