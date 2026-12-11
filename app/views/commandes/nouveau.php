<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $erreur */
/** @var string $id_client */
/** @var string $notes */
/** @var string $csp_nonce */
/** @var list<array{produit:string,quantite:string}> $lignes */
/** @var list<array{id:int,nom:string}> $clients */
/** @var list<array{id:int,nom:string,libelle_unite:string,prix_ariary:int}> $produits */
$edition = isset($edition) && $edition;
$id_commande = isset($id_commande) ? $id_commande : 0;
$reference = isset($reference) ? $reference : '';
$titre = $edition ? 'Modifier une commande' : 'Nouvelle commande';
$actionFormulaire = $edition
    ? 'commandes/' . $id_commande . '/modifier'
    : 'commandes';
$urlAnnulation = $edition ? 'commandes/' . $id_commande : 'commandes';
require __DIR__ . '/../layout/entete.php';
?>
<h1><?= $edition ? 'Modifier la commande ' . htmlspecialchars($reference, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : 'Créer une commande' ?></h1>

<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

<form class="workspace-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($actionFormulaire, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <label for="id_client">Client *</label>
    <select id="id_client" name="id_client" required>
        <option value="">— Choisir —</option>
        <?php foreach ($clients as $client): ?>
            <option value="<?= $client['id'] ?>"<?= (string) $client['id'] === $id_client ? ' selected' : '' ?>><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>

    <fieldset>
        <legend>Lignes de commande</legend>
        <div id="lignes-commande">
        <?php foreach ($lignes as $i => $ligne): ?>
            <p class="ligne-commande">
                <select name="produit[]" aria-label="Produit <?= $i + 1 ?>">
                    <option value="">— Produit —</option>
                    <?php foreach ($produits as $produit): ?>
                        <option value="<?= $produit['id'] ?>"<?= (string) $produit['id'] === $ligne['produit'] ? ' selected' : '' ?>>
                            <?= htmlspecialchars($produit['nom'] . ' (' . $produit['libelle_unite'] . ') — ' . number_format($produit['prix_ariary'], 0, ',', ' ') . ' Ar', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input name="quantite[]" type="number" min="1" max="1000" placeholder="Quantité" aria-label="Quantité <?= $i + 1 ?>" value="<?= htmlspecialchars($ligne['quantite'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </p>
        <?php endforeach; ?>
        </div>
        <button type="button" id="ajouter-ligne" hidden>+ Ajouter une ligne</button>
        <noscript>Active JavaScript pour ajouter plusieurs lignes.</noscript>
    </fieldset>

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" maxlength="1000"><?= htmlspecialchars($notes, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

    <input type="hidden" name="lignes_fin" value="oui">
    <button type="submit"><?= $edition ? 'Enregistrer les modifications' : 'Créer la commande' ?></button>
</form>

<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($urlAnnulation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Annuler</a></p>
<script nonce="<?= htmlspecialchars($csp_nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>assets/js/commande.js" defer></script>
<?php require __DIR__ . '/../layout/pied.php'; ?>
