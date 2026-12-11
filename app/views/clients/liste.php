<?php
/** @var string $base_url */
/** @var bool $peut_gerer */
/** @var int $page */
/** @var int $total_pages */
/** @var int $total_clients */
/** @var string $recherche */
/** @var string $filtre_email */
/** @var string $filtre_telephone */
/** @var string $tri */
/** @var list<array{id:int,nom:string,email:?string,telephone:?string}> $clients */
$titre = 'Clients';
$parametresPagination = [];
if ($recherche !== '') {
    $parametresPagination[] = 'q=' . rawurlencode($recherche);
}
if ($filtre_email !== 'tous') {
    $parametresPagination[] = 'email=' . rawurlencode($filtre_email);
}
if ($filtre_telephone !== 'tous') {
    $parametresPagination[] = 'telephone=' . rawurlencode($filtre_telephone);
}
if ($tri !== 'nom_asc') {
    $parametresPagination[] = 'tri=' . rawurlencode($tri);
}
$suffixePagination = $parametresPagination === [] ? '' : '&amp;' . implode('&amp;', $parametresPagination);
require __DIR__ . '/../layout/entete.php';
?>
<h1>Clients</h1>
<?php if ($peut_gerer): ?>
    <p class="workspace-actions">
        <a class="workspace-action" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/nouveau">
            Ajouter un client
        </a>
        <?php if ($peut_voir_corbeille ?? false): ?>
            <a class="workspace-outline" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/corbeille">Corbeille</a>
        <?php endif; ?>
    </p>
<?php endif; ?>
<form class="workspace-filters" method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">
    <div>
    <label for="q">Rechercher</label>
    <input
        type="search"
        id="q"
        name="q"
        value="<?= htmlspecialchars($recherche, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
    >
    </div>
    <div>
    <label for="email">E-mail</label>
    <select id="email" name="email">
        <option value="tous"<?= $filtre_email === 'tous' ? ' selected' : '' ?>>Tous</option>
        <option value="avec"<?= $filtre_email === 'avec' ? ' selected' : '' ?>>Avec e-mail</option>
        <option value="sans"<?= $filtre_email === 'sans' ? ' selected' : '' ?>>Sans e-mail</option>
    </select>
    </div>
    <div>
    <label for="telephone">Téléphone</label>
    <select id="telephone" name="telephone">
        <option value="tous"<?= $filtre_telephone === 'tous' ? ' selected' : '' ?>>Tous</option>
        <option value="avec"<?= $filtre_telephone === 'avec' ? ' selected' : '' ?>>Avec téléphone</option>
        <option value="sans"<?= $filtre_telephone === 'sans' ? ' selected' : '' ?>>Sans téléphone</option>
    </select>
    </div>
    <div>
    <label for="tri">Trier par</label>
    <select id="tri" name="tri">
        <option value="nom_asc"<?= $tri === 'nom_asc' ? ' selected' : '' ?>>Nom (A à Z)</option>
        <option value="nom_desc"<?= $tri === 'nom_desc' ? ' selected' : '' ?>>Nom (Z à A)</option>
        <option value="date_desc"<?= $tri === 'date_desc' ? ' selected' : '' ?>>Plus récents</option>
        <option value="date_asc"<?= $tri === 'date_asc' ? ' selected' : '' ?>>Plus anciens</option>
    </select>
    </div>
    <button type="submit">Appliquer</button>
    <?php if ($recherche !== '' || $filtre_email !== 'tous' || $filtre_telephone !== 'tous' || $tri !== 'nom_asc'): ?>
        <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients">Effacer les filtres</a>
    <?php endif; ?>
</form>
<p><?= $total_clients ?> client<?= $total_clients > 1 ? 's' : '' ?></p>
<?php if ($clients === []): ?>
    <p>Aucun client ne correspond à ces critères.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Liste des clients" tabindex="0"><table>
        <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $client): ?>
            <tr>
                <td><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients/<?= $client['id'] ?>"><?= htmlspecialchars($client['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                <td><?= htmlspecialchars($client['email'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($client['telephone'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php if ($total_pages > 1): ?>
    <nav aria-label="Pagination des clients">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients?page=<?= $page - 1 ?><?= $suffixePagination ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?>
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>clients?page=<?= $page + 1 ?><?= $suffixePagination ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">Retour à mon espace</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
