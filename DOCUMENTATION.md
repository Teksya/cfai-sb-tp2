# Spawnly — Documentation technique

Spawnly est un site de **location de serveurs de jeux au mois** (Minecraft, Valheim, Rust, CS2, ARK, Palworld). Un visiteur parcourt le catalogue ; un utilisateur inscrit (e-mail vérifié) loue un serveur pour 1 à 12 mois, suit ses locations, les résilie et gère son profil (nom, mot de passe, double authentification par e-mail).

Ce document décrit comment le site est construit : stack, architecture, conventions, routes, API, base de données, sécurité, front-end et e-mails.

### Correspondance avec le plan du TP 2bis

| Plan demandé | Sections de ce document |
|---|---|
| 1. Présentation générale | Introduction ci-dessus, [§ 6 Routes HTML](#6-routes-html) (liste des pages) |
| 2. Stack technique | [§ 1 Stack et technologies](#1-stack-et-technologies) |
| 3. Arborescence | [§ 3 Arborescence](#3-arborescence) |
| 4. Points d'entrée et routage | [§ 4 Architecture](#4-architecture-et-cycle-dune-requête), [§ 5.1 Router](#51-router), [§ 6](#6-routes-html), [§ 7 API JSON](#7-api-json) |
| 5. Stockage des données | [§ 8 Base de données](#8-base-de-données) (MySQL, aucun fichier JSON de données) |
| 6. Authentification, sessions et sécurité | [§ 9 Authentification](#9-authentification-et-parcours-utilisateur), [§ 14 Sécurité](#14-sécurité) |
| 7. Front-end | [§ 12 Vues](#12-vues-et-templates), [§ 13 Front-end](#13-front-end) |
| 8. Intégrations externes | [§ 1](#intégrations-externes) (tableau « Intégrations externes »), [§ 11 E-mails](#11-e-mails) |
| 9. Configuration | [§ 2 Installation](#2-installation-et-lancement), tableau « [Référence de la configuration](#référence-de-la-configuration) » |
| 10. Limites connues et risques | [§ 16 Limites connues](#16-limites-connues) (avec les points forts) |

---

## Sommaire

1. [Stack et technologies](#1-stack-et-technologies)
2. [Installation et lancement](#2-installation-et-lancement)
3. [Arborescence](#3-arborescence)
4. [Architecture et cycle d'une requête](#4-architecture-et-cycle-dune-requête)
5. [Noyau applicatif (`src/`)](#5-noyau-applicatif-src)
6. [Routes HTML](#6-routes-html)
7. [API JSON](#7-api-json)
8. [Base de données](#8-base-de-données)
9. [Authentification et parcours utilisateur](#9-authentification-et-parcours-utilisateur)
10. [Locations et stock](#10-locations-et-stock)
11. [E-mails](#11-e-mails)
12. [Vues et templates](#12-vues-et-templates)
13. [Front-end](#13-front-end)
14. [Sécurité](#14-sécurité)
15. [Normes de code](#15-normes-de-code)
16. [Limites connues](#16-limites-connues)

---

## 1. Stack et technologies

| Couche | Technologie | Détail |
|---|---|---|
| Serveur | **WAMP** via WampServer | Windows, Apache 2.4.65, MySQL 8.4.7, PHP 8.3.28 |
| Back-end | **PHP 8.3 natif** | Aucun framework, aucun Composer. Autoloader maison, `declare(strict_types=1)` dans `src/`, `routes/`, `public/`, `bin/` et `tests/` |
| Base de données | **MySQL 8.4** | Accès via **PDO** uniquement, requêtes préparées, `utf8mb4` |
| Réécriture d'URL | Apache `mod_rewrite` | `public/.htaccess` envoie tout vers `index.php` |
| Sessions | Sessions PHP natives | Cookie `HttpOnly` + `SameSite=Lax` |
| E-mails | **Mailjet** API HTTP v3.1 | Appel direct avec **cURL**, pas de SDK |
| CSS | **Tailwind CSS v4.3.3** (CSS généré à l'avance) | Source `resources/app.css`, fichier servi `public/assets/css/app.css`, généré par l'exécutable autonome Tailwind (`bin\css.bat`) |
| Polices | Google Fonts | **Mona Sans** (texte), **JetBrains Mono** (données), **Material Symbols Outlined** (icônes) |
| JavaScript | **Vanilla JS** (ES2020+) | Pas de framework, pas de bundler. `fetch`, `IntersectionObserver`, Canvas 2D |
| Thèmes | Variables CSS + `data-theme` | Sombre / clair, mémorisé dans `localStorage` |

Il n'y a **aucune dépendance installée** (pas de `composer.json`, pas de `package.json`). Les seules ressources externes sont Google Fonts côté navigateur et l'API Mailjet côté serveur. L'exécutable Tailwind ne sert qu'à regénérer le CSS sur le poste de développement ; il n'est pas versionné ([ADR 0009](docs/adr/0009-css-tailwind-genere.md)).

### Intégrations externes

| Service | Côté | Usage | Si le service est absent |
|---|---|---|---|
| **Mailjet** (API HTTP v3.1) | Serveur (`src/Mailer.php`) | Codes de vérification, bienvenue, location, résiliation | Sans clé : contenu écrit dans `logs/` ; en cas d'échec : erreur journalisée, l'action continue ([§ 11](#11-e-mails)) |
| **Google Fonts** | Navigateur (`views/layout.php`) | Polices Mona Sans, JetBrains Mono, icônes Material Symbols | Polices système, icônes affichées en texte |
| **GitHub Actions** | Dépôt (`.github/workflows/tests.yml`) | Lint et tests à chaque `push` et pull request | Aucun effet sur le site |

Aucun service de paiement n'est intégré : la location est confirmée sans transaction ([§ 10](#10-locations-et-stock)).

---

## 2. Installation et lancement

1. **Démarrer WampServer** (icône verte).
2. **Lien du site** : `C:\wamp64\www\cfai` est un lien vers le dossier `public/` du dépôt. Le site est servi sur **http://localhost/cfai/**.
3. **Configuration** : copier `config/config.example.php` en `config/config.php` (fichier ignoré par git) et renseigner :

   ```php
   return [
       'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'game_hosting', 'user' => 'root', 'password' => ''],
       'app_url' => 'http://localhost/cfai',      // utilisé dans les liens des e-mails
       'mail' => [
           'api_key' => '',                       // clé publique Mailjet
           'api_secret' => '',                    // clé secrète Mailjet
           'from_email' => '',                    // expéditeur validé chez Mailjet
           'from_name' => 'Spawnly',
       ],
   ];
   ```

4. **Base de données** : crée la base si besoin, applique les migrations puis ajoute les offres de démonstration.

   ```bash
   bin\migrate.bat
   ```

   ```bash
   bin\migrate.bat seed
   ```

   Voir [§ 8.1 Migrations](#81-migrations) pour `rollback` et `fresh`.

5. **E-mails sans clé Mailjet** : si `api_key` est vide, aucun e-mail n'est envoyé ; le contenu (dont les codes de vérification) est écrit dans `logs/app-AAAA-MM-JJ.log`. C'est le moyen de récupérer les codes en local.

6. **Tests et lint** (sans dépendance, avec le PHP de WAMP) :

   ```bash
   bin\test.bat
   ```

   ```bash
   bin\lint.bat
   ```

   ```bash
   bin\coverage.bat
   ```

   Voir [§ 15.1 Tests et lint](#151-tests-et-lint).

7. **Base existante** : `bin\migrate.bat` n'applique que les migrations manquantes, sans perte de données. Une base créée avant le jalon J1 (tables MyISAM) est à recréer avec `bin\migrate.bat fresh`.

### Référence de la configuration

`config()` (`src/helpers.php`) charge `config/config.php` une seule fois par requête.

| Clé / constante | Défini dans | Rôle |
|---|---|---|
| `db.host`, `db.port`, `db.name`, `db.user`, `db.password` | `config/config.php` | Connexion PDO (`src/Database.php`, `src/Migrator.php`) |
| `app_url` | `config/config.php` | Base des liens absolus dans les e-mails |
| `mail.api_key`, `mail.api_secret` | `config/config.php` | Clés Mailjet ; `api_key` vide = aucun envoi |
| `mail.from_email`, `mail.from_name` | `config/config.php` | Expéditeur des e-mails |
| `APP_ENV=test` | Variable d'environnement (`tests/run.php`) | Fusionne `config/config.test.php` (base `game_hosting_test`, aucun e-mail) ; journal `logs/test-*.log` |
| `ROOT_PATH`, `BASE_PATH` | `src/bootstrap.php` | Racine du dépôt ; préfixe d'URL (`/cfai`) utilisé par `url()` |
| Fuseau `Europe/Paris` | `src/bootstrap.php` | Dates PHP ; MySQL est aligné par `src/Database.php` |
| Paramètres du cookie de session | `src/bootstrap.php` | `HttpOnly`, `SameSite=Lax`, `Secure` si HTTPS |

`config/config.php` est ignoré par git ; `config/config.example.php` en est le modèle versionné.

---

## 3. Arborescence

```
cfai-tp2-sb-site/
├── AGENTS.md / CLAUDE.md        Règles pour les agents IA (CLAUDE.md importe AGENTS.md)
├── README.md                    Présentation et installation rapide
├── DOCUMENTATION.md             Ce document
├── TODO_LIST.md                 Plan d'améliorations (P0/P1/P2, jalons)
├── PROMPTS.md                   Consignes données à l'agent IA (TP 2bis)
├── .gitignore                   config/config.php, .env, .vscode/, .idea/, logs/, bin/tailwindcss.exe
├── .github/workflows/tests.yml  Intégration continue : lint + tests à chaque push et pull request
├── bin/
│   ├── lint.php / lint.bat      php -l sur tous les fichiers PHP
│   ├── migrate.php / migrate.bat Migrations : up, rollback, seed, fresh
│   ├── test.bat                 Lance tests/run.php avec le PHP de WAMP
│   ├── coverage.bat             Tests + couverture de code (Xdebug)
│   └── css.bat                  Regénère public/assets/css/app.css avec bin/tailwindcss.exe (non versionné)
├── config/
│   ├── config.example.php       Modèle versionné
│   ├── config.php               Vraie config (ignorée par git)
│   └── config.test.php          Surcharges des tests (base game_hosting_test, pas d'e-mail)
├── database/
│   ├── migrations/              001_initial_schema, 002_add_query_indexes, 003_create_audit_logs…
│   └── seed.sql                 6 serveurs de démo (relançable sans doublon)
├── docs/
│   ├── adr/                     Décisions d'architecture (ADR), index dans adr/README.md
│   └── screenshots/             Captures du README
├── logs/                        Journal applicatif, un fichier par jour (ignoré par git)
├── public/                      ← SEUL dossier exposé par Apache
│   ├── .htaccess                Réécriture vers index.php
│   ├── index.php                Front controller
│   └── assets/
│       ├── css/app.css          CSS généré par Tailwind (ne pas modifier à la main)
│       └── js/
│           ├── app.js           Formulaires API, thème, onglets, copie, recherche, apparition
│           └── home.js          Animations de l'accueil (console, compteurs, rue isométrique)
├── resources/
│   └── app.css                  Source du CSS : Tailwind, thèmes, composants, animations
├── routes/
│   ├── web.php                  Pages HTML
│   └── api.php                  API JSON sous /api
├── src/
│   ├── bootstrap.php            Constantes, fuseau, autoload, helpers, session
│   ├── helpers.php              config(), e(), url(), price(), render(), view(), json(), requestBody(), csrfToken(), flash(), redirect()…
│   ├── Router.php               Routeur GET/POST avec paramètres {id}
│   ├── Database.php             Connexion PDO unique (lazy singleton)
│   ├── Auth.php                 Session utilisateur
│   ├── Mailer.php               Envoi Mailjet
│   ├── Logger.php               Journal dans logs/
│   ├── Migrator.php             Migrations et seed
│   ├── Controllers/
│   │   ├── PageController.php   Toutes les pages HTML
│   │   ├── AuthController.php   Inscription, connexion, codes, mot de passe oublié
│   │   ├── ProfileController.php Nom, mot de passe, 2FA
│   │   ├── ServerController.php Catalogue (API)
│   │   └── RentalController.php Locations (API)
│   └── Models/
│       ├── User.php
│       ├── Server.php
│       ├── Rental.php
│       ├── VerificationCode.php
│       ├── VerificationPurpose.php Enum : register, login, reset_password
│       ├── LoginAttempt.php     Échecs de connexion (anti force brute)
│       └── AuditLog.php         Journal des actions sensibles
├── tests/
│   ├── run.php                  Lanceur : base de test, serveur PHP intégré, résultats
│   ├── helpers.php              Assertions, création d'utilisateur, client HTTP de test
│   ├── coverage-request.php     Mesure de couverture côté serveur de test
│   └── *Test.php                Tests, regroupés par sujet
└── views/
    ├── layout.php               Gabarit commun (head, thème, header, footer, design system)
    ├── home.php
    ├── auth/                    index (connexion+inscription), verify, forgot-password, reset-password
    ├── servers/                 index (catalogue), show (détail + location)
    ├── rentals/                 index (liste), show (détail + résiliation)
    ├── profile/index.php
    ├── legal/                   notice (mentions légales), terms (CGU/CGV), privacy (confidentialité)
    ├── partials/                server-card, rental-status, account-nav
    ├── emails/                  code, welcome, rental, cancellation
    └── errors/                  404, 500
```

Namespaces : `App\` → `src/`, `App\Controllers\` → `src/Controllers/`, `App\Models\` → `src/Models/`.

---

## 4. Architecture et cycle d'une requête

Architecture **MVC minimaliste** avec un **front controller** unique.

```mermaid
sequenceDiagram
    participant B as Navigateur
    participant A as Apache (.htaccess)
    participant I as public/index.php
    participant R as Router
    participant C as Controller
    participant M as Model (PDO)
    participant V as Vue / json()

    B->>A: GET /cfai/servers/3
    A->>I: fichier inexistant → index.php
    I->>I: bootstrap.php (constantes, autoload, session)
    I->>R: charge routes/web.php + routes/api.php
    R->>R: dispatch(méthode, URI) → retire BASE_PATH → regex
    R->>C: new PageController()->server("3")
    C->>M: Server::find(3)
    M-->>C: tableau associatif
    C->>V: view('servers/show', [...])
    V-->>B: HTML (layout + contenu)
```

1. **Apache** : `public/.htaccess` redirige toute URL qui n'est ni un fichier ni un dossier existant vers `index.php` (les assets JS sont servis directement).
2. **`public/index.php`** :
   - charge `src/bootstrap.php` ;
   - installe le gestionnaire d'exceptions (journal + page 500 ; les avertissements PHP n'y passent pas, [§ 5.7](#57-logger-et-gestion-des-erreurs)) ;
   - envoie les en-têtes de sécurité, dont la CSP avec un nonce tiré à chaque requête ([§ 14](#14-sécurité)) ;
   - refuse tout `POST` sans jeton CSRF valide (**403**) ;
   - crée le `Router`, inclut `routes/web.php` puis `routes/api.php`, puis appelle `dispatch()`.
3. **`bootstrap.php`** :
   - `ROOT_PATH` = racine du dépôt ;
   - `BASE_PATH` = sous-dossier d'installation calculé depuis `SCRIPT_NAME` (`/cfai` en local, vide à la racine — le `\` renvoyé par `dirname()` sous Windows est corrigé) — le site fonctionne donc dans n'importe quel sous-dossier ;
   - fuseau `Europe/Paris` ;
   - autoloader PSR-4 simplifié (`App\Models\User` → `src/Models/User.php`) ;
   - inclusion de `helpers.php` ;
   - démarrage de la session : mode strict (un identifiant inventé est refusé), cookie `HttpOnly`, `SameSite=Lax`, `Secure` quand la requête arrive en HTTPS.
4. **Router** : trouve la première route qui correspond à la méthode et au chemin, instancie le contrôleur et appelle l'action avec les paramètres d'URL (chaînes).
5. **Contrôleur** : lit la session et le corps de la requête (`requestBody()`), appelle les modèles, puis termine par `view()` (HTML), `json()` (API) ou `redirect()`.

Deux familles de contrôleurs :

| Type | Contrôleurs | Sortie | Rôle |
|---|---|---|---|
| Pages | `PageController` | HTML via `view()` | Rendu serveur de toutes les pages, protections par `redirect('/login')` |
| API | `AuthController`, `ProfileController`, `ServerController`, `RentalController` | JSON via `json()` | Toutes les **écritures** (formulaires) et des lectures |

> Les pages sont rendues **côté serveur**. Les formulaires visent l'API (`action` + `method="post"`) : avec JavaScript, `app.js` les envoie en JSON et affiche la réponse sans recharger ; sans JavaScript, ils partent en POST classique et l'API répond par une redirection (voir [§ 7.1](#71-conventions)).

---

## 5. Noyau applicatif (`src/`)

### 5.1 `Router`

```php
$router->get('/servers/{id}', [PageController::class, 'server']);
$router->post('/api/rentals/{id}/cancel', [RentalController::class, 'cancel']);
```

- Deux méthodes d'enregistrement : `get()` et `post()`. Pas de PUT/DELETE/PATCH : toutes les écritures sont en **POST**.
- Un handler est un tableau `[Classe::class, 'méthode']`.
- Chaque `{param}` devient la regex `([^/]+)` ; les captures sont passées **dans l'ordre** à la méthode, sous forme de **chaînes** (les contrôleurs castent en `(int)`).
- Le chemin est normalisé : `BASE_PATH` retiré, query string ignorée, slash final supprimé (`/servers/` = `/servers`).
- **Première route qui correspond = gagnante.**
- **404** : si le chemin commence par `/api/` → JSON `{"error": "Route introuvable."}` ; sinon page `errors/404` avec code HTTP 404. Exception : un `POST` sans jeton CSRF valide reçoit 403 avant le routage, même vers une route inexistante.

### 5.2 `helpers.php` (fonctions globales)

| Fonction | Rôle |
|---|---|
| `config(): array` | Contenu de `config/config.php`, chargé une seule fois. Avec la variable d'environnement `APP_ENV=test`, fusionné avec `config/config.test.php` (base de test, aucun e-mail). |
| `e(mixed $value): string` | Échappement HTML : `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. **À utiliser pour toute donnée affichée.** |
| `url(string $path): string` | Préfixe avec `BASE_PATH` (`url('/servers')` → `/cfai/servers`). |
| `price(float\|string $amount): string` | Format monétaire français : `9,90 €` (espaces insécables). |
| `render(string $template, array $data): string` | `extract($data, EXTR_SKIP)` + `require views/{template}.php` dans un tampon de sortie, renvoie le HTML. |
| `view(string $template, array $data): void` | Rend le template puis l'injecte dans `layout.php` (`$title`, `$content`). `$data['title']` est obligatoire. Efface ensuite le message flash. |
| `json(array $data, int $status = 200): never` | Envoie le code HTTP, l'en-tête JSON UTF-8, le corps (`JSON_UNESCAPED_UNICODE`) puis **`exit`**. Pour un formulaire envoyé sans JavaScript, délègue à `formResponse()`. |
| `isFormRequest(): bool` | Vrai si la requête est un formulaire classique (`application/x-www-form-urlencoded`). |
| `requestBody(): array` | `$_POST` pour un formulaire classique, sinon `php://input` décodé en JSON ; `[]` si le corps n'est pas un objet valide. |
| `formResponse(array $data): never` | Réponse 303 : vers `redirect` s'il est présent, sinon retour à la page d'origine (chemin interne pris dans le `Referer`, `/` à défaut) avec le message `error` ou `message` gardé en session. |
| `csrfToken(): string` | Jeton CSRF de la session (64 caractères hexadécimaux), créé au premier appel. |
| `flash(string $form): array` | Message flash destiné à un formulaire (clé = chemin de l'API sans `/api`, ex. `/profile/password`), ou `[]`. |
| `redirect(string $path): never` | En-tête `Location` (avec `BASE_PATH`) puis `exit`. |

`json()` et `redirect()` sont typés **`never`** : ils servent de **retour anticipé**. C'est ce qui permet d'écrire des validations sans `else` :

```php
if ($months < 1 || $months > 12) {
    json(['error' => 'La durée doit être comprise entre 1 et 12 mois.'], 422);
}
// ici, $months est forcément valide
```

### 5.3 `Database`

- Connexion PDO **unique et paresseuse** (`Database::connection()`), créée au premier appel à partir de `config()`.
- Juste après la connexion : `SET time_zone` sur le décalage courant de PHP (`date('P')`, soit `+01:00` ou `+02:00` selon l'heure d'été). `NOW()` et les `TIMESTAMP` de MySQL suivent ainsi l'heure de Paris, quel que soit le fuseau du serveur MySQL.
- DSN `mysql:...;charset=utf8mb4`.
- Options :
  - `ERRMODE_EXCEPTION` : toute erreur SQL lève une exception (rien n'est avalé) ;
  - `FETCH_ASSOC` : les lignes sont des tableaux associatifs ;
  - `EMULATE_PREPARES => false` : vraies requêtes préparées côté MySQL.
- Conséquence dans le JSON : les colonnes `INT` sortent en **entiers**, les `DECIMAL` en **chaînes** (`"price_per_month": "9.90"`), les `BOOLEAN` en `0`/`1`.

### 5.4 `Auth`

Gestion de l'utilisateur connecté, stocké dans `$_SESSION['user'] = ['id', 'name', 'email']`.

| Méthode | Rôle |
|---|---|
| `login(array $user)` | `session_regenerate_id(true)` (anti-fixation de session) puis stocke id/nom/e-mail. |
| `logout()` | Vide la session et la détruit. |
| `user(): ?array` / `id(): ?int` / `check(): bool` | Lecture de l'utilisateur courant. |
| `requireUser(): array` | Renvoie l'utilisateur ou répond **401** `{"error": "Connexion requise."}` (utilisé par l'API). |

Les pages protégées utilisent `if (!Auth::check()) { redirect('/login'); }`.

### 5.5 Modèles

Classes `final` à **méthodes statiques** qui encapsulent le SQL et renvoient des tableaux associatifs (pas d'ORM, pas d'objets métier).

| Modèle | Méthodes |
|---|---|
| `User` | `find($id)`, `findByEmail($email)`, `create($name, $email, $hash)`, `markVerified($id)`, `updateName()`, `updatePassword()`, `setTwoFactor()` |
| `Server` | `all()`, `find($id)` — chaque serveur inclut une colonne calculée **`available`** (stock restant) |
| `Rental` | `endDate($start, $months)`, `create(...)` (renvoie `null` en rupture de stock), `forUser($userId)`, `find($id, $userId)`, `cancel($id)` — chaque location inclut les infos du serveur et une colonne calculée **`state`** |
| `VerificationCode` | `create($userId, $purpose)`, `sentRecently($userId, $purpose)`, `verify($userId, $purpose, $code)` — `$purpose` est une `VerificationPurpose` |
| `VerificationPurpose` | Enum `Register`, `Login`, `ResetPassword` (valeurs SQL `register`, `login`, `reset_password`) ; `mail()` donne le sujet et l'introduction de l'e-mail du code |
| `LoginAttempt` | `record($email, $ip)`, `clear($email)`, `secondsToWait($email, $ip)` — voir [§ 9.4](#94-connexion) |
| `AuditLog` | `record($userId, $action, $details)` — voir [§ 8](#8-base-de-données) |

`Server` et `Rental` définissent une constante `QUERY` (SELECT de base avec colonnes calculées) que leurs méthodes complètent par un `WHERE`. La date du jour y est passée par PHP (`date('Y-m-d')`, premier paramètre) plutôt que par `CURDATE()`, pour ne dépendre que du fuseau de PHP.

### 5.6 `Mailer`

Voir [§ 11 E-mails](#11-e-mails).

### 5.7 `Logger` et gestion des erreurs

- `Logger::error()` / `Logger::info()` écrivent une ligne datée dans `logs/app-AAAA-MM-JJ.log` (un fichier par jour ; `logs/test-…` pour les tests). Comme en PSR-3, chaque `{clé}` du message est remplacée par la valeur du contexte :

  ```php
  Logger::error("Échec d'envoi Mailjet à {to} (HTTP {status}) : {response}", ['to' => $email, 'status' => 502, 'response' => $body]);
  ```

- Toute exception non traitée arrive dans le gestionnaire de `public/index.php` : classe, message, fichier, ligne et trace vont au journal ; le visiteur reçoit la page `errors/500` (ou `{"error": "Une erreur interne est survenue. Réessayez dans quelques instants."}` pour l'API). Les tampons de sortie sont vidés pour qu'une vue à moitié rendue ne précède pas la page d'erreur.
- Les erreurs prévues (validation, introuvable, conflit) restent des retours anticipés `json([...], code)` : voir [ADR 0007](docs/adr/0007-erreurs-par-retour-anticipe.md).

### 5.8 `Migrator`

Applique et annule les migrations, ajoute la démo et vide la base (développement et tests) : voir [§ 8.1](#81-migrations).

---

## 6. Routes HTML

Déclarées dans `routes/web.php`, toutes gérées par `PageController`. Méthode **GET** uniquement.

| URL | Action | Vue | Accès | Comportement |
|---|---|---|---|---|
| `/` | `home` | `home` | Public | Accueil : statistiques (nb de jeux, datacenters, serveurs en stock, prix mini), bandeau défilant des jeux, 3 premiers serveurs, FAQ, animations |
| `/servers` | `servers` | `servers/index` | Public | Catalogue complet, recherche instantanée côté client |
| `/servers/{id}` | `server` | `servers/show` | Public | Détail technique + prix. Connecté et en stock : choix de durée (1–12 mois) et bouton « Louer ». 404 si inconnu |
| `/login` | `login` | `auth/index` (onglet connexion) | Visiteur | `?reset=1` affiche « Mot de passe modifié ». Connecté → `/rentals` |
| `/register` | `register` | `auth/index` (onglet inscription) | Visiteur | Même vue que `/login`, autre onglet. Connecté → `/rentals` |
| `/verify` | `verify` | `auth/verify` | Vérification en cours | Exige `$_SESSION['pending']` de type `register` ou `login`, sinon → `/login` |
| `/forgot-password` | `forgotPassword` | `auth/forgot-password` | Public | Saisie de l'e-mail |
| `/reset-password` | `resetPassword` | `auth/reset-password` | Réinitialisation en cours | Exige `pending` de type `reset_password`, sinon → `/forgot-password` |
| `/rentals` | `rentals` | `rentals/index` | Connecté | Tableau de bord : nb de locations actives, total dépensé, prochaine échéance, liste |
| `/rentals/{id}` | `rental` | `rentals/show` | Connecté + propriétaire | Adresse de connexion, progression, caractéristiques, résiliation. 404 si la location n'appartient pas à l'utilisateur |
| `/profile` | `profile` | `profile/index` | Connecté | Nom, mot de passe, double authentification |
| `/legal` | `legalNotice` | `legal/notice` | Public | Mentions légales : éditeur, hébergement (local), services tiers, propriété intellectuelle |
| `/terms` | `terms` | `legal/terms` | Public | Conditions générales d'utilisation et de vente (service simulé, durée, résiliation) |
| `/privacy` | `privacy` | `legal/privacy` | Public | Politique de confidentialité : traitements, destinataires, cookie, droits |

Non connecté sur une page protégée → redirection **302** vers `/login`.

---

## 7. API JSON

Déclarée dans `routes/api.php`. Préfixe **`/api`** (soit `http://localhost/cfai/api/...` en local).

### 7.1 Conventions

- **Requête** : corps JSON (`Content-Type: application/json`). Le front envoie aussi `Accept: application/json`.
- **Réponse** : un objet JSON, UTF-8, caractères non échappés.
- **Formulaire sans JavaScript** : une requête `application/x-www-form-urlencoded` est acceptée sur tous les POST. La réponse est alors une **redirection 303** :
  - vers `redirect` quand la réponse JSON en contient un ;
  - sinon vers la page d'origine (chemin interne lu dans le `Referer`, `/` à défaut), le message `error` ou `message` étant gardé en session et affiché une seule fois sous le formulaire concerné. Une session expirée (`401`) ramène ainsi sur la page, qui redirige vers `/login`.
- **Authentification** : par **cookie de session**. Les routes marquées « Connecté » répondent **401** sinon.
- **Jeton CSRF** : **tout `POST`** doit présenter le jeton de la session, dans l'en-tête `X-CSRF-Token` (ce que fait `app.js`, qui le lit dans `<meta name="csrf-token">`) ou dans un champ `csrf` du corps (formulaires sans JavaScript). Sinon : **403** `{"error": "Votre session a expiré. Rechargez la page puis réessayez."}`. Un client externe doit donc d'abord charger une page pour obtenir le cookie de session et le jeton.
- **Formes de réponse** :

  | Clé | Signification | Effet côté front (`app.js`) |
  |---|---|---|
  | `redirect` | Chemin relatif (sans `BASE_PATH`) vers lequel aller | `window.location.href = base + redirect` |
  | `message` | Message de succès | Affiché dans `[data-form-success]` |
  | `error` | Message d'erreur en français | Affiché dans `[data-form-error]` |
  | autre (`user`, `servers`, `rental`…) | Données | — |

- **Codes HTTP** :

  | Code | Usage |
  |---|---|
  | 200 | Succès |
  | 201 | Ressource créée (inscription, location) |
  | 400 | Aucune vérification / réinitialisation en cours dans la session |
  | 401 | Non connecté, ou identifiants incorrects |
  | 403 | Jeton CSRF absent ou invalide |
  | 404 | Ressource ou route introuvable |
  | 409 | Conflit : e-mail déjà utilisé, rupture de stock, location déjà inactive |
  | 422 | Données invalides (validation, code faux ou expiré, mot de passe incorrect) |
  | 429 | Trop de tentatives de connexion, ou nouveau code demandé moins d'une minute après le précédent |
  | 500 | Erreur interne (détail dans le journal, jamais dans la réponse) |

### 7.2 Endpoints

#### Session

| Méthode | URL | Accès | Corps | Succès |
|---|---|---|---|---|
| GET | `/api/me` | Public | — | `200 {"user": {"id", "name", "email"}}` ou `{"user": null}` |

#### Authentification — `AuthController`

| Méthode | URL | Corps | Succès | Erreurs |
|---|---|---|---|---|
| POST | `/api/auth/register` | `{name, email, password}` | `201 {"redirect": "/verify"}` + e-mail de code | `422` nom vide / e-mail invalide / mot de passe < 8 · `409` e-mail déjà utilisé |
| POST | `/api/auth/login` | `{email, password}` | `200 {"redirect": "/rentals"}` (connecté) ou `{"redirect": "/verify"}` (e-mail non vérifié ou 2FA active → code envoyé, sauf si un code du même usage date de moins d'une minute) | `401` e-mail ou mot de passe incorrect · `429` trop de tentatives (« Réessayez dans N minutes. ») |
| POST | `/api/auth/verify` | `{code}` | `200 {"redirect": "/rentals"}` — connecte l'utilisateur ; si inscription : marque l'e-mail vérifié + e-mail de bienvenue | `400` aucune vérification en cours · `422` code invalide ou expiré |
| POST | `/api/auth/resend` | `{}` | `200 {"message": "Un nouveau code vous a été envoyé."}` | `400` aucune vérification en cours · `429` moins d'une minute |
| POST | `/api/auth/forgot-password` | `{email}` | `200 {"redirect": "/reset-password"}` (**même réponse que le compte existe ou non** ; pas de nouveau code si le précédent date de moins d'une minute) | `422` e-mail invalide |
| POST | `/api/auth/reset-password` | `{code, password}` | `200 {"redirect": "/login?reset=1"}` — change le mot de passe et marque l'e-mail vérifié | `400` aucune réinitialisation en cours · `422` mot de passe < 8 ou code invalide |
| POST | `/api/auth/logout` | `{}` | `200 {"redirect": "/"}` | — |

L'e-mail est normalisé (`trim` + minuscules) avant toute recherche ou création.

#### Profil — `ProfileController` (connecté)

| Méthode | URL | Corps | Succès | Erreurs |
|---|---|---|---|---|
| POST | `/api/profile` | `{name}` | `200 {"message": "Profil mis à jour."}` — la session est rafraîchie | `401` · `422` nom vide |
| POST | `/api/profile/password` | `{current_password, password}` | `200 {"message": "Mot de passe modifié."}` | `401` · `422` mot de passe actuel incorrect ou nouveau < 8 |
| POST | `/api/profile/two-factor` | `{password, enabled}` (`"1"` active, `"0"` désactive) | `200 {"redirect": "/profile"}` | `401` · `422` mot de passe incorrect |

#### Serveurs — `ServerController` (public)

| Méthode | URL | Succès | Erreurs |
|---|---|---|---|
| GET | `/api/servers` | `200 {"servers": [Server, ...]}` triés par id | — |
| GET | `/api/servers/{id}` | `200 {"server": Server}` | `404` serveur introuvable |

Exemple réel (`GET /api/servers/1`) :

```json
{
  "server": {
    "id": 1, "name": "Minecraft Survie", "game": "Minecraft", "icon": "forest",
    "description": "Serveur Java compatible plugins et mods, …",
    "cpu": "2 vCPU Intel Xeon", "ram_gb": 4, "storage_gb": 40,
    "datacenter": "Paris", "port": 25565, "slots": 20,
    "price_per_month": "9.90", "stock": 10, "available": 10
  }
}
```

#### Locations — `RentalController` (connecté)

| Méthode | URL | Corps | Succès | Erreurs |
|---|---|---|---|---|
| GET | `/api/rentals` | — | `200 {"rentals": [Rental, ...]}` (plus récentes d'abord) | `401` |
| POST | `/api/rentals` | `{server_id, months}` (1 à 12) | `201 {"rental": {"id", "end_date", "total_price"}, "redirect": "/rentals"}` + e-mail de confirmation | `401` · `422` durée hors 1–12 · `404` serveur introuvable · `409` rupture de stock |
| GET | `/api/rentals/{id}` | — | `200 {"rental": Rental}` | `401` · `404` introuvable ou pas à l'utilisateur |
| POST | `/api/rentals/{id}/cancel` | `{}` | `200 {"redirect": "/rentals/{id}"}` + e-mail de résiliation | `401` · `404` · `409` location déjà inactive |

Un objet `Rental` contient toutes les colonnes de `rentals`, plus `server_name`, `game`, `icon`, `cpu`, `ram_gb`, `storage_gb`, `datacenter`, `port`, `slots` (jointure `servers`) et `state` (`active` | `expired` | `cancelled`).

### 7.3 Utilisation des endpoints par le front

| Endpoint | Utilisé par |
|---|---|
| Tous les POST sauf `auth/logout` | Formulaires `data-api-form` (JSON avec JavaScript, POST classique sinon), dont « Renvoyer » et « Louer ce serveur » |
| `POST /api/auth/logout` | Formulaire « Déconnexion » de l'en-tête, toujours en POST classique |
| `GET /api/me`, `GET /api/servers*`, `GET /api/rentals*` | **API publique** : non utilisée par les pages (rendues côté serveur), elle est conservée pour les clients externes (scripts, `curl`, Postman) et les tests. Son versionnement et sa pagination sont prévus au jalon J3 |

---

## 8. Base de données

Base **`game_hosting`**, `utf8mb4` / `utf8mb4_unicode_ci`, construite par les migrations de `database/migrations/`.

Toutes les tables sont créées en **InnoDB** explicitement (`ENGINE = InnoDB`) : le `my.ini` de WAMP crée les tables en MyISAM par défaut, moteur qui ignore les transactions, les verrous de ligne et les clés étrangères (dont `ON DELETE CASCADE`).

Les tests utilisent une seconde base, **`game_hosting_test`**, construite par les mêmes migrations puis vidée avant chaque test.

### 8.1 Migrations

Choix et limites : [ADR 0008](docs/adr/0008-migrations-sql-maison.md).

| Commande | Effet |
|---|---|
| `bin\migrate.bat` (ou `up`) | Crée la base si besoin, puis applique dans l'ordre les migrations absentes de la table `migrations` |
| `bin\migrate.bat seed` | Ajoute les 6 offres de démo (`INSERT IGNORE` à id fixes : relançable) |
| `bin\migrate.bat rollback` | Exécute la section `down` de la dernière migration appliquée (la plus haute par nom de fichier) et la retire de `migrations` |
| `bin\migrate.bat fresh` | ⚠️ **Supprime toutes les tables**, puis migre et ajoute la démo (poste de développement uniquement) |

Format d'une migration (`database/migrations/NNN_description.sql`) :

```sql
-- migrate:up
ALTER TABLE rentals ADD INDEX rentals_availability (server_id, status, end_date);

-- migrate:down
ALTER TABLE rentals DROP INDEX rentals_availability;
```

Règles :

- une migration appliquée n'est **jamais modifiée** : on en ajoute une nouvelle ;
- toute table est créée avec `ENGINE = InnoDB` ;
- chaque migration a une section `down` ; un test annule toutes les migrations puis les réapplique.

| Migration | Contenu |
|---|---|
| `001_initial_schema` | Schéma du jalon J1 (`CREATE TABLE IF NOT EXISTS` : sans effet sur une base existante) |
| `002_add_query_indexes` | Index du stock, des locations par utilisateur et des codes |
| `003_create_audit_logs` | Journal des actions sensibles |

### 8.2 Schéma

```mermaid
erDiagram
    users ||--o{ verification_codes : "a (ON DELETE CASCADE)"
    users ||--o{ rentals : "loue (ON DELETE RESTRICT par défaut)"
    servers ||--o{ rentals : "est loué (ON DELETE RESTRICT par défaut)"
    users |o--o{ audit_logs : "trace (ON DELETE SET NULL)"

    audit_logs {
        INT id PK
        INT user_id FK "NULL si le compte est supprimé"
        VARCHAR action
        VARCHAR details
        VARCHAR ip_address
        TIMESTAMP created_at
    }

    login_attempts {
        INT id PK
        CHAR email_hash "SHA-256 de l'e-mail saisi"
        VARCHAR ip_address
        TIMESTAMP created_at
    }

    users {
        INT id PK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password_hash
        DATETIME email_verified_at "NULL = non vérifié"
        BOOLEAN two_factor_enabled
        TIMESTAMP created_at
    }
    verification_codes {
        INT id PK
        INT user_id FK
        ENUM purpose "register | login | reset_password"
        VARCHAR code_hash
        TINYINT attempts
        DATETIME expires_at
        TIMESTAMP created_at
    }
    servers {
        INT id PK
        VARCHAR name
        VARCHAR game
        VARCHAR icon "nom d'icône Material Symbols"
        TEXT description
        VARCHAR cpu
        INT ram_gb
        INT storage_gb
        VARCHAR datacenter
        SMALLINT port
        SMALLINT slots
        DECIMAL price_per_month
        INT stock
    }
    rentals {
        INT id PK
        INT server_id FK
        INT user_id FK
        DATE start_date
        DATE end_date
        DECIMAL total_price
        ENUM status "active | cancelled"
        DATETIME cancelled_at
    }
```

### 8.3 Tables

- **`users`** : comptes. `email` unique (190 caractères pour tenir dans un index `utf8mb4`). `email_verified_at` reste `NULL` tant que le code d'inscription n'est pas validé.
- **`verification_codes`** : codes à 6 chiffres **hachés**, un seul code actif par couple (utilisateur, usage). Supprimés automatiquement avec l'utilisateur.
- **`servers`** : offres du catalogue. `stock` = nombre d'exemplaires louables en même temps. `icon` = nom d'icône Material Symbols (`forest`, `shield`, `build`…).
- **`rentals`** : locations. `status` ne connaît que `active` / `cancelled` ; l'état « terminée » est **calculé** à partir de `end_date`.
- **`login_attempts`** : échecs de connexion, sans lien avec `users` (une adresse inconnue est freinée comme une vraie). L'e-mail saisi est stocké sous forme d'**empreinte SHA-256** (longueur fixe, aucune adresse en clair). Index sur `(email_hash, created_at)` et `(ip_address, created_at)`. Les lignes d'un compte sont effacées dès que son mot de passe est correct (avant l'étape du code éventuel) ; les autres ne sont pas purgées.
- **`audit_logs`** : actions sensibles, avec l'IP et la date. Actions enregistrées : `password_changed`, `password_reset`, `two_factor_enabled`, `two_factor_disabled`, `rental_cancelled` (détail : « Location n° X »). Si le compte est supprimé, `user_id` passe à `NULL` : la trace reste, anonymisée.
- **`migrations`** : noms des migrations appliquées et date (gérée par `Migrator`).

### 8.4 Index

Vérifiés avec `EXPLAIN` sur les requêtes réelles :

| Index | Requête servie | Effet constaté |
|---|---|---|
| `rentals_availability (server_id, status, end_date)` | Sous-requête `available` de `Server::QUERY` | Index couvrant (`Using index`) |
| `rentals_user_start (user_id, start_date)` | `Rental::forUser()` triée par date | Plus de tri en mémoire (`filesort`) |
| `verification_codes_user_purpose (user_id, purpose)` | Recherche du code d'un utilisateur pour un usage | Accès direct par les deux colonnes |
| `login_attempts (email_hash, created_at)`, `(ip_address, created_at)` | Comptage des échecs de l'heure | — |
| `audit_logs_user_created (user_id, created_at)` | Historique d'un utilisateur | — |

MySQL supprime de lui-même l'index simple d'une clé étrangère quand un index composé commençant par la même colonne le remplace : la section `down` de la migration 002 le recrée avant de supprimer l'index composé.

### 8.5 Données de démo

6 serveurs : Minecraft Survie (Paris, 9,90 €), Valheim Viking (Francfort, 14,90 €), Rust Hardcore (Londres, 24,90 €), Counter-Strike 2 (Paris, 19,90 €), ARK Survival (Amsterdam, 29,90 €), Palworld Ranch (Francfort, 17,90 €). Aucun utilisateur n'est créé.

### 8.6 Colonnes calculées

**`servers.available`** (dans `Server::QUERY`) :

```sql
CAST(s.stock AS SIGNED) - (
    SELECT COUNT(*) FROM rentals r
    WHERE r.server_id = s.id AND r.status = 'active' AND r.end_date >= ?   -- date du jour passée par PHP
) AS available
```

Le `CAST ... AS SIGNED` évite une erreur MySQL de dépassement si le résultat devient négatif (soustraction sur une colonne `UNSIGNED`).

**`rentals.state`** (dans `Rental::QUERY`) :

| Condition | `state` |
|---|---|
| `status = 'cancelled'` | `cancelled` (Résiliée) |
| sinon `end_date >=` date du jour (PHP) | `active` (Active) |
| sinon | `expired` (Terminée) |

---

## 9. Authentification et parcours utilisateur

### 9.1 Données de session

| Clé | Contenu | Rôle |
|---|---|---|
| `$_SESSION['user']` | `{id, name, email}` | Utilisateur connecté |
| `$_SESSION['pending']` | `{user_id, purpose, email}` | Vérification par code en cours (`purpose` = `VerificationPurpose::Register`, `Login` ou `ResetPassword`) |
| `$_SESSION['csrf']` | Chaîne de 64 caractères | Jeton CSRF ([§ 7.1](#71-conventions)) |
| `$_SESSION['flash']` | `{form, error \| message}` | Message d'un formulaire envoyé sans JavaScript, affiché une fois |

### 9.2 Codes de vérification (`VerificationCode`)

- 6 chiffres générés par `random_int` (cryptographiquement sûr), complétés par des zéros.
- Stockés **hachés** avec `password_hash()` (bcrypt), jamais en clair. Argon2id n'apporterait rien ici : un code expire en 10 minutes.
- Expiration : **10 minutes**.
- **5 tentatives** maximum par code ; chaque échec incrémente `attempts`.
- Créer un code supprime l'ancien du même usage.
- Un code validé est supprimé (usage unique).
- **Anti-spam** : si un code du même usage a été créé il y a moins d'une minute, `startVerification()` n'en renvoie pas (l'ancien est toujours valide) et `/api/auth/resend` répond **429**.

### 9.3 Inscription

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant F as Front
    participant API
    participant DB
    participant Mail as Mailjet

    U->>F: Formulaire inscription
    F->>API: POST /api/auth/register
    API->>DB: INSERT users (email_verified_at = NULL)
    API->>DB: INSERT verification_codes (register)
    API->>Mail: e-mail « code »
    API-->>F: 201 {redirect: /verify}
    U->>F: Saisie du code
    F->>API: POST /api/auth/verify
    API->>DB: vérifie + supprime le code, marque l'e-mail vérifié
    API->>Mail: e-mail « bienvenue »
    API-->>F: {redirect: /rentals} (connecté)
```

### 9.4 Connexion

1. **Anti force brute** (`LoginAttempt`) : avant toute vérification, on compte les échecs de la dernière heure pour cet e-mail et pour l'IP (`REMOTE_ADDR`).
   - Seuils : **5 échecs** pour un compte, **20** pour une IP (tous comptes confondus).
   - Au seuil, attente de **1 minute** après le dernier échec, puis **doublée** à chaque nouvel échec (2, 4, 8… minutes), plafonnée à **1 heure**. Pendant l'attente, la tentative n'est même pas vérifiée : réponse **429** « Trop de tentatives de connexion. Réessayez dans N minutes. », y compris avec le bon mot de passe.
   - Les échecs sont comptés pour toute adresse saisie, inscrite ou non : le blocage ne révèle pas qui a un compte.
   - Un mot de passe correct efface les échecs du compte, avant l'étape du code éventuel.
   - Les durées sont calculées par MySQL (`TIMESTAMPDIFF` sur `NOW()`), une seule horloge.
2. `POST /api/auth/login` vérifie e-mail + mot de passe (`password_verify`). Échec → échec enregistré, 401 avec message générique.
   - Succès avec un ancien hachage (bcrypt) → le mot de passe est re-haché en **Argon2id** (`password_needs_rehash`), de façon transparente.
3. **E-mail non vérifié** → nouveau code `register`, redirection `/verify` (l'inscription reprend).
4. **2FA activée** → code `login` envoyé, redirection `/verify` (« Vérification en deux étapes »).
5. Sinon → `Auth::login()`, redirection `/rentals`.

### 9.5 Double authentification

Activée / désactivée depuis `/profile` via `POST /api/profile/two-factor`, avec **confirmation par mot de passe** ; chaque changement est inscrit dans `audit_logs`. Une fois activée, chaque connexion exige un code envoyé par e-mail.

### 9.6 Mots de passe

Hachés en **Argon2id** (`User::PASSWORD_ALGORITHM`), plus résistant que bcrypt au cassage par carte graphique. Les comptes créés avant restent valides : leur hachage bcrypt est converti à la connexion suivante.

### 9.7 Mot de passe oublié

1. `POST /api/auth/forgot-password` avec l'e-mail.
   - Compte existant : code `reset_password` envoyé.
   - Compte inexistant : on enregistre quand même un `pending` (avec `user_id = null`) et on renvoie **la même réponse** → impossible de savoir si une adresse est inscrite.
2. Page `/reset-password` : code + nouveau mot de passe → `POST /api/auth/reset-password`.
   - Avec `user_id = null`, la réponse est toujours « Code invalide ou expiré ».
   - Le bouton « Renvoyer » répond aussi « Un nouveau code vous a été envoyé » sans rien envoyer.
3. Succès : mot de passe changé, e-mail marqué vérifié (l'utilisateur a prouvé qu'il possède la boîte), redirection `/login?reset=1`.

### 9.8 Déconnexion

`POST /api/auth/logout` détruit la session et renvoie vers l'accueil (formulaire classique de l'en-tête, avec ou sans JavaScript).

---

## 10. Locations et stock

### Création (`POST /api/rentals`)

1. Utilisateur connecté obligatoire.
2. `months` entre 1 et 12.
3. Serveur existant (sinon 404).
4. `start_date` = aujourd'hui, `end_date` = `Rental::endDate(aujourd'hui, N)` : **même jour N mois plus tard**, ramené au **dernier jour du mois** quand ce jour n'existe pas (31 janvier + 1 mois = 28 ou 29 février ; 31 mars + 1 mois = 30 avril).
5. `total_price` = `price_per_month × months`, arrondi à 2 décimales.
6. `Rental::create()` dans une **transaction** :
   - `SELECT id FROM servers WHERE id = ? FOR UPDATE` verrouille la ligne du serveur ;
   - le stock disponible est relu (`available >= 1`), sinon annulation et **409** ;
   - insertion puis `COMMIT`.

   Deux demandes simultanées pour le dernier exemplaire passent donc l'une après l'autre : la seconde voit le stock à 0.
7. E-mail de confirmation (durée, dates, total), réponse 201.

Côté interface, le sélecteur de durée affiche le prix total de chaque option ; après succès, le front redirige vers `/rentals`.

### Stock

Une location **occupe une unité de stock** tant qu'elle est `active` et non échue. La résiliation ou l'échéance libère l'unité automatiquement (calcul à la volée, aucune tâche planifiée).

### Détail d'une location (`/rentals/{id}`)

Calculs faits dans la vue `rentals/show.php` :

- **Durée en mois** : différence entre début et fin, un reste de jours comptant pour un mois entier (31 janvier → 30 avril = 3 mois).
- **Jours restants** et **barre de progression** (% écoulé). Ces éléments et l'adresse ne s'affichent que pour une location active.
- **Adresse de connexion fictive** : `{datacenter}-{id}.spawnly.test:{port}` (ex. `paris-4.spawnly.test:25565`), avec bouton « Copier ».
- **Prix mensuel** affiché = `total_price / mois`.

### Résiliation (`POST /api/rentals/{id}/cancel`)

Confirmation navigateur (`data-confirm`), puis `status = 'cancelled'`, `cancelled_at = NOW()`, e-mail de résiliation. Seule une location à l'état `active` peut être résiliée (sinon 409). Une location résiliée ou terminée propose « Louer à nouveau ».

---

## 11. E-mails

### Envoi (`src/Mailer.php`)

```php
Mailer::send($toEmail, $toName, $subject, $template, $data);
```

1. Rend `views/emails/{template}.php` avec `render()` ; la variable `$appUrl` (depuis `config.app_url`) est ajoutée automatiquement pour construire des liens absolus.
2. **Sans `api_key`** : aucun envoi, une ligne lisible (HTML retiré) est écrite dans `logs/app-AAAA-MM-JJ.log` (niveau `INFO`).
3. **Avec clé** : `POST https://api.mailjet.com/v3.1/send` en cURL, authentification HTTP Basic (`api_key:api_secret`), timeout 10 s.
   - `CURLSSLOPT_NATIVE_CA` : WAMP n'ayant pas de bundle de certificats configuré, on utilise le magasin de certificats Windows.
4. **Échec** (réseau ou HTTP ≥ 400) : l'erreur est écrite dans le journal (niveau `ERROR`). L'action de l'utilisateur (inscription, location…) n'est **pas** bloquée par un échec d'envoi.

### Templates

HTML avec **styles en ligne** (seule méthode fiable dans les clients mail), largeur 560 px, logo texte « Spawn**ly** ».

| Template | Sujet | Déclencheur | Variables |
|---|---|---|---|
| `code` | « Confirmez votre adresse e-mail » / « Votre code de connexion » / « Réinitialisation de votre mot de passe » | Inscription, connexion 2FA, mot de passe oublié, renvoi | `name`, `intro`, `code` |
| `welcome` | « Bienvenue sur Spawnly » | Validation du code d'inscription | `name` |
| `rental` | « Confirmation de votre location » | Nouvelle location | `name`, `serverName`, `months`, `startDate`, `endDate`, `total` |
| `cancellation` | « Résiliation de votre location » | Résiliation | `name`, `serverName` |

Les sujets et introductions des codes sont donnés par `VerificationPurpose::mail()`.

---

## 12. Vues et templates

### Principe

- Templates **PHP purs** (pas de moteur de template), syntaxe alternative `<?php if (): ?> … <?php endif; ?>` et balises courtes `<?= ?>`.
- `view('dossier/nom', $data)` : rend la vue, puis l'injecte dans `layout.php`.
- Les variables de `$data` deviennent des variables locales (`extract`).
- **Partials** inclus avec `require ROOT_PATH . '/views/partials/...'` : ils partagent la portée de la vue appelante (variables attendues : `$server`, `$rental`, `$active`).
- **Formulaires** : chacun a une `action` vers l'API, `method="post"` et l'attribut `data-api-form`. Ses zones de message sont pré-remplies par le serveur avec `flash()` (cas sans JavaScript) :

  ```php
  <?php $flash = flash('/auth/forgot-password'); ?>
  <form data-api-form action="<?= e(url('/api/auth/forgot-password')) ?>" method="post">
      …
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
      …
      <p data-form-error class="<?= isset($flash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($flash['error'] ?? '') ?></p>
  </form>
  ```

  Chaque formulaire `POST` porte le champ caché `csrf`.

### Layout (`views/layout.php`)

- `<title>` : `{titre} · Spawnly`, favicon SVG en data URI.
- `<meta name="csrf-token">` : jeton CSRF lu par `app.js`.
- Script en ligne **avant le rendu**, autorisé par le nonce de la CSP (`<script nonce="<?= e(CSP_NONCE) ?>">`) : ajoute la classe `js` sur `<html>` et applique le thème (préférence `localStorage`, sinon `prefers-color-scheme`) → pas de flash de mauvais thème.
- Chargement des polices et du CSS généré `assets/css/app.css`, **design system** (voir § 13.2).
- `<body data-base="/cfai">` : expose `BASE_PATH` au JavaScript.
- **Header** collant (flou d'arrière-plan) : logo, lien Serveurs, bascule de thème, puis « Mon espace » + « Déconnexion » (petit formulaire POST) si connecté, sinon « Connexion » + « Inscription ».
- Règle CSS `html:not(.js) [data-js-only] { display: none; }` : les commandes qui n'ont de sens qu'avec JavaScript (bascule de thème, recherche du catalogue, bouton « Copier ») sont masquées sans lui.
- **Footer** : liens catalogue / FAQ, liens de compte selon la connexion, liste des datacenters, copyright avec l'année courante, liens vers les mentions légales, les CGU/CGV et la politique de confidentialité.
- `app.js` chargé en `defer` sur toutes les pages.

### Partials

| Partial | Variables | Rôle |
|---|---|---|
| `server-card.php` | `$server` | Carte du catalogue : icône, stock (« N en stock » / « Rupture de stock »), jeu, datacenter, specs, prix. Attribut `data-search` pour la recherche |
| `rental-status.php` | `$rental` | Pastille Active (vert) / Terminée (gris) / Résiliée (rouge) |
| `account-nav.php` | `$active` | Titre « Mon espace » + onglets Mes locations / Profil |

### Pages

| Vue | Contenu notable |
|---|---|
| `home.php` | Hero, fausse console serveur animée, compteurs, bandeau défilant des jeux (liste dupliquée, copie `aria-hidden`), section « Voisins bruyants » (canvas isométrique), 3 serveurs populaires, 4 arguments, 3 étapes, FAQ en `<details>`, appel à l'action. Charge `home.js` en module |
| `servers/index.php` | Titre, champ de recherche, grille de `server-card` |
| `servers/show.php` | Specs en grille `<dl>`, prix, stock, choix de durée + location (ou invitation à se connecter), liste « Inclus dans chaque offre » |
| `auth/index.php` | Colonne décorative (grille de points animée, halo), onglets Connexion / Inscription (`role="tablist"`, liens vers `/login` et `/register`), deux formulaires |
| `auth/verify.php` | Texte adapté à l'usage (`register` ou `login`), champ code (`inputmode="numeric"`, `autocomplete="one-time-code"`), renvoi |
| `auth/forgot-password.php` / `auth/reset-password.php` | Saisie e-mail ; puis code + nouveau mot de passe + renvoi |
| `rentals/index.php` | 3 indicateurs, tableau des locations ou état vide avec lien vers le catalogue |
| `rentals/show.php` | Voir § 10 |
| `profile/index.php` | Infos (nom modifiable, e-mail en lecture seule, date d'inscription), mot de passe, 2FA |
| `legal/notice.php`, `legal/terms.php`, `legal/privacy.php` | Pages légales liées depuis le pied de page ; la politique de confidentialité liste les traitements dans un tableau (`$treatments`) |
| `errors/404.php` / `errors/500.php` | Page introuvable / erreur interne (sans aucun détail technique) + retour à l'accueil |

---

## 13. Front-end

### 13.1 Tailwind CSS v4 (CSS généré)

- Le CSS est **généré à l'avance** par l'exécutable autonome Tailwind v4.3.3 (Windows, sans Node) et versionné dans `public/assets/css/app.css` (minifié, ≈ 30 Ko). Le site n'a besoin d'aucun outil pour fonctionner.
- **Regénérer** après tout ajout de classe dans `views/` ou `public/assets/js/`, ou toute modification de `resources/app.css` :

  ```bash
  bin\css.bat
  ```

  `bin\tailwindcss.exe` (≈ 110 Mo, ignoré par git) se télécharge depuis les releases officielles : `tailwindcss-windows-x64.exe` v4.3.3. `bin\css.bat --watch` regénère à chaque modification.
- Source `resources/app.css` : `@import "tailwindcss" source(none)` puis `@source` sur `views/` et `public/assets/js/` (seuls dossiers analysés), et :
  - `@custom-variant dark` / `light` : variantes basées sur `data-theme` (ex. `light:hidden`, `dark:hidden` pour l'icône de thème) ;
  - `@theme` : polices et couleurs mappées sur les variables CSS ;
  - `@layer components` : composants maison ;
  - variables de couleur des deux thèmes, `@keyframes`, règles `[data-reveal]` et `[data-js-only]`.
- Usage intensif des valeurs arbitraires (`animate-[fade-up_0.6s_ease-out]`, `[mask-image:...]`, `[image-rendering:pixelated]`) et des variantes `motion-reduce:`, `aria-selected:`, `group-hover:`, `max-sm:`.

### 13.2 Design system (inspiré de pterodactyl.io)

**Couleurs** — variables CSS sur `:root`, redéfinies pour `:root[data-theme="light"]` (dans `resources/app.css`) :

| Token | Sombre | Clair | Usage |
|---|---|---|---|
| `bg` | `#0a0a0a` | `#fafafa` | Fond de page |
| `surface` | `#111111` | `#ffffff` | Cartes |
| `raised` | `#191919` | `#f4f4f5` | Survol, éléments en relief |
| `line` / `line-strong` | `#222` / `#303030` | `#e5e5e5` / `#d4d4d4` | Bordures |
| `fg` / `muted` / `faint` | `#f5f5f5` / `#a3a3a3` / `#6b6b6b` | `#0a0a0a` / `#525252` / `#8a8a8a` | Texte principal / secondaire / discret |
| `accent` | `#3d7bfd` | `#2563eb` | Bleu de marque, boutons primaires |
| `ok` | `#34d399` | `#059669` | Succès, en stock, actif |
| `warn` | `#f5a524` | `#d97706` | Avertissement |
| `danger` | `#fb7185` | `#e11d48` | Erreur, rupture, résiliation |
| `violet` | `#a78bfa` | `#7c3aed` | Accent secondaire |

Utilisables en classes Tailwind : `bg-surface`, `text-muted`, `border-line`, `text-accent`, `bg-accent/15`…

**Composants** :

| Classe | Rendu |
|---|---|
| `.btn` | Bouton de base (hauteur 40 px, arrondi, transition) |
| `.btn-primary` | Fond accent, texte blanc |
| `.btn-ghost` | Bordure, fond au survol |
| `.btn-danger` | Bordure, texte rouge |
| `.card` | Bloc arrondi, bordure, fond `surface` |
| `.label` / `.input` | Libellé et champ de formulaire |
| `.link` | Lien souligné discret |
| `.status-dot` | Pastille lumineuse de la couleur du texte (`text-ok`, `text-danger`…) |
| `.icon` | Icône Material Symbols par ligature (`<span class="icon">search</span>`) |

`.icon` remplace volontairement la classe `.material-symbols-outlined` de Google : celle-ci n'étant pas dans un layer CSS, elle écraserait les utilitaires Tailwind (taille, `hidden`…).

**Typographie** : Mona Sans pour le texte, **JetBrains Mono** (`font-mono`) pour les données (prix, dates, ports, libellés techniques). Titres en deux temps : phrase principale + suite en `text-faint`.

**Animations CSS** (définies dans `resources/app.css`) : `marquee` (bandeau des jeux), `drift` (grille de points de la page d'auth), `fade-up` (apparitions), et `[data-reveal]` (apparition au défilement, uniquement si JS actif grâce à la classe `.js`). `marquee`, `drift` et `[data-reveal]` respectent `prefers-reduced-motion` ; `fade-up` ne le respecte pas encore (`views/home.php`, `views/auth/index.php`).

### 13.3 `app.js` (toutes les pages)

Script unique, piloté par des **attributs `data-*`** (pas de sélecteurs de classe) :

| Attribut | Comportement |
|---|---|
| `data-api-form` | Intercepte la soumission et envoie les champs (`FormData` → objet → JSON) en POST à l'`action` du formulaire, avec l'en-tête `X-CSRF-Token`. Gère `redirect`, `message` (vide ensuite les champs mot de passe) et `error`, ainsi que les erreurs réseau. Sans JavaScript, le formulaire part en POST classique |
| `data-confirm="…"` | Sur un formulaire `data-api-form` : demande une confirmation `window.confirm` avant l'envoi |
| `data-form-error` / `data-form-success` | Zones d'affichage des messages (masquées par `hidden`), à l'intérieur du formulaire |
| `data-auth-tab` / `data-auth-panel` | Onglets Connexion / Inscription : ce sont des liens (`/login`, `/register`) ; avec JavaScript, le clic bascule de panneau sans recharger et met à jour l'URL (`history.replaceState`) |
| `data-reveal` | Ajoute `is-visible` quand l'élément entre à l'écran (`IntersectionObserver`, seuil 10 %) |
| `data-theme-toggle` | Bascule sombre / clair, mémorise dans `localStorage` |
| `data-copy="texte"` / `data-copy-label` | Copie dans le presse-papiers, libellé → « Copié » |
| `data-js-only` | Élément masqué quand JavaScript est désactivé (règle CSS du layout) |
| `data-search-input` / `data-server-card` + `data-search` | Filtre instantané des cartes (nom, jeu, datacenter) |

« Renvoyer le code » et « Louer ce serveur » sont de simples formulaires `data-api-form` ; la déconnexion est un formulaire classique, sans JavaScript.

### 13.4 `home.js` (accueil uniquement, module ES)

Les animations du canvas et des compteurs sont désactivées ou figées si `prefers-reduced-motion: reduce`.

1. **Console serveur** (`[data-console]`) : les lignes de log s'écrivent caractère par caractère en boucle ; les valeurs `data-stat="min-max"` (CPU, joueurs) varient aléatoirement toutes les 1,5 s.
2. **Compteurs** (`[data-count]`) : animation de 0 à la valeur en 1,2 s (courbe ease-out cubique) au premier affichage.
3. **Rue isométrique en pixel art** (`[data-street]`) — illustration de l'isolation des ressources :
   - canvas 224 × 156 px agrandi en CSS avec `image-rendering: pixelated` ;
   - 3 maisons générées aléatoirement (taille, couleurs, fenêtres, buissons, cheminée) = 3 serveurs ;
   - projection isométrique maison et remplissage de polygones **ligne par ligne** (bords nets, sans anticrénelage) ;
   - palette **jour / nuit** selon le thème du site (étoiles et lune la nuit, soleil le jour) ;
   - une « fête » (fenêtres disco, silhouettes qui dansent, halo) passe de maison en maison toutes les 9 s, ou au clic sur une maison / sur son nom ;
   - sous le canvas, 3 jauges (`data-meter`) avec historique en mini-graphe : la maison en fête monte à son quota CPU (« au quota »), les autres passent par « en charge » ou restent « au repos » ;
   - boucle `requestAnimationFrame` **suspendue hors écran** (`IntersectionObserver`).

### 13.5 Accessibilité

- `lang="fr"`, `aria-label` sur les boutons-icônes et les zones de navigation, `role="tablist"` / `role="tab"` / `aria-selected` sur les onglets.
- Canvas avec `role="img"` et description textuelle.
- Copie du bandeau défilant en `aria-hidden` + `tabindex="-1"`.
- Champs avec `autocomplete` adaptés (`email`, `current-password`, `new-password`, `one-time-code`).
- Respect de `prefers-reduced-motion` (JS, et CSS sauf `fade-up`).

---

## 14. Sécurité

| Risque | Mesure |
|---|---|
| Injection SQL | **Requêtes préparées PDO** partout, préparation native (`EMULATE_PREPARES = false`). Aucune concaténation de variable dans le SQL |
| XSS | `e()` (`htmlspecialchars`) sur toute donnée affichée ; entiers forcés par `(int)` ; dans les e-mails aussi |
| Mots de passe | **Argon2id** (`password_hash`), anciens hachages bcrypt convertis à la connexion ; 8 caractères minimum (vérifié côté serveur) |
| Codes de vérification | Hachés, 10 min, 5 tentatives, usage unique, 1 envoi par minute |
| Fixation de session | `session_regenerate_id(true)` à chaque connexion ; `session.use_strict_mode` refuse un identifiant de session inventé |
| Vol de cookie | Cookie de session `HttpOnly`, `Secure` dès que le site est servi en HTTPS |
| CSRF | **Jeton CSRF** par session exigé sur tout `POST` (en-tête `X-CSRF-Token` ou champ `csrf`, comparé avec `hash_equals`), en plus du cookie `SameSite=Lax`. `Lax` plutôt que `Strict` : voir [ADR 0005](docs/adr/0005-cookie-samesite-lax.md) |
| XSS (défense en profondeur) | **CSP** : scripts limités au site et au script en ligne portant le nonce de la requête ; styles limités au site et à Google Fonts ; aucun `unsafe-inline` ni `unsafe-eval`. Aucune vue n'a d'attribut `style` (vérifié par un test) |
| Clickjacking | `X-Frame-Options: DENY` et `frame-ancestors 'none'` |
| En-têtes HTTP | `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (caméra, micro, géolocalisation, paiement désactivés), `Strict-Transport-Security` en HTTPS — voir [ADR 0006](docs/adr/0006-en-tetes-de-securite-en-php.md) |
| Force brute sur la connexion | 5 échecs par compte ou 20 par IP sur une heure, puis délai progressif (1 min doublée à chaque échec, max 1 h) — voir [§ 9.4](#94-connexion) |
| Survente | Stock vérifié et location insérée dans une transaction, ligne du serveur verrouillée (`FOR UPDATE`) |
| Redirection ouverte | Le retour des formulaires sans JavaScript ne reprend du `Referer` qu'un chemin interne simple (`/mot/mot`), sinon `/` |
| Énumération des comptes | Message générique à la connexion ; parcours « mot de passe oublié » identique que l'e-mail existe ou non |
| Accès aux données d'autrui | `Rental::find($id, $userId)` filtre toujours par propriétaire → 404 sinon |
| Actions sensibles | Mot de passe actuel exigé pour le changer et pour (dés)activer la 2FA ; confirmation avant résiliation |
| Secrets | `config/config.php` ignoré par git, modèle `config.example.php` versionné |
| Exposition des fichiers | Seul `public/` est servi par Apache ; `src/`, `views/`, `config/`, `database/` sont hors de la racine web |
| Erreurs | Aucune erreur avalée : toute exception est journalisée avec sa trace dans `logs/`, le visiteur ne voit qu'une page 500 générique |
| Traçabilité | `audit_logs` (actions sensibles), `login_attempts` (échecs de connexion), journal applicatif |

### 14.1 Revue OWASP Top 10 (2021)

| Catégorie | Mesures en place | Reste à faire |
|---|---|---|
| **A01 Contrôle d'accès** | Pages protégées par `Auth::check()`, API par `Auth::requireUser()` ; une location n'est lue ou résiliée que par son propriétaire (`Rental::find($id, $userId)` → 404) ; jeton CSRF sur tout `POST` | Rôles administrateur (jalon J6) |
| **A02 Défaillances cryptographiques** | Argon2id pour les mots de passe, codes hachés, e-mails des échecs de connexion en SHA-256 ; cookie `Secure` et HSTS dès que le site est en HTTPS | Le WAMP local reste en HTTP |
| **A03 Injection** | Requêtes préparées natives partout (`EMULATE_PREPARES = false`) ; `e()` sur tout affichage ; CSP à nonce | — |
| **A04 Conception non sécurisée** | Anti-énumération des comptes ([ADR 0003](docs/adr/0003-anti-enumeration-des-comptes.md)) ; anti force brute ; stock en transaction ; résiliation confirmée | Paiement simulé (jalon J6) |
| **A05 Mauvaise configuration** | En-têtes de sécurité ; seul `public/` est exposé ; page 500 sans détail ; secrets hors de git | `display_errors` encore actif sur le WAMP de développement (configuration production au jalon J4) |
| **A06 Composants vulnérables** | Aucune dépendance PHP ; aucun script tiers ; Tailwind v4.3.3 utilisé seulement pour générer le CSS | — |
| **A07 Identification et authentification** | 5 échecs par compte / 20 par IP puis délai progressif ; double authentification par e-mail ; codes à usage unique, 10 min, 5 essais ; régénération de session et mode strict | Authentification TOTP (🟡, plus tard) |
| **A08 Intégrité des logiciels et des données** | Migrations versionnées et réversibles ; CI qui lance lint et tests à chaque push et pull request ; exécutable Tailwind vérifié par sa somme SHA-256 publiée | — |
| **A09 Journalisation et surveillance** | Journal applicatif quotidien, table d'audit, échecs de connexion comptés sur une heure (non purgés) | Supervision (`/health`, jalon J4) et purge des journaux (jalon J5) |
| **A10 Requêtes côté serveur forgées (SSRF)** | Le serveur n'appelle qu'une URL fixe (API Mailjet) ; aucune URL fournie par l'utilisateur n'est jamais appelée | — |

---

## 15. Normes de code

Issues de `AGENTS.md` (qui s'applique à tout contributeur, humain ou IA) et observées dans le code.

### Principe : KISS

La solution la plus simple qui fonctionne. Pas d'abstraction « au cas où ».

- **Fonctions** : extraites seulement à partir de la 3ᵉ répétition ou si elles clarifient nettement. Pas de couches, classes ou helpers génériques sans besoin réel.
- **Pas de régression** : ne modifier que ce qui est demandé, pas de refactoring opportuniste ; vérifier pages, formulaires et requêtes avant de dire « terminé ».
- **Commentaires** : expliquent le *pourquoi*, jamais le *quoi*. Pas de code commenté. Exemples présents : pourquoi `CURLSSLOPT_NATIVE_CA`, pourquoi le faux `pending` du mot de passe oublié, pourquoi la classe `.icon`, pourquoi le remplissage ligne par ligne.
- **Lisibilité** : noms explicites, peu d'imbrication, **retour anticipé** (facilité par `json()` / `redirect()` typés `never`).
- **Aucune nouvelle dépendance** (librairie, framework, CDN) sans accord.
- **Pas de code mort** : ni `var_dump`, `print_r`, `die`, `console.log`, ni variable/fonction/fichier inutilisé.
- **Pas d'erreurs avalées** : jamais de `catch` vide ni d'opérateur `@`.
- **Sécurité** : identifiants hors du code versionné, PDO préparé, `htmlspecialchars()` sur tout affichage.

### Langue

| Élément | Langue |
|---|---|
| Code : variables, fonctions, classes, fichiers, tables et colonnes SQL | **Anglais** |
| Textes du site, messages d'erreur de l'API, e-mails | **Français** |
| Commits, documentation, commentaires | **Français** |

### Style PHP observé

- `declare(strict_types=1);` en tête de chaque fichier PHP de `src/`, `routes/`, `public/`.
- Classes `final`, une classe par fichier, namespace `App\...` aligné sur le dossier.
- Méthodes statiques pour les modèles, `Auth`, `Database`, `Mailer`, `Logger`, `Migrator` ; contrôleurs sans constructeur.
- Types de retour partout (`?array`, `void`, `never`, `int`).
- Entrées lues prudemment : `(string) ($data['x'] ?? '')`, puis `trim`, cast `(int)`.
- Indentation 4 espaces, quotes simples sauf interpolation.
- Valeurs en dur centralisées en constantes de classe (`MAX_ATTEMPTS`, `ACCOUNT_LIMIT`, `IP_LIMIT`, `QUERY`, `PASSWORD_ALGORITHM`) ; valeurs fermées partagées en `enum` (`VerificationPurpose`).
- Choix structurants consignés dans [`docs/adr/`](docs/adr/README.md).

### Style JS observé

- `const` par défaut, `async/await`, fonctions fléchées.
- Comportements attachés via attributs `data-*` ; aucune logique dans le HTML (`onclick` absent).
- Aucun bundler ni import : `app.js` est chargé en `defer`, `home.js` en `type="module"` (portée isolée).
- **Amélioration progressive** : le HTML fonctionne seul (liens, formulaires avec `action`) ; le JavaScript améliore l'expérience sans être indispensable.

### 15.1 Tests et lint

Sans dépendance (choix KISS validé) : un mini-lanceur en PHP pur et `php -l`.

| Commande | Rôle |
|---|---|
| `bin\test.bat` | Lance `tests/run.php` avec le PHP de WAMP |
| `bin\coverage.bat` | Même suite avec Xdebug (fourni par WAMP) en mode couverture : pourcentage de lignes exécutées par fichier de `src/`, échec sous **60 %** |
| `bin\lint.bat` | `php -l` sur tous les fichiers PHP de `bin/`, `config/`, `public/`, `routes/`, `src/`, `tests/`, `views/` |
| `bin\css.bat` | Regénère le CSS Tailwind ([§ 13.1](#131-tailwind-css-v4-css-généré)) |
| GitHub Actions | `.github/workflows/tests.yml` : lint + tests à chaque push et pull request, avec le PHP et le MySQL de l'image Ubuntu |

Fonctionnement de `tests/run.php` :

1. Positionne `APP_ENV=test` : `config()` charge alors `config/config.test.php` (base `game_hosting_test`, clé Mailjet vide → aucun e-mail).
2. Démarre le serveur PHP intégré (`php -S 127.0.0.1:8765 -t public`) avec le même environnement.
3. Charge chaque fichier `tests/*Test.php`, qui **renvoie un tableau** `'description en français' => function () { … }`.
4. Au démarrage, supprime les tables de `game_hosting_test` et applique toutes les migrations ; avant **chaque** test, vide les tables et recharge la démo (tests indépendants).
5. Affiche `[ok]` / `[KO]` avec le message et la ligne du test fautif ; code de sortie 1 en cas d'échec.

Outils de `tests/helpers.php` :

| Outil | Rôle |
|---|---|
| `assertSame($attendu, $obtenu, $message)` / `assertTrue($condition, $message)` | Assertions (lèvent une `AssertionError`) |
| `createUser($surcharges)` | Crée un compte vérifié, mot de passe `TEST_PASSWORD` |
| `loggedIn($user)` | Renvoie un `Browser` connecté avec ce compte |
| `Browser` | Client HTTP de test (cURL, cookies conservés) : `get()`, `json()` (appel JavaScript, avec l'en-tête `X-CSRF-Token`), `form()` (formulaire sans JavaScript, avec le champ `csrf` et un `Referer`). Le jeton est lu dans la dernière page reçue, comme dans un navigateur |

Les tests unitaires appellent directement les modèles (base de test) ; les tests d'intégration passent par HTTP, comme un navigateur. `JourneyTest` rejoue les parcours complets : inscription → vérification → location → résiliation, mot de passe oublié, double authentification ; le code reçu par e-mail est remplacé en base par un code connu.

Couverture mesurée au jalon J2 : **82,6 %** des lignes de `src/` (`Mailer` est le moins couvert : l'envoi réel à Mailjet n'est jamais exécuté en test).

### Commits

Petits et ciblés, format `type: description courte` en français, avec `feat`, `fix`, `refactor`, `style`, `docs`, `chore`.

```
feat: ajoute le formulaire de contact
```

---

## 16. Limites connues

### Points forts (à préserver)

| Point fort | Où le voir |
|---|---|
| **Aucune dépendance** : PHP natif, pas de Composer ni de `npm`, installation en copiant le dossier | [§ 1](#1-stack-et-technologies), [ADR 0001](docs/adr/0001-php-natif-sans-framework.md) |
| **Requêtes SQL toutes préparées** (PDO, `EMULATE_PREPARES = false`) | `src/Database.php`, `src/Models/` |
| **Échappement systématique** des données affichées avec `e()` | `src/helpers.php`, `views/` |
| **Comptes non énumérables** : mêmes réponses que l'e-mail existe ou non | [ADR 0003](docs/adr/0003-anti-enumeration-des-comptes.md), `src/Controllers/AuthController.php` |
| **Codes de vérification hachés**, à durée limitée et à nombre d'essais limité | `src/Models/VerificationCode.php` |
| **Jeton CSRF, en-têtes de sécurité, Argon2id, limitation des tentatives de connexion** | [§ 14](#14-sécurité) |
| **Pas de survente** : stock vérifié puis location insérée dans une transaction (`SELECT … FOR UPDATE`) | `src/Models/Rental.php` |
| **Fonctionne sans JavaScript** : les formulaires ont un vrai `action` et un repli serveur | [§ 12](#12-vues-et-templates), [§ 13.3](#133-appjs-toutes-les-pages) |
| **Schéma versionné** par migrations réversibles et données de démo séparées | [§ 8.1](#81-migrations) |
| **Tests automatisés** (couverture mesurée, seuil 60 %) et intégration continue | [§ 15.1](#151-tests-et-lint) |
| **Décisions documentées** (ADR) et limites assumées listées ci-dessous | `docs/adr/` |

### Limites restantes

| Limite | Statut |
|---|---|
| **Résiliation sans JavaScript sans confirmation** : `data-confirm` repose sur `window.confirm` | Accepté : avec JavaScript (cas normal), la confirmation est demandée |
| **Saisies perdues après une erreur sans JavaScript** : seul le message est conservé (l'e-mail est à retaper) | Accepté (KISS) |
| **Blocage d'un compte par un tiers** : 5 mauvais mots de passe sur l'adresse de quelqu'un retardent sa connexion | Accepté : le blocage est temporaire (délai), jamais définitif |
| **`login_attempts` grossit** : les échecs anciens ne sont pas purgés | Reporté au jalon J5 (purge planifiée) |
| **Lint limité à la syntaxe** : pas d'analyse statique (PHPStan) ni de style (PSR-12) | Choix : aucune dépendance ([ADR 0004](docs/adr/0004-outillage-sans-dependance.md)) |
| **CSS à regénérer à la main** : une classe Tailwind ajoutée dans une vue sans lancer `bin\css.bat` n'a aucun effet | Accepté : une commande, documentée en § 13.1 |
| **Fichiers statiques sans en-têtes de sécurité** (`app.js`, `home.js` servis directement par Apache) | Accepté : ce ne sont pas des documents HTML |
| **Erreurs PHP affichées sur le WAMP de développement** (`display_errors`) | Reporté au jalon J4 (configuration dev / prod) |
| **Migrations non transactionnelles** : MySQL valide chaque `CREATE` / `ALTER` immédiatement | Accepté : migrations courtes, section `down` ([ADR 0008](docs/adr/0008-migrations-sql-maison.md)) |
| **Journal d'audit non consultable dans l'interface** | Reporté au jalon J6 (back-office) |
| **Sauvegardes de la base non scriptées** | Reporté au jalon J4 |
| **API publique non versionnée ni paginée** (`/api/me`, `/api/servers*`, `/api/rentals*`) | Reporté au jalon J3 |
| **Contact uniquement par le dépôt GitHub** : les pages légales n'indiquent pas d'adresse e-mail de contact | À compléter par l'éditeur avant toute mise en ligne |
| **Google Fonts** : le navigateur transmet l'adresse IP du visiteur à Google (déclaré dans la politique de confidentialité) | Reporté (action 7.2 : héberger les polices sur le site) |
| **Suppression du compte sur demande seulement** : pas encore de bouton dans le profil | Reporté au jalon J5 (action 8.4) |
| **Paiement fictif** : la location est confirmée immédiatement ; l'adresse de connexion est simulée (`*.spawnly.test`) | Reporté au jalon J6 (paiement et provisioning simulés) |

### Corrigé au jalon J3 (front et API)

| Ancienne limite | Correction |
|---|---|
| Sans JavaScript, le site n'était pas mis en forme (Tailwind compilé dans le navigateur) | CSS généré à l'avance, servi par le site ([§ 13.1](#131-tailwind-css-v4-css-généré)) |
| CSP assouplie (`'unsafe-inline'` pour les styles, jsDelivr pour les scripts), script CDN sans SRI | CSP sans `unsafe-inline` ni CDN de script ; barre de progression en `<progress>` au lieu d'un `style` en ligne |

### Corrigé au jalon J2 (socle qualité)

| Ancienne limite | Correction |
|---|---|
| `schema.sql` supprimait toutes les tables | Migrations versionnées et réversibles, seed séparé ([§ 8.1](#81-migrations)) |
| Index limités aux clés étrangères | Index alignés sur les requêtes, vérifiés avec `EXPLAIN` ([§ 8.4](#84-index)) |
| CSRF protégé par `SameSite=Lax` seulement | Jeton CSRF exigé sur tout `POST` ([§ 7.1](#71-conventions)) |
| Mots de passe en bcrypt | Argon2id, conversion à la connexion ([§ 9.6](#96-mots-de-passe)) |
| Aucun en-tête de sécurité | CSP à nonce et en-têtes HTTP ([§ 14](#14-sécurité)) |
| Erreur PHP affichée au visiteur, `error_log` dispersés | Journal `logs/` et page 500 générique ([§ 5.7](#57-logger-et-gestion-des-erreurs)) |
| L'accueil plantait avec un catalogue vide (`min()` sur une liste vide) | Corrigé ; le prix « dès » est masqué |
| Pas de trace des actions sensibles | Table `audit_logs` |
| Chaînes `register` / `login` / `reset_password` répétées | Enum `VerificationPurpose` |
| Parcours complets non testés, couverture inconnue | `JourneyTest`, `bin\coverage.bat` (82,6 %), CI GitHub Actions |

### Corrigé au jalon J1 (robustesse)

| Ancienne limite | Correction |
|---|---|
| Tables en MyISAM (défaut de WAMP) : transactions et clés étrangères ignorées | `ENGINE = InnoDB` sur toutes les tables |
| Survente possible du dernier exemplaire | Transaction + `SELECT … FOR UPDATE` ([§ 10](#10-locations-et-stock)) |
| `+N months` débordait (31 janvier + 1 mois = 3 mars) | `Rental::endDate()` : dernier jour du mois ([§ 10](#10-locations-et-stock)) |
| Fuseaux PHP / MySQL différents (`CURDATE()`) | `time_zone` de la connexion aligné sur PHP, date du jour passée par PHP ([§ 5.3](#53-database)) |
| Cookie jamais `Secure` | `Secure` en HTTPS, mode strict des sessions ([§ 14](#14-sécurité)) |
| `/login` et `/register` accessibles une fois connecté | Redirection vers `/rentals` ([§ 6](#6-routes-html)) |
| JavaScript obligatoire pour tous les formulaires | Amélioration progressive ([§ 7.1](#71-conventions)) |
| Aucune limitation des tentatives de connexion | `LoginAttempt` ([§ 9.4](#94-connexion)) |
| Endpoints GET non utilisés | Assumés comme API publique ([§ 7.3](#73-utilisation-des-endpoints-par-le-front)) |
| Pas de tests ni de lint | `bin\test.bat`, `bin\lint.bat` ([§ 15.1](#151-tests-et-lint)) |
