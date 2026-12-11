<?php
/** @var string $base_url */
/** @var string $csrf_statut */
/** @var array{id:int,statut:string} $commande */
?>
<?php foreach (\App\Model\Commande::TRANSITIONS[$commande['statut']] ?? [] as $statutCible => $libelle): ?>
    <form class="workspace-status-action" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>commandes/<?= $commande['id'] ?>/statut">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf_statut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <button type="submit" name="statut" value="<?= htmlspecialchars($statutCible, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($libelle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
    </form>
<?php endforeach; ?>
