<?php
/** @var string $base_url */
/** @var int $page */
/** @var int $total_pages */
/** @var string $recherche */
/** @var list<array{id:int,nom:string}> $categories */
/** @var int|null $categorie */
/** @var string $tri */
/** @var bool $peut_gerer */
/** @var list<array{id:int,nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
$titre = 'Accueil';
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
$suffixePagination = $parametresPagination === [] ? '' : '&amp;' . implode('&amp;', $parametresPagination);
require __DIR__ . '/../layout/entete.php';
?>
<h1>Saveur de Mada</h1>
<?php if ($peut_gerer): ?>
    <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits/nouveau">Créer un produit</a></p>
<?php endif; ?>
<form method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <label for="q">Rechercher</label>
    <input
        type="search"
        id="q"
        name="q"
        value="<?= htmlspecialchars($recherche, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
    >
    <label for="categorie">Catégorie</label>
    <select id="categorie" name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $optionCategorie): ?>
            <option value="<?= $optionCategorie['id'] ?>"<?= $categorie === $optionCategorie['id'] ? ' selected' : '' ?>>
                <?= htmlspecialchars($optionCategorie['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label for="tri">Trier par</label>
    <select id="tri" name="tri">
        <option value="nom_asc"<?= $tri === 'nom_asc' ? ' selected' : '' ?>>Nom (A à Z)</option>
        <option value="nom_desc"<?= $tri === 'nom_desc' ? ' selected' : '' ?>>Nom (Z à A)</option>
        <option value="prix_asc"<?= $tri === 'prix_asc' ? ' selected' : '' ?>>Prix croissant</option>
        <option value="prix_desc"<?= $tri === 'prix_desc' ? ' selected' : '' ?>>Prix décroissant</option>
    </select>
    <button type="submit">Appliquer</button>
    <?php if ($recherche !== '' || $categorie !== null || $tri !== 'nom_asc'): ?>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Effacer les filtres</a>
    <?php endif; ?>
</form>
<?php require __DIR__ . '/tableau.php'; ?>
<?php if ($total_pages > 1): ?>
    <nav aria-label="Pagination des produits">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?page=<?= $page - 1 ?><?= $suffixePagination ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?page=<?= $page + 1 ?><?= $suffixePagination ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
