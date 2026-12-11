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

## Lancer le projet

```sh
composer start
```

Ouvrir <http://localhost:8000> sur navigateur
<<<<<<< Updated upstream
=======

## Corbeille des clients

L'administrateur peut restaurer un client depuis la liste des clients ou le supprimer
définitivement après confirmation. La restauration ne modifie pas ses commandes ;
la suppression définitive est bloquée si des commandes existent. Aucune suppression
automatique. Ces actions sont enregistrées dans `journaux_audit` ; l'écran du journal
n'est pas encore disponible.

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
>>>>>>> Stashed changes
