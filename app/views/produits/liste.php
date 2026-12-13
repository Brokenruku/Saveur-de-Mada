<?php
/** @var string $base_url */
/** @var callable(string):string $tr */
/** @var int $page */
/** @var int $total_pages */
/** @var string $recherche */
/** @var list<array{id:int,nom:string}> $categories */
/** @var int|null $categorie */
/** @var string $tri */
/** @var bool $peut_gerer */
/** @var bool $stock_bas */
/** @var list<array{id:int,nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
$titre = 'Accueil';
$style_catalogue = true;
$parametresPagination = [];
if ($recherche !== '') {
    $parametresPagination[] = 'q=' . rawurlencode($recherche);
}
if ($categorie !== null) {
    $parametresPagination[] = 'categorie=' . $categorie;
}
if ($tri !== 'nom_asc') {
    $parametresPagination[] = 'tri=' . rawurlencode($tri);
}
if ($stock_bas) {
    $parametresPagination[] = 'stock_bas=1';
}
$suffixePagination = $parametresPagination === [] ? '' : '&amp;' . implode('&amp;', $parametresPagination);
require __DIR__ . '/../layout/entete.php';
?>
<div class="catalogue">
<section class="catalogue-intro" aria-labelledby="catalogue-titre">
    <p class="catalogue-eyebrow">Saveur de Mada · <?= $tr('Notre sélection') ?></p>
    <h1 id="catalogue-titre"><?= $tr('Les saveurs de') ?> <span>Madagascar.</span></h1>
    <p><?= $tr('Des épices choisies avec soin, pour donner du caractère à chaque plat.') ?></p>
</section>
<div class="catalogue-heading">
    <div>
        <p class="catalogue-eyebrow"><?= $tr('À découvrir') ?></p>
        <h2><?= $tr("Notre sélection d'épices") ?></h2>
    </div>
<?php if ($peut_gerer): ?>
    <a class="catalogue-add" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/nouveau">+ <?= $tr('Créer un produit') ?></a>
<?php endif; ?>
</div>
<?php if ($stock_bas): ?>
    <p role="status">Produits avec un stock inférieur ou égal à <?= \App\Model\Produit::SEUIL_STOCK_BAS ?> unités.</p>
<?php endif; ?>
<form class="catalogue-filters" method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <?php if ($stock_bas): ?>
        <input type="hidden" name="stock_bas" value="1">
    <?php endif; ?>
    <div class="catalogue-filter catalogue-search">
    <label for="q"><?= $tr('Rechercher') ?></label>
    <input
        type="search"
        id="q"
        name="q"
        value="<?= htmlspecialchars($recherche, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        placeholder="Une épice, une saveur..."
    >
    </div>
    <div class="catalogue-filter">
    <label for="categorie"><?= $tr('Catégorie') ?></label>
    <select id="categorie" name="categorie">
        <option value=""><?= $tr('Toutes les catégories') ?></option>
        <?php foreach ($categories as $optionCategorie): ?>
            <option value="<?= $optionCategorie['id'] ?>"<?= $categorie === $optionCategorie['id'] ? ' selected' : '' ?>>
                <?= htmlspecialchars($optionCategorie['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div>
    <div class="catalogue-filter">
    <label for="tri"><?= $tr('Trier par') ?></label>
    <select id="tri" name="tri">
        <option value="nom_asc"<?= $tri === 'nom_asc' ? ' selected' : '' ?>><?= $tr('Nom (A à Z)') ?></option>
        <option value="nom_desc"<?= $tri === 'nom_desc' ? ' selected' : '' ?>><?= $tr('Nom (Z à A)') ?></option>
        <option value="prix_asc"<?= $tri === 'prix_asc' ? ' selected' : '' ?>><?= $tr('Prix croissant') ?></option>
        <option value="prix_desc"<?= $tri === 'prix_desc' ? ' selected' : '' ?>><?= $tr('Prix décroissant') ?></option>
    </select>
    </div>
    <button type="submit"><?= $tr('Appliquer') ?></button>
    <?php if ($stock_bas || $recherche !== '' || $categorie !== null || $tri !== 'nom_asc'): ?>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= $tr('Effacer les filtres') ?></a>
    <?php endif; ?>
</form>
<?php require __DIR__ . '/tableau.php'; ?>
<?php if ($total_pages > 1): ?>
    <nav class="catalogue-pagination" aria-label="Pagination des produits">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?page=<?= $page - 1 ?><?= $suffixePagination ?>"><?= $tr('Précédent') ?></a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?page=<?= $page + 1 ?><?= $suffixePagination ?>"><?= $tr('Suivant') ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/pied.php'; ?>
