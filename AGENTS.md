# AGENTS.md

Règles pour tout agent IA (Claude, Codex, Copilot…) qui travaille sur ce dépôt.

## Principe directeur : KISS

Keep It Simple, Stupid. La solution la plus simple qui fonctionne est la bonne. Pas d'abstraction « au cas où ».

## Règles de base

1. **Pas de fonctions partout**
   - On n'extrait une fonction qu'à partir de la 3ᵉ répétition, ou si elle rend le code nettement plus clair.
   - Trois lignes lisibles valent mieux qu'une fonction appelée une seule fois.
   - Pas de couches, classes ou helpers génériques sans besoin réel.

2. **Pas de régression**
   - Ne jamais casser ce qui fonctionne.
   - Modifier uniquement ce qui est demandé, pas de refactoring opportuniste.
   - Vérifier que tout marche (page affichée, formulaires, requêtes SQL) avant de dire « terminé ».

3. **Pas de commentaires stupides**
   - Le code doit se comprendre sans commentaire.
   - Un commentaire explique le *pourquoi*, jamais le *quoi*.
   - Interdit : paraphraser le code (`// incrémente i`), laisser du code commenté.

4. **Un code lisible**
   - Noms explicites, pas d'abréviations obscures.
   - Peu d'imbrication : préférer le retour anticipé.
   - Respecter le style du code existant.

5. **Pas de nouvelle dépendance sans accord**
   - Aucune librairie, framework ou CDN ajouté sans validation préalable.

6. **Pas de code mort**
   - Aucun `var_dump`, `print_r`, `die`, `console.log` de debug laissé.
   - Pas de variables, fonctions, fichiers ou imports inutilisés.

7. **Pas d'erreurs avalées**
   - Jamais de `catch` vide ni d'opérateur `@` pour masquer une erreur.
   - Une erreur est soit traitée, soit affichée clairement.

8. **Sécurité**
   - Aucun identifiant ni mot de passe dans le code versionné : ils vont dans un fichier de config ignoré par git, avec un exemple versionné (ex. `config.example.php`).
   - Requêtes SQL uniquement via requêtes préparées (PDO), jamais de concaténation de variables.
   - Toute donnée affichée passe par `htmlspecialchars()`.

## Langue

- Code (variables, fonctions, fichiers, tables SQL) : anglais.
- Commits, documentation, textes du site : français.

## Commits

- Petits et ciblés : un commit = une modification cohérente.
- Format : `type: description courte` avec `feat`, `fix`, `refactor`, `style`, `docs`, `chore`.
  - Ex. `feat: ajoute le formulaire de contact`

## Stack & commandes

- **Stack** : WAMP (Windows, Apache, MySQL, PHP) via WampServer.
- **Versions** : PHP 8.3.28, MySQL 8.4.7, Apache 2.4.65.
- **Lancer le site** : démarrer WampServer (icône verte), puis ouvrir http://localhost/cfai/. Le dossier `C:\wamp64\www\cfai` est un lien vers `public/`.
- **Base de données** : migrations versionnées dans `database/migrations/` (une section `-- migrate:up` et une `-- migrate:down` par fichier), démo dans `database/seed.sql`. Commandes : `bin\migrate.bat` (applique les migrations en attente), `bin\migrate.bat seed`, `bin\migrate.bat rollback`, `bin\migrate.bat fresh` (destructif). Tout changement de schéma passe par une nouvelle migration, jamais par la modification d'une migration déjà appliquée.
- **Config** : copier `config/config.example.php` en `config/config.php` (ignoré par git).
- **E-mails** : Mailjet (offre gratuite) via son API HTTP, avec curl, dans `src/Mailer.php`. Clés dans `config/config.php`. Sans clé, aucun mail n'est envoyé et une ligne est écrite dans `logs/app-AAAA-MM-JJ.log`.
- **Journal** : `App\Logger` écrit dans `logs/` (un fichier par jour, ignoré par git).
- **Tests** : `bin\test.bat` (base `game_hosting_test`, serveur PHP intégré), `bin\coverage.bat` (couverture, seuil 60 %), `bin\lint.bat` (`php -l` sur tout le projet). Tout correctif ou nouvelle fonction est accompagné d'un test.

## Structure

- `public/` : seul dossier exposé (`index.php`, `.htaccess`, `assets/`).
- `routes/web.php` : pages HTML. `routes/api.php` : API JSON sous `/api`.
- `src/` : `Router`, `Database`, `Auth`, `Mailer`, `Logger`, `Migrator`, `Controllers/`, `Models/`.
- `tests/` : `run.php` (lanceur), `helpers.php` (assertions, client HTTP de test), `*Test.php`.
- `views/` : templates PHP. `layout.php` pour la mise en page commune.
- `public/assets/js/app.js` : formulaires, API, thème, onglets, apparition au défilement. `home.js` : animations de l'accueil (console, compteurs, rue de maisons).
- Front : Tailwind CSS v4 généré à l'avance (`resources/app.css` → `public/assets/css/app.css`, versionné) par `bin\css.bat` avec l'exécutable autonome `bin\tailwindcss.exe` (non versionné) ; relancer `bin\css.bat` après tout ajout de classe. Aucun style en ligne (CSP).
- Thèmes : sombre et clair (variables CSS + `data-theme` sur `<html>`, choix mémorisé dans `localStorage`) inspirés de pterodactyl.io (Mona Sans, JetBrains Mono pour les données, icônes Material Symbols via la classe `.icon`). Couleurs et composants (`.btn`, `.card`, `.input`, `.status-dot`…) définis dans `resources/app.css`.
