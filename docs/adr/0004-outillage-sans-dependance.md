# 0004 — Tests, lint et couverture sans dépendance

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

La feuille de route propose PHPUnit, PHPStan et PHP_CodeSniffer via Composer, « sous accord tuteur ». Ces outils supposent Composer et un dossier `vendor/`, contraires à la règle « aucune dépendance sans accord » et à [0001](0001-php-natif-sans-framework.md).

## Décision

- **Tests** : un lanceur en PHP pur (`tests/run.php`). Chaque fichier `tests/*Test.php` renvoie un tableau « description → fonction ». Les tests tournent sur une base dédiée (`game_hosting_test`), vidée avant chaque test, et contre le serveur PHP intégré lancé avec `APP_ENV=test`.
- **Lint** : `php -l` sur tous les fichiers (`bin/lint.php`).
- **Couverture** : Xdebug, déjà fourni par WAMP (`bin\coverage.bat`), seuil de 60 % sur `src/`.
- **Intégration continue** : GitHub Actions avec le PHP et le MySQL de l'image Ubuntu, sans action tierce autre que `checkout`.

## Conséquences

- ✅ Rien à installer : `bin\test.bat` suffit sur un WAMP neuf.
- ✅ Les tests d'intégration passent par HTTP, comme un vrai navigateur (cookies, CSRF, redirections).
- ⚠️ Pas d'analyse statique (types, code mort) ni de vérification de style PSR-12 : la relecture reste nécessaire.
- ⚠️ Les assertions se limitent à `assertSame` et `assertTrue` : suffisant aujourd'hui, à enrichir si besoin.
