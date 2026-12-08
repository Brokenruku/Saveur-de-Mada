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
