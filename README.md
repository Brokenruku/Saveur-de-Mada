# Saveur de Mada

## Prérequis

- PHP 8.1 ou plus récent
- Composer 2
- Extensions PHP `PDO`, `pdo_sqlite` et `json`

## Installation après avoir cloné le dépôt

À exécuter depuis le dossier du projet :

```sh
composer install
```

Créer les fichiers de configuration locaux, ignorés par Git.

macOS / Linux / Git Bash :

```sh
cp .env.example .env
cp app/config/config_sample.php app/config/config.php
```

Windows PowerShell :

```powershell
Copy-Item .env.example .env
Copy-Item app/config/config_sample.php app/config/config.php
```

Créer les tables SQLite :

```sh
php runway migrate
```

## Comptes et rôles

L’inscription publique crée uniquement un compte **Utilisateur**. Pour le premier compte administrateur, créez un compte depuis le formulaire d’inscription, puis attribuez-lui le rôle dans le terminal :

```sh
php runway role:attribuer adresse@example.com admin
```

Les autres comptes sont promus depuis **Comptes** par un administrateur. Le dernier administrateur actif ne peut pas être désactivé ni rétrogradé.

| Rôle | Droits |
|---|---|
| Utilisateur | Consulter le catalogue, gérer les clients et les commandes, modifier son profil |
| Gestionnaire | Droits utilisateur, gérer le catalogue produits, changer le statut des commandes, consulter le tableau de bord |
| Administrateur | Tous les droits gestionnaire, gérer les rôles et activer/désactiver les comptes |

## Lancer le projet

```sh
composer start
```

Ouvrir <http://localhost:8000> sur navigateur

## Corbeille des clients et des produits

L'administrateur peut restaurer un client depuis la liste des clients ou le supprimer
définitivement après confirmation. La restauration ne modifie pas ses commandes ;
la suppression définitive est bloquée si des commandes existent. Aucune suppression
automatique. Ces actions sont enregistrées dans `journaux_audit` ; l'écran du journal
n'est pas encore disponible.

Les gestionnaires peuvent supprimer logiquement un produit après confirmation.
La même corbeille permet aux administrateurs de restaurer les produits ou de
confirmer leur suppression définitive. Cette dernière conserve toujours la ligne
et son nom pour l'historique des commandes, mais interdit toute restauration et
nouvelle commande. La restauration ne modifie pas les commandes ; l'état métier
`est_actif` est conservé. Les suppressions et restaurations de produits sont
journalisées. Appliquez la nouvelle migration avec `php runway migrate`.

## Mot de passe oublié (développement uniquement)

Après `php runway migrate`, le lien « Mot de passe oublié ? » crée un message simulé
dans `app/cache/reinitialisation/`. Aucun e-mail réel n'est envoyé : ouvrez le
fichier le plus récent et ajoutez son chemin à l'adresse locale de l'application.
Le lien expire après 30 minutes et ne fonctionne qu'une fois ; une nouvelle demande
invalide le précédent. Les demandes sont limitées par adresse et par IP.
Après changement de mot de passe, les sessions déjà connectées sont déconnectées.

Ces fichiers contiennent des liens confidentiels : protégez l'accès au dossier,
ne les partagez pas et supprimez-les après utilisation. Sous Windows, limitez les
autorisations du dossier au compte qui lance le serveur. Cette simulation est
désactivée hors de `APP_ENV=development` et ne convient pas à la production.
