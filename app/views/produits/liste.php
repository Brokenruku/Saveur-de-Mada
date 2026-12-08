<?php
/** @var string $base_url */
/** @var list<array{nom:string,categorie:string,prix_ariary:int,libelle_unite:string,image:?string}> $produits */
$titre = 'Produits';
require __DIR__ . '/../layout/entete.php';
?>
<h1>Produits</h1>
<?php require __DIR__ . '/tableau.php'; ?>
<?php require __DIR__ . '/../layout/pied.php'; ?>
