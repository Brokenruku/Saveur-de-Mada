<?php

/** @var string $base_url */
/** @var bool $peut_gerer */
/** @var array{id:int,id_categorie:int,sku:string,nom:string,categorie:string,description:?string,origine:?string,prix_ariary:int,quantite_stock:int,libelle_unite:string,image:?string} $produit */
$titre = $produit['nom'];
require __DIR__ . '/../layout/entete.php';
?>
<h1><?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
<?php if ($produit['image'] !== null && $produit['image'] !== ''): ?>
    <img
        src="<?= htmlspecialchars($base_url . $produit['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        alt="<?= htmlspecialchars($produit['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        width="300"
    >
<?php endif; ?>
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
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/<?= $produit['id'] ?>/modifier">Modifier ce produit</a></p>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour à la liste des produits</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
