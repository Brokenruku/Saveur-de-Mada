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
