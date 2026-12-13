<?php
/** @var int $total_utilisateurs */
/** @var int $total_clients */
/** @var int $total_produits */
/** @var int $total_commandes */
/** @var int $alerte_stock_bas */
/** @var int $alerte_commandes_retard */
/** @var string $base_url */
/** @var string $periode */
/** @var string $date_debut */
/** @var string $date_fin */
/** @var string $libelle_periode */
/** @var string $erreur */
/** @var array{chiffre_affaires:int,nombre_commandes:int,panier_moyen:int}|null $indicateurs */
/** @var list<array{statut:string,libelle:string,total:int}> $commandes_par_statut */
/** @var list<array{date:string,libelle:string,chiffre_affaires:int}> $ventes_par_jour */
$titre = 'Tableau de bord';
$points = [];
$maximum = 0;
foreach ($ventes_par_jour as $vente) {
    $maximum = max($maximum, $vente['chiffre_affaires']);
}
$echelle = max(1, $maximum);
$pas = count($ventes_par_jour) > 1 ? 860 / (count($ventes_par_jour) - 1) : 0;
foreach ($ventes_par_jour as $index => $vente) {
    $x = 70 + $index * $pas;
    $y = 260 - ($vente['chiffre_affaires'] / $echelle * 220);
    $points[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
}
$pasEtiquette = max(1, (int) ceil(count($ventes_par_jour) / 6));
require __DIR__ . '/layout/entete.php';
?>
<h1>Tableau de bord</h1>
<form class="dashboard-filter workspace-filters" method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>tableau-de-bord">
    <div>
    <label for="periode">Période</label>
    <select id="periode" name="periode">
        <option value="7_jours"<?= $periode === '7_jours' ? ' selected' : '' ?>>7 derniers jours</option>
        <option value="30_jours"<?= $periode === '30_jours' ? ' selected' : '' ?>>30 derniers jours</option>
        <option value="mois_en_cours"<?= $periode === 'mois_en_cours' ? ' selected' : '' ?>>Mois en cours</option>
        <option value="12_mois"<?= $periode === '12_mois' ? ' selected' : '' ?>>12 derniers mois</option>
        <option value="personnalisee"<?= $periode === 'personnalisee' ? ' selected' : '' ?>>Période personnalisée</option>
    </select>
    </div>
    <div>
    <label for="date_debut">Du</label>
    <input id="date_debut" type="date" name="date_debut" value="<?= htmlspecialchars($date_debut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    </div>
    <div>
    <label for="date_fin">Au</label>
    <input id="date_fin" type="date" name="date_fin" value="<?= htmlspecialchars($date_fin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    </div>
    <button type="submit">Appliquer</button>
</form>
<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<section class="dashboard-alerts" aria-label="Alertes du tableau de bord">
    <h2>Alertes</h2>
    <?php if ($alerte_stock_bas === 0 && $alerte_commandes_retard === 0): ?>
        <p>Aucune alerte à signaler.</p>
    <?php else: ?>
        <ul>
            <?php if ($alerte_stock_bas > 0): ?>
                <li>
                    <span aria-hidden="true">⚠</span>
                    <strong>Stock bas :</strong>
                    <?= $alerte_stock_bas ?> produit(s) avec <?= \App\Model\Produit::SEUIL_STOCK_BAS ?> unités ou moins.
                    <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?stock_bas=1">Voir les produits concernés</a>
                </li>
            <?php endif; ?>
            <?php if ($alerte_commandes_retard > 0): ?>
                <li>
                    <span aria-hidden="true">⏰</span>
                    <strong>Commandes en retard :</strong>
                    <?= $alerte_commandes_retard ?> commande(s) ouverte(s) depuis au moins <?= \App\Model\Commande::DELAI_RETARD_JOURS ?> jours.
                    <a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes?retard=1">Voir les commandes concernées</a>
                </li>
            <?php endif; ?>
        </ul>
    <?php endif; ?>
</section>
<?php if ($indicateurs !== null): ?>
    <p>Données calculées selon la date de commande : <?= htmlspecialchars($libelle_periode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
    <section class="dashboard-indicators" aria-label="Indicateurs de la période">
        <article class="dashboard-card">
            <h2>Chiffre d’affaires</h2>
            <p><?= number_format($indicateurs['chiffre_affaires'], 0, ',', ' ') ?> Ar</p>
            <small>Commandes terminées</small>
        </article>
        <article class="dashboard-card">
            <h2>Commandes terminées</h2>
            <p><?= $indicateurs['nombre_commandes'] ?></p>
            <small>Sur la période</small>
        </article>
        <article class="dashboard-card">
            <h2>Panier moyen</h2>
            <p><?= number_format($indicateurs['panier_moyen'], 0, ',', ' ') ?> Ar</p>
            <small>Chiffre d’affaires ÷ commandes terminées</small>
        </article>
    </section>

    <section class="dashboard-chart" aria-labelledby="graphique-titre">
        <h2 id="graphique-titre">Chiffre d’affaires par jour</h2>
        <figure>
            <svg viewBox="0 0 960 330" role="img" aria-labelledby="graphique-titre graphique-description">
                <desc id="graphique-description">Chiffre d’affaires journalier des commandes terminées en ariary, du <?= htmlspecialchars($date_debut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> au <?= htmlspecialchars($date_fin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</desc>
                <?php for ($repere = 0; $repere <= 4; $repere++): ?>
                    <?php $yRepere = 260 - $repere * 55; ?>
                    <line x1="70" y1="<?= $yRepere ?>" x2="930" y2="<?= $yRepere ?>" stroke="#ded8cf" stroke-width="1"></line>
                    <text x="60" y="<?= $yRepere + 5 ?>" text-anchor="end"><?= number_format($maximum * $repere / 4, 0, ',', ' ') ?></text>
                <?php endfor; ?>
                <?php foreach ($ventes_par_jour as $index => $vente): ?>
                    <?php if ($index % $pasEtiquette === 0 || $index === count($ventes_par_jour) - 1): ?>
                        <?php $xEtiquette = 70 + $index * $pas; ?>
                        <text x="<?= number_format($xEtiquette, 2, '.', '') ?>" y="292" text-anchor="middle">
                            <?= htmlspecialchars($vente['libelle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </text>
                    <?php endif; ?>
                <?php endforeach; ?>
                <polyline
                    points="<?= htmlspecialchars(implode(' ', $points), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    fill="none"
                    stroke="#2e5a44"
                    stroke-width="3"
                    stroke-linejoin="round"
                    stroke-linecap="round"
                ></polyline>
            </svg>
            <figcaption>Chiffre d’affaires journalier en Ariary; les jours sans vente sont affichés à zéro.</figcaption>
        </figure>
    </section>

    <section aria-label="Commandes par statut pour la période">
        <h2>Commandes par statut</h2>
        <div class="table-scroll" role="region" aria-label="Commandes par statut" tabindex="0"><table>
            <thead><tr><th>Statut</th><th>Nombre</th></tr></thead>
            <tbody>
            <?php foreach ($commandes_par_statut as $ligne): ?>
                <tr>
                    <td><?= htmlspecialchars($ligne['libelle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= $ligne['total'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
<section aria-label="Résumé de l’activité">
    <h2>Vue d’ensemble</h2>
    <ul>
        <li>Comptes actifs : <?= $total_utilisateurs ?></li>
        <li>Clients actifs : <?= $total_clients ?></li>
        <li>Produits actifs : <?= $total_produits ?></li>
        <li>Commandes enregistrées : <?= $total_commandes ?></li>
    </ul>
</section>
<?php require __DIR__ . '/layout/pied.php'; ?>
