# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Brokenruku |
| ETU 1 (numéro étudiant du membre 1) | 4064 |
| Membre 2 (user git) | DahKoul |
| ETU 2 (numéro étudiant du membre 2) | 4078 |
| Contexte choisi (gargote, papeterie, autre) | Epices |
| Nom du projet | Saveur de Mada |
| Adresse du dépôt Git | https://github.com/Brokenruku/Saveur-de-Mada |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Droits sur ses commandes, suppression définitive, certains filtres, tests et rendu. Base créée par migrations, pas par `schema.sql`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 10/12/2026 |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | En cours | … |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 10/12/2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 10/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 10/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 10/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 10/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 10/12/2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 10/12/2026 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes, pour limiter la durée d'utilisation.
- Jeton stocké en clair ou haché, avec la raison : Haché en base, pour ne pas exposer le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Simulé, fichier local dans `app/cache/reinitialisation/`, en développement seulement.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Expiration limite le temps d'utilisation.
Usage unique empêche de réutiliser le lien.
Nouvelle demande invalide l'ancien jeton.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 07/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Pas encore définie. Champ `email_verifie_le` présent, vérification pas encore activée.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 07/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Tentatives de connexion | Échecs enregistrés dans `tentatives_connexion` pour limiter les essais. Pas encore dans le journal d'audit. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 13/12/2026 | ETU1 |
| Enregistrement automatique à chaque changement de statut | [x] | 13/12/2026 | ETU1 |
| Affichage chronologique dans le détail d'une commande | [x] | 13/12/2026 | ETU1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 09/12/2026 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon | Acceptée, annulée | Gestionnaire, administrateur |
| Acceptée | Terminée, annulée | Gestionnaire, administrateur |
| Terminée ou annulée | Aucun | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé en test |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé en test |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message en test HTTP |
| Plusieurs demandes rapprochées | Limite appliquée | Limite par adresse et IP vérifiée |
| Accès au journal avec un compte non administrateur | Refus (403) | Pas encore fait : écran absent |
| Changement de statut non autorisé par un utilisateur | Refus | Refus 403 en test |

**Autres tests réalisés :** Ancienne session déconnectée après réinitialisation. Nouveau mot de passe testé.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/Brokenruku/Saveur-de-Mada/commit/bd245e7e6026e1b9ad9d11a141f5e63315a47409**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Copilot | Mot de passe oublié avec envoi simulé | Tests PHPUnit et parcours navigateur | Lien local, sans e-mail réel |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**



---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10/12/2026 | … | Mot de passe oublié, jeton et tests | Vérification e-mail, journal et historique | 1 test catalogue et 4 erreurs PHPStan |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Page de saisie, System de jeton, Message   |
| Membre 2 (ETU 2) |   lien de réinitialisation envoyé  |

---

## Bilan de la partie 1

**Points réussis :** Réinitialisation avec jeton, expiration et usage unique.

**Difficultés principales :** Sécuriser le lien et limiter les demandes.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Base garde le hash du jeton, lien contient le jeton original.

**Points à reprendre avec l'enseignant :** Envoi simulé en développement, remplacement par e-mail réel si nécessaire.
