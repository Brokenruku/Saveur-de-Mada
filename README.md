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

Dans **Mon espace**, les préférences permettent de choisir le français ou le malgache
et d'activer ou désactiver les notifications. Le choix est lié au compte et conservé
après reconnexion, y compris sur un autre navigateur. Seuls les libellés principaux
de navigation, profil, commandes et catalogue sont traduits ; les données et certains
messages restent en français. Le réglage des notifications est enregistré mais aucun
envoi de notification n'est mis en place.

Exécutez `php runway migrate` pour créer `preferences_utilisateur` et recopier les
valeurs existantes, sans modifier les anciennes colonnes ; elles ne servent plus aux
préférences de l'application. Les nouveaux comptes et les sessions anciennes sans
préférences utilisent par défaut le français et les notifications activées. Une langue
historique non prise en charge est conservée en base mais affichée en français jusqu'à
son remplacement par l'utilisateur. Cette migration métier est prévue pour SQLite.

| Rôle | Droits |
|---|---|
| Utilisateur | Consulter le catalogue, gérer les clients et les commandes, modifier son profil |
| Gestionnaire | Droits utilisateur, gérer le catalogue produits, changer le statut des commandes, consulter le tableau de bord |
| Administrateur | Tous les droits gestionnaire, gérer les rôles et activer/désactiver les comptes |

Les changements de rôle sont enregistrés dans `journaux_audit` avec l’ancien et le
nouveau rôle ainsi que l’acteur. Les attributions par commande CLI sont également
journalisées, avec un acteur nul puisqu’elles sont effectuées hors session utilisateur.
Les administrateurs peuvent consulter ces événements dans **/admin/journal**.
Le journal peut être filtré par action, utilisateur et dates. Il ne contient pas de
mots de passe, de condensats de mots de passe, de jetons ni de données de session ;
les détails sont limités aux anciens et nouveaux rôles.

## Lancer le projet

```sh
composer start
```

Ouvrir <http://localhost:8000> sur navigateur

## Alertes du tableau de bord

Le tableau de bord signale les produits actifs dont le stock est inférieur ou égal
à **5 unités**, ainsi que les commandes `draft` ou `confirmed` ouvertes depuis au
moins **7 jours** (selon leur date de commande). Ces seuils sont définis dans
`App\Model\Produit::SEUIL_STOCK_BAS` et `App\Model\Commande::DELAI_RETARD_JOURS`.
Les nombres d’alertes et les listes filtrées sont calculés par la base de données.
Les liens ouvrent le catalogue filtré sur le stock bas ou les commandes filtrées
sur le retard.

## Vérification de l’adresse e-mail

Après l’inscription, confirmez l’adresse avec le lien reçu avant de vous connecter.
Le formulaire de connexion et **Vérifier mon adresse e-mail** permettent de renvoyer
le lien. Les liens expirent après 24 heures et ne sont utilisables qu’une fois.

En développement, l’envoi est simulé : ouvrez le dernier fichier texte dans
`app/cache/verification-email/` et utilisez le lien qu’il contient. Ce dossier
contient des jetons confidentiels et ne doit pas être publié ni partagé.

En production, configurez le transport d’e-mail de PHP ainsi que `.env` :

```dotenv
APP_URL=https://votre-domaine.example
MAIL_FROM=no-reply@votre-domaine.example
```

`APP_URL` doit être l’URL publique HTTPS de l’application; `MAIL_FROM` doit être
une adresse autorisée par le serveur de messagerie. Exécutez `php runway migrate`
pour appliquer la migration. Les comptes déjà présents sont considérés comme
vérifiés afin de préserver leur accès.

Pour changer l’adresse dans **Mon espace**, saisissez la nouvelle adresse et le
mot de passe actuel. Le lien est envoyé à la nouvelle adresse; l’ancienne reste
active jusqu’à la confirmation. Si le lien n’arrive pas, saisissez à nouveau la
nouvelle adresse dans **Mon espace** pour en demander un autre.

## Corbeille des clients et des produits

L'administrateur peut restaurer un client depuis la liste des clients ou le supprimer
définitivement après confirmation. La restauration ne modifie pas ses commandes ;
la suppression définitive est bloquée si des commandes existent. Aucune suppression
automatique. Ces actions sont enregistrées dans `journaux_audit` ; l'écran du journal
est accessible aux administrateurs à `/admin/journal`.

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
