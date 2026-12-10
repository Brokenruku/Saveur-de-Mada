<?php

/** @var string $base_url */
/** @var array{sku:string,nom:string,categorie_id:string,description:string,origine:string,libelle_unite:string,prix_ariary:string,quantite_stock:string,image:string} $champs */
/** @var list<array{id:int,nom:string}> $categories */
/** @var int|null $id */
/** @var string $erreur */
/** @var string $csrf */
$edition = $id !== null;
$titre = $edition ? 'Modifier un produit' : 'Créer un produit';
$action = $base_url . 'produits' . ($edition ? '/' . $id . '/modifier' : '');
require __DIR__ . '/../layout/entete.php';
?>
<h1><?= htmlspecialchars($titre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<form class="workspace-form" method="post" action="<?= htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <label for="sku">Référence</label>
    <input id="sku" name="sku" value="<?= htmlspecialchars($champs['sku'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" required>

    <label for="nom">Nom</label>
    <input id="nom" name="nom" value="<?= htmlspecialchars($champs['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="150" required>

    <label for="categorie_id">Catégorie</label>
    <select id="categorie_id" name="categorie_id" required>
        <option value="">Choisir une catégorie</option>
        <?php foreach ($categories as $categorie): ?>
            <option value="<?= $categorie['id'] ?>"<?= $champs['categorie_id'] === (string) $categorie['id'] ? ' selected' : '' ?>>
                <?= htmlspecialchars($categorie['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="description">Description</label>
    <textarea id="description" name="description" maxlength="5000"><?= htmlspecialchars($champs['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

    <label for="origine">Origine</label>
    <input id="origine" name="origine" value="<?= htmlspecialchars($champs['origine'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="150">

    <label for="libelle_unite">Unité</label>
    <input id="libelle_unite" name="libelle_unite" value="<?= htmlspecialchars($champs['libelle_unite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" required>

    <label for="prix_ariary">Prix (Ar)</label>
    <input id="prix_ariary" name="prix_ariary" type="number" min="0" step="1" value="<?= htmlspecialchars($champs['prix_ariary'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>

    <label for="quantite_stock">Quantité en stock</label>
    <input id="quantite_stock" name="quantite_stock" type="number" min="0" step="1" value="<?= htmlspecialchars($champs['quantite_stock'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>

    <label for="image">Chemin de l’image dans les fichiers du site (facultatif)</label>
    <input id="image" name="image" value="<?= htmlspecialchars($champs['image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="assets/images/produit.png">

    <button type="submit"><?= $edition ? 'Enregistrer' : 'Créer le produit' ?></button>
</form>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= $edition ? 'produits/' . $id : '' ?>">Annuler</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
