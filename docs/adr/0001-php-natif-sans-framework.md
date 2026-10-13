# 0001 — PHP natif, sans framework ni Composer

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

Spawnly est un projet de TP qui tourne sur WAMP. Les règles du dépôt (`AGENTS.md`) imposent KISS et interdisent toute dépendance sans accord. Le site a une quinzaine de routes et cinq tables.

## Décision

Pas de framework (Laravel, Symfony…) ni de Composer. Le socle tient en quelques fichiers lisibles en entier :

- un routeur de 50 lignes (`src/Router.php`) ;
- un autoloader PSR-4 simplifié dans `src/bootstrap.php` ;
- des fonctions utilitaires typées (`src/helpers.php`), dont `json()` et `redirect()` en `never`.

## Conséquences

- ✅ Tout le code exécuté est visible et compris : rien de « magique », installation réduite à WAMP.
- ✅ Aucun `vendor/` à maintenir ni à mettre à jour.
- ⚠️ Les briques qu'un framework fournit (CSRF, migrations, journal, tests) sont écrites à la main : elles restent volontairement minimales.
- ⚠️ Si le projet grossissait nettement (dizaines de routes, plusieurs développeurs), cette décision serait à revoir.
