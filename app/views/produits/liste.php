<?php
/** @var string $base_url */
/** @var int $page */
/** @var int $total_pages */
/** @var string $recherche */
/** @var list<array{nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
$titre = 'Produits';
$parametreRecherche = $recherche === '' ? '' : '&amp;q=' . rawurlencode($recherche);
require __DIR__ . '/../layout/entete.php';
?>
<h1>Produits</h1>
<form method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits">
    <label for="q">Recherche</label>
    <input
        type="search"
        id="q"
        name="q"
        value="<?= htmlspecialchars($recherche, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
    >
    <button type="submit">Rechercher</button>
    <?php if ($recherche !== ''): ?>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits">Effacer</a>
    <?php endif; ?>
</form>
<?php require __DIR__ . '/tableau.php'; ?>
<?php if ($total_pages > 1): ?>
    <nav aria-label="Pagination des produits">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits?page=<?= $page - 1 ?><?= $parametreRecherche ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>produits?page=<?= $page + 1 ?><?= $parametreRecherche ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
