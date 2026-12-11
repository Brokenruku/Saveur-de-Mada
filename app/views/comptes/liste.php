<?php
/** @var string $base_url */
/** @var string $csrf */
/** @var string $erreur */
/** @var string $message */
/** @var int $id_administrateur */
/** @var list<array{id:int,nom:string,email:string,role:string,est_actif:bool,cree_le:string}> $utilisateurs */
$titre = 'Gestion des comptes';
$libellesRoles = ['user' => 'Utilisateur', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'];
require __DIR__ . '/../layout/entete.php';
?>
<h1>Gestion des comptes</h1>
<p>Attribuez les rôles et activez ou désactivez les comptes. Au moins un administrateur doit rester actif.</p>
<?php if ($erreur !== ''): ?>
    <p role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php elseif ($message !== ''): ?>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($utilisateurs === []): ?>
    <p>Aucun compte trouvé.</p>
<?php else: ?>
    <div class="table-scroll" role="region" aria-label="Liste des comptes" tabindex="0"><table>
        <thead>
            <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th><th>Créé le</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($utilisateurs as $utilisateur): ?>
            <tr>
                <td><?= htmlspecialchars($utilisateur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($libellesRoles[$utilisateur['role']] ?? $utilisateur['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= $utilisateur['est_actif'] ? 'Actif' : 'Désactivé' ?></td>
                <td><?= htmlspecialchars($utilisateur['cree_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td>
                    <?php if ($utilisateur['id'] === $id_administrateur): ?>
                        Votre propre compte ne peut pas être modifié ici.
                    <?php else: ?>
                        <form class="workspace-account-form" method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>comptes/<?= $utilisateur['id'] ?>">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <label for="role-<?= $utilisateur['id'] ?>">Rôle</label>
                            <select id="role-<?= $utilisateur['id'] ?>" name="role" required>
                                <?php foreach ($libellesRoles as $code => $libelle): ?>
                                    <option value="<?= htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $utilisateur['role'] === $code ? ' selected' : '' ?>>
                                        <?= htmlspecialchars($libelle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="actif-<?= $utilisateur['id'] ?>">État du compte</label>
                            <select id="actif-<?= $utilisateur['id'] ?>" name="est_actif" required>
                                <option value="1"<?= $utilisateur['est_actif'] ? ' selected' : '' ?>>Actif</option>
                                <option value="0"<?= !$utilisateur['est_actif'] ? ' selected' : '' ?>>Désactivé</option>
                            </select>
                            <button type="submit">Enregistrer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>espace">Retour à mon espace</a></p>
<?php require __DIR__ . '/../layout/pied.php'; ?>
