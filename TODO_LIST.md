# TODO_LIST — Plan d'améliorations de Spawnly

**À l'attention de :** Olivier DUTOIT (BTS SIO 1re année)
**Projet :** Spawnly — location de serveurs de jeux (Minecraft, Valheim, Rust, CS2, ARK, Palworld)
**Base :** `DOCUMENTATION.md` (dont § 16 « Limites connues »), `AGENTS.md`
**Objet :** faire progresser le site vers la qualité d'un site professionnel, **en restant sur WAMP en local**.

---

Bonjour Olivier,

Ce plan part de **votre code réel**, décrit dans `DOCUMENTATION.md`. Il vise trois objectifs :

1. **Corriger** les limites que vous avez documentées (robustesse).
2. **Outiller** le projet : tests, lint, scripts locaux.
3. **Étendre** le site vers les fonctions d'un vrai hébergeur, **toujours en simulation**.

> 🖥️ **Cadre imposé : WAMP en local.** Le site tourne sous WAMP sur un poste Windows (`http://localhost/cfai/`). Ce plan ne demande **aucun serveur distant, VPS, Docker, Nginx, PHP-FPM, nom de domaine réel ni déploiement automatisé**. Tout ce qui touche à une future mise en ligne reste de la **documentation**.

> 🔒 **Aucun paiement réel.** Toute fonction de paiement est une **simulation** : aucune passerelle bancaire (Stripe, PayPal…), aucune clé d'API bancaire, aucune saisie de carte.

> ⚠️ **Aucune nouvelle dépendance imposée.** Un outil à installer est marqué **« sous accord du professeur »**. Sans cet accord, l'action est faite sans l'outil ou écartée.

> 💾 **Stockage.** Le site utilise déjà une base **MySQL** (fournie par WAMP), sans fichier JSON de données. Aucune migration de stockage n'est nécessaire.

## Comment lire ce plan

| Colonne | Signification |
|---|---|
| **Priorité** | **P0** = critique (faille, bug, blocage) · **P1** = important (attendu d'un site pro) · **P2** = optionnel (montée en gamme) |
| **Complexité** | **simple** (moins d'une séance) · **moyen** (une à deux séances) · **complexe** (plusieurs séances) |
| **Critère d'acceptation** | Test concret qui prouve que la tâche est faite |
| **Fichiers concernés** | Fichiers du site à créer ou modifier |
| **Statut** | ✅ fait (jalon) · ↪ reporté (jalon) · ⛔ écarté (raison) · vide = à faire |

Les termes techniques sont expliqués dans le [glossaire](#glossaire) en fin de document.

---

## 0. Définition de « Terminé »

Une tâche n'est cochée que si **toutes** ces conditions sont vraies :

- [x] Le site s'affiche et fonctionne sur WAMP (`http://localhost/cfai/`) : pages, formulaires, requêtes SQL.
- [x] `bin\lint.bat` (vérification de syntaxe `php -l`) ne signale aucune erreur.
- [x] `bin\test.bat` passe entièrement ; tout correctif ou nouvelle fonction est couvert par un **test** (cas nominal + cas d'erreur).
- [x] Toute modification de la base passe par une **nouvelle migration** (`database/migrations/`), jamais par la modification d'une migration déjà appliquée.
- [x] `DOCUMENTATION.md` est mis à jour dans le même commit (§ 7 API, § 8 Base, § 16 Limites).
- [x] Aucun secret (mot de passe BDD, clés Mailjet) dans un fichier versionné : ils restent dans `config/config.php`, ignoré par git.
- [x] Textes du site et commits en **français** ; code, fichiers et tables en **anglais**.
- [x] Aucune nouvelle dépendance sans accord du professeur ; aucun paiement réel.
- [ ] *(Sous accord du professeur, écarté)* Analyse statique PHPStan et style PSR-12 sans erreur — ⛔ choix zéro dépendance ([ADR 0004](docs/adr/0004-outillage-sans-dependance.md))

---

## 1. Correctifs prioritaires issus des « Limites connues »

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 1.1 | **Empêcher la survente** : vérifier le stock et créer la location dans une **transaction** avec `SELECT … FOR UPDATE` | P0 | moyen | Deux locations simultanées du dernier exemplaire : une seule réussit, l'autre reçoit une erreur 409 | `src/Models/Rental.php`, `src/Controllers/RentalController.php` | ✅ J1 |
| 1.2 | **Calculer la date de fin sans débordement** (31 janv. + 1 mois = 28/29 févr., pas 3 mars) | P0 | simple | Un test vérifie 31/01 + 1 mois = dernier jour de février | `src/Models/Rental.php`, `tests/RentalTest.php` | ✅ J1 |
| 1.3 | **Aligner les fuseaux horaires** PHP et MySQL (`SET time_zone`) et supprimer `CURDATE()` | P0 | moyen | Un test compare l'heure PHP et l'heure MySQL : identiques | `src/Database.php`, `tests/TimezoneTest.php` | ✅ J1 |
| 1.4 | **Cookie de session `Secure`** automatique en HTTPS (le WAMP local reste en HTTP) | P1 | simple | En HTTP local, connexion possible ; l'option `secure` dépend de `$_SERVER['HTTPS']` | `src/bootstrap.php` | ✅ J1 (`SameSite` reste `Lax`, voir doc § 14) |
| 1.5 | **Rediriger un utilisateur connecté** qui ouvre `/login` ou `/register` | P1 | simple | Connecté, `/login` redirige vers `/rentals` | `src/Controllers/PageController.php` | ✅ J1 |
| 1.6 | **Formulaires utilisables sans JavaScript** (amélioration progressive) | P1 | moyen | JavaScript désactivé dans le navigateur : inscription, connexion et location fonctionnent | `views/**/*.php`, `routes/web.php`, `src/Controllers/*` | ✅ J1 |
| 1.7 | **Limiter les tentatives de connexion** par IP et par compte, avec message générique | P0 | simple | Après 5 mauvais mots de passe, la connexion est temporairement refusée | `src/Models/LoginAttempt.php`, `src/Controllers/AuthController.php` | ✅ J1 |
| 1.8 | **Statuer sur les endpoints GET non utilisés** de l'API (`/api/me`, `/api/servers*`, `/api/rentals*`) | P2 | simple | Chaque endpoint est soit utilisé, soit documenté comme API publique en § 7 | `routes/api.php`, `DOCUMENTATION.md` | ✅ J1 (API publique) |
| 1.9 | **Paiement et adresse de connexion simulés** | P2 | — | Voir § 10 | — | ↪ J6 |
| 1.10 | **Tests et lint** | P1 | — | Voir § 6 | — | ✅ J1 (`bin\test.bat`, `bin\lint.bat`) |

---

## 2. Sécurité

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 2.1 | **Jeton CSRF** vérifié sur tous les POST, envoyé par `app.js` dans `X-CSRF-Token` | P0 | simple | Un POST sans jeton reçoit une erreur 403 ; avec jeton, il réussit | `src/helpers.php`, `public/index.php`, `public/assets/js/app.js`, `views/layout.php` | ✅ J2 |
| 2.2 | **Hachage Argon2id** avec conversion des anciens hachages à la connexion | P0 | simple | Après connexion d'un ancien compte, son hachage commence par `$argon2id$` | `src/Models/User.php`, `src/Controllers/AuthController.php` | ✅ J2 |
| 2.3 | **En-têtes de sécurité HTTP** (CSP, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `X-Frame-Options`) | P0 | moyen | Outils de développement du navigateur (F12 → Réseau) : les en-têtes sont présents, l'interface n'est pas cassée | `public/index.php` | ✅ J2 (envoyés par PHP, [ADR 0006](docs/adr/0006-en-tetes-de-securite-en-php.md)) |
| 2.4 | **Webhook Mailjet authentifié** | P1 | simple | — | — | ⛔ sans objet : aucun webhook consommé |
| 2.5 | **Revue OWASP Top 10** : une mesure en place par catégorie | P1 | simple | `DOCUMENTATION.md` § 14.1 traite les 10 catégories | `DOCUMENTATION.md` | ✅ J2 |
| 2.6 | **Page d'erreur 500 générique**, détails uniquement dans le journal | P1 | simple | Une exception provoquée affiche la page 500 sans détail technique ; le détail est dans `logs/` | `public/index.php`, `views/errors/500.php` | ✅ J2 |
| 2.7 | **Journal d'audit** des actions sensibles (mot de passe, 2FA, résiliation) | P2 | simple | Après un changement de mot de passe, une ligne apparaît dans `audit_logs` | `src/Models/AuditLog.php`, migration `003` | ✅ J2 |
| 2.8 | **Scan de vulnérabilités** OWASP ZAP en local contre `http://localhost/cfai` *(outil à installer : sous accord du professeur)* | P2 | moyen | Aucune alerte de niveau « High » | — | |
| 2.9 | **Double authentification par application (TOTP)** en complément de l'e-mail | P2 | complexe | Un code généré par une application d'authentification permet la connexion | `src/Auth.php`, `src/Controllers/AuthController.php`, `views/profile/index.php`, nouvelle migration | ↪ plus tard |

---

## 3. Stockage des données (base MySQL)

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 3.1 | **Migrations versionnées** à la place du `schema.sql` destructif | P0 | complexe | `bin\migrate.bat` met à jour une base existante sans perte de données ; `rollback` annule la dernière migration | `bin/migrate.php`, `src/Migrator.php`, `database/migrations/` | ✅ J2 ([ADR 0008](docs/adr/0008-migrations-sql-maison.md)) |
| 3.2 | **Données de démonstration séparées** du schéma | P0 | simple | `bin\migrate.bat seed` ajoute les offres ; les migrations n'en contiennent aucune | `database/seed.sql` | ✅ J2 |
| 3.3 | **Index** sur les colonnes de jointure et de filtre, vérifiés avec `EXPLAIN` | P1 | simple | `EXPLAIN` des requêtes principales utilise un index | migration `002` | ✅ J2 |
| 3.4 | **Sauvegarde et restauration locales** avec `mysqldump` (fourni par WAMP) | P1 | simple | `bin\backup.bat` crée un fichier dans `backups/` ; une restauration sur une base vide retrouve les données | `bin/backup.bat`, `bin/restore.bat`, `.gitignore` | ↪ J4 (= 9.4) |
| 3.5 | **Suppression d'un utilisateur maîtrisée** (sort des locations) | P1 | simple | Voir 8.4 | `database/migrations/` | ↪ J5 |
| 3.6 | **Purge des données périmées** (codes expirés, tentatives de connexion, comptes non vérifiés) par script lancé à la main ou par le Planificateur de tâches Windows | P2 | simple | Après `bin\purge.bat`, plus aucun code expiré dans `verification_codes` | `bin/purge.bat`, `bin/purge.php` | ↪ J5 |

---

## 4. Qualité du code

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 4.1 | **Journal applicatif** avec niveaux et contexte (logger maison inspiré de PSR-3) | P1 | simple | Les erreurs et e-mails non envoyés apparaissent dans `logs/app-AAAA-MM-JJ.log` | `src/Logger.php` | ✅ J2 |
| 4.2 | **Gestion d'erreurs unifiée** : un seul gestionnaire et une page 500 | P1 | simple | Voir 2.6 | `public/index.php` | ✅ J2 (exceptions typées écartées, [ADR 0007](docs/adr/0007-erreurs-par-retour-anticipe.md)) |
| 4.3 | **Enum PHP** pour les motifs de code (`register`, `login`, `reset_password`) | P2 | simple | Plus aucune de ces chaînes en dur dans les contrôleurs | `src/Models/VerificationPurpose.php` | ✅ J2 |
| 4.4 | **Décisions d'architecture (ADR)** écrites | P2 | simple | `docs/adr/` contient une fiche par décision importante | `docs/adr/` | ✅ J2 (8 fiches) |
| 4.5 | **Analyse statique PHPStan et style PSR-12** *(sous accord du professeur)* | P1 | simple | — | — | ⛔ zéro dépendance ([ADR 0004](docs/adr/0004-outillage-sans-dependance.md)) |
| 4.6 | **Objets de transfert typés** pour les entrées | P1 | simple | — | — | ⛔ ([ADR 0007](docs/adr/0007-erreurs-par-retour-anticipe.md)) |
| 4.7 | **Composer** pour l'autoload *(sous accord du professeur)* | P2 | moyen | — | — | ⛔ ([ADR 0001](docs/adr/0001-php-natif-sans-framework.md)) |

---

## 5. API et conventions

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 5.1 | **Versionner l'API** sous `/api/v1/…` | P1 | simple | `GET /api/v1/servers` répond ; le front utilise les nouvelles URL ; les tests passent | `routes/api.php`, `public/index.php`, `public/assets/js/app.js`, `tests/*` | |
| 5.2 | **Format d'erreur homogène** `{"error": {"code": "...", "message": "..."}}` | P1 | simple | Toutes les réponses d'erreur de l'API ont ce format (test) | `src/helpers.php`, `src/Controllers/*`, `public/assets/js/app.js` | |
| 5.3 | **Pagination et tri** sur `/api/servers` et `/api/rentals` (`?page=`, `?per_page=`, `?sort=`) | P1 | simple | `?page=2&per_page=2` renvoie les éléments 3 et 4 | `src/Models/Server.php`, `src/Models/Rental.php`, `src/Controllers/*` | |
| 5.4 | **Pas de double location** sur double clic (en-tête `Idempotency-Key`) | P1 | moyen | Deux POST avec la même clé ne créent qu'une location | `src/Controllers/RentalController.php`, `public/assets/js/app.js`, nouvelle migration | |
| 5.5 | **Limiter le débit** aussi sur inscription, mot de passe oublié et location | P2 | simple | Au-delà du seuil, réponse 429 | `src/Controllers/AuthController.php`, `src/Controllers/RentalController.php` | |
| 5.6 | **Description OpenAPI** de l'API (`docs/openapi.yaml`, écrit à la main) | P2 | moyen | Le fichier décrit tous les endpoints de `routes/api.php` | `docs/openapi.yaml` | |

---

## 6. Tests et assurance qualité

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 6.1 | **Tests unitaires** de la logique métier (prix, dates, stock, codes) avec un lanceur maison | P1 | moyen | `bin\test.bat` affiche tous les tests au vert | `tests/run.php`, `tests/*Test.php` | ✅ J2 (sans PHPUnit, [ADR 0004](docs/adr/0004-outillage-sans-dependance.md)) |
| 6.2 | **Tests des parcours** : inscription → vérification → location → résiliation ; mot de passe oublié ; 2FA | P1 | moyen | `tests/JourneyTest.php` passe | `tests/JourneyTest.php` | ✅ J2 |
| 6.3 | **Base de test isolée** | P1 | simple | Les tests utilisent `game_hosting_test` et ne touchent pas `game_hosting` | `config/config.test.php` | ✅ J2 |
| 6.4 | **Couverture de code** mesurée (seuil 60 %) et intégration continue GitHub Actions | P1 | simple | `bin\coverage.bat` affiche au moins 60 % ; le badge CI est vert | `bin/coverage.bat`, `.github/workflows/tests.yml` | ✅ J2 (82,6 %) |
| 6.5 | **Données de test** générées par des fonctions d'aide | P2 | simple | `createUser()`, `loggedIn()` disponibles | `tests/helpers.php` | ✅ J2 |
| 6.6 | **Tests de bout en bout dans un navigateur** (Playwright, *sous accord du professeur*) | P2 | complexe | — | — | ⛔ dépendance ; parcours rejoués par HTTP |

---

## 7. Front-end et expérience utilisateur

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 7.1 | **Générer le CSS Tailwind à l'avance** avec l'exécutable Windows autonome de Tailwind (sans Node), au lieu du script CDN *(accord obtenu)* | P0 | moyen | `public/assets/css/app.css` existe ; plus de script jsDelivr dans `layout.php` ; la CSP n'autorise plus `unsafe-inline` pour les styles ; l'affichage est identique | `resources/app.css`, `public/assets/css/app.css`, `views/layout.php`, `views/rentals/show.php`, `public/index.php`, `bin/css.bat` | ✅ J3 ([ADR 0009](docs/adr/0009-css-tailwind-genere.md)) |
| 7.2 | **Polices et icônes optimisées** (`preconnect`, préchargement, cache), idéalement servies par le site pour ne plus transmettre l'IP des visiteurs à Google | P1 | simple | Le panneau Réseau (F12) montre les polices chargées une seule fois et mises en cache | `views/layout.php` | |
| 7.3 | **Référencement (SEO)** : titre et description uniques par page, Open Graph, `robots.txt`, `sitemap.xml` | P1 | simple | Chaque page a un `<title>` et une `<meta name="description">` différents | `views/*.php`, `views/layout.php`, `public/robots.txt`, `public/sitemap.xml` | |
| 7.4 | **Accessibilité** (niveau WCAG 2.1 AA) : contraste, focus visible, `label`, `aria-*`, `alt` | P1 | moyen | Lighthouse (intégré à Chrome, F12) donne au moins 90 en Accessibilité sur `/` et `/servers` | `views/**/*.php`, `views/layout.php` | |
| 7.5 | **États d'interface** : chargement, liste vide, erreur, succès sur chaque écran | P2 | simple | Un compte sans location voit un message « aucune location » | `views/rentals/index.php`, `public/assets/js/app.js` | |
| 7.6 | **Respect de `prefers-reduced-motion`** et manifeste d'application (PWA) | P2 | simple | Avec « réduire les animations » activé dans Windows, l'accueil n'anime plus | `public/assets/js/home.js`, `public/manifest.json` | |
| 7.7 | **Libellés externalisés** pour préparer une seconde langue | P2 | moyen | Les textes d'une page viennent d'un fichier `lang/fr.php` | `lang/fr.php`, `views/*` | |
| 7.8 | **Mini design system documenté** (`.btn`, `.card`, `.status-dot`…) | P2 | simple | Une section de la documentation montre chaque composant | `DOCUMENTATION.md` | |

---

## 8. Conformité et RGPD

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 8.1 | **Mentions légales, CGU/CGV et politique de confidentialité**, liées depuis le pied de page | P0 | simple | Les trois pages s'ouvrent depuis le pied de page de chaque page | `views/legal/*.php`, `views/layout.php`, `routes/web.php`, `src/Controllers/PageController.php` | ✅ (avancé du J5) |
| 8.2 | **Registre des traitements** : données, finalités, durées, destinataires (Mailjet = sous-traitant) | P0 | simple | Le registre existe (`docs/registre-traitements.md`) et couvre comptes, locations, journaux | `docs/registre-traitements.md` | |
| 8.3 | **Bandeau cookies** — seulement si un outil de statistiques est ajouté | P0 | simple | Aujourd'hui : seul le cookie de session existe (exempté) ; à vérifier dans F12 → Application | — | sans objet tant qu'aucun traceur n'est ajouté |
| 8.4 | **Supprimer mon compte** : efface les données personnelles, conserve l'historique de location anonymisé | P0 | moyen | Après suppression, l'e-mail et le nom n'existent plus en base ; les locations restent sans lien vers la personne | `src/Controllers/ProfileController.php`, `src/Models/User.php`, `views/profile/index.php`, nouvelle migration | |
| 8.5 | **Durées de conservation** définies et appliquées par la purge (3.6) | P1 | simple | Les durées sont écrites dans le registre ; la purge les applique | `docs/registre-traitements.md`, `bin/purge.php` | |
| 8.6 | **E-mails sans donnée inutile** et mention de Mailjet dans la politique de confidentialité | P1 | simple | Relecture des 4 modèles d'e-mail ; Mailjet cité dans la politique | `views/emails/*.php`, `views/legal/privacy.php` | |

---

## 9. Exploitation locale (sur WAMP)

> Aucune installation de serveur. Ces actions sont des **pratiques testables en local** et de la **documentation**.

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 9.1 | **Mode développement / production** choisi dans la configuration (`'env' => 'dev'` ou `'prod'`) | P1 | simple | En `prod`, une erreur PHP n'affiche rien à l'écran et est écrite dans `logs/` | `config/config.example.php`, `src/bootstrap.php` | |
| 9.2 | **Page `GET /health`** qui vérifie la connexion à la base | P1 | simple | `http://localhost/cfai/health` répond `{"status":"ok"}` ; base arrêtée : code 503 | `routes/web.php`, `src/Controllers/PageController.php` | |
| 9.3 | **Journal par jour** dans `logs/` | P1 | simple | Un fichier `logs/app-AAAA-MM-JJ.log` par jour | `src/Logger.php` | ✅ J2 |
| 9.4 | **Sauvegardes scriptées** (`mysqldump`, rétention de N jours, Planificateur de tâches Windows) et **restauration testée** | P1 | simple | Voir 3.4 ; la procédure est écrite dans la documentation | `bin/backup.bat`, `bin/restore.bat`, `DOCUMENTATION.md` | ↪ J4 |
| 9.5 | **Préparation HTTPS documentée** (cookie `Secure`, HSTS) sans l'activer en local | P1 | simple | La documentation décrit les étapes ; le code bascule déjà `Secure` en HTTPS (1.4) | `DOCUMENTATION.md` | |
| 9.6 | **Procédure de réinstallation** sur un WAMP vierge | P2 | simple | Une autre personne réinstalle le site en suivant uniquement la procédure | `README.md` | |
| 9.7 | **Plan de reprise documenté** : que faire si la base est perdue, combien de données on accepte de perdre | P2 | simple | Section dédiée dans la documentation | `DOCUMENTATION.md` | |
| 9.8 | **Intégration continue** (GitHub Actions : lint + tests à chaque `push`, rien à installer) | P2 | simple | Onglet Actions du dépôt : exécution verte | `.github/workflows/tests.yml` | ✅ J2 |

---

## 10. Fonctions métier simulées

> 🔒 **Interdit : tout paiement réel**, y compris une passerelle en mode test, toute clé bancaire et toute saisie de carte. On **simule** le cycle d'un paiement en base.
>
> 🧪 Tout est vérifiable sur WAMP : le mode simulation est une valeur de configuration, les e-mails sans clé Mailjet sont écrits dans `logs/`, les traitements différés sont des scripts lancés à la main ou par le Planificateur de tâches Windows.

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 10.1 | **Commande et paiement simulés** : tables `orders` / `payments`, cycle commande → paiement → confirmation | P1 | complexe | Une location crée une commande `pending` ; le bouton « Payer (simulation) » la passe à `paid` ; aucune donnée bancaire saisie | nouvelle migration, `src/Models/Order.php`, `src/Controllers/RentalController.php`, `views/rentals/show.php` | ↪ J6 |
| 10.2 | **États de paiement contrôlés** (`pending → paid → refunded`, `failed`, `expired`) ; une commande ne se paie qu'une fois | P1 | moyen | Payer deux fois la même commande renvoie une erreur 409 (test) | `src/Models/Order.php`, `tests/` | ↪ J6 |
| 10.3 | **Cas d'échec et remboursement simulés** (bouton de démonstration « paiement refusé ») | P1 | simple | La commande passe à `failed` puis peut être remboursée (`refunded`) | `src/Controllers/RentalController.php`, `views/rentals/show.php` | ↪ J6 |
| 10.4 | **Reçu imprimable** en HTML avec `@media print` (PDF via « Imprimer » du navigateur, sans librairie) | P1 | moyen | Ctrl+P sur `/rentals/{id}/receipt` produit un reçu propre et numéroté | `views/rentals/receipt.php`, `routes/web.php` | ↪ J6 |
| 10.5 | **Cycle de vie des locations** : actif, en retard, expiré, résilié ; renouvellement simulé | P1 | simple | Une location dont la date de fin est passée s'affiche « expirée » | `src/Models/Rental.php`, `views/partials/rental-status.php` | ↪ J6 |
| 10.6 | **Création de serveur simulée** (`creating → running → suspended → deleted`) avec adresse de connexion générée | P1 | moyen | Après paiement simulé, le serveur passe à `running` et affiche son adresse | nouvelle migration, `src/Models/Rental.php`, `views/rentals/show.php` | ↪ J6 |
| 10.7 | **Back-office** : colonne `role` sur `users`, gestion du catalogue, du stock et des locations, lecture du journal d'audit | P1 | complexe | Un compte `admin` voit `/admin` ; un compte normal reçoit une erreur 403 | nouvelle migration, `src/Controllers/AdminController.php`, `views/admin/*` | ↪ J6 |
| 10.8 | **Rappels d'échéance** (J-7, J-1) par script, via le `Mailer` existant | P2 | simple | `bin\reminders.bat` écrit les rappels dans `logs/` (sans clé Mailjet) | `bin/reminders.php`, `views/emails/reminder.php` | |
| 10.9 | **Formulaire de contact** enregistré en base | P2 | moyen | Un message envoyé apparaît dans le back-office | nouvelle migration, `views/contact.php` | |
| 10.10 | **Tableau de bord** : locations actives, résiliations, chiffre d'affaires simulé (requêtes SQL d'agrégation) | P2 | moyen | Les chiffres affichés correspondent à un `COUNT`/`SUM` fait à la main dans phpMyAdmin | `src/Controllers/AdminController.php`, `views/admin/dashboard.php` | |
| 10.11 | **Page de statut** des serveurs simulés | P2 | simple | `/status` liste les serveurs et leur état | `views/status.php`, `routes/web.php` | |

---

## 11. Documentation

| # | Action | Priorité | Complexité | Critère d'acceptation | Fichiers concernés | Statut |
|---|---|---|---|---|---|---|
| 11.1 | **Tenir à jour** § 7 API, § 8 Base et § 16 Limites à chaque correctif | P0 | simple | Chaque jalon met à jour `DOCUMENTATION.md` dans le même commit | `DOCUMENTATION.md` | ✅ J1, J2 (en continu) |
| 11.2 | **`README.md` autonome** : description, prérequis, installation, commandes | P1 | simple | Le README suffit pour installer le site | `README.md` | |
| 11.3 | **Schémas** : architecture, modèle de la base (MCD/MLD) | P1 | simple | Les schémas s'affichent sur GitHub (Mermaid) | `DOCUMENTATION.md` | |
| 11.4 | **Guide utilisateur** (louer, gérer, résilier) et **guide administrateur** | P1 | simple | Un camarade loue un serveur en suivant le guide | `docs/guide-utilisateur.md`, `docs/guide-admin.md` | |
| 11.5 | **`CHANGELOG.md`** et numéro de version | P1 | simple | Chaque jalon a son entrée | `CHANGELOG.md` | |
| 11.6 | **`SECURITY.md`, `LICENSE`, `CONTRIBUTING.md`** | P2 | simple | Fichiers présents à la racine | racine du dépôt | |
| 11.7 | **Dossier portfolio** : contexte, choix, difficultés résolues (survente, dates, anti-énumération) | P2 | simple | Document de 2 à 4 pages | `docs/portfolio.md` | |

---

## 12. Séquencement par jalons

Du plus urgent au moins urgent. Un jalon n'est commencé qu'après validation du précédent.

| Jalon | Contenu | Actions | Priorités | Statut |
|---|---|---|---|---|
| **J1 — Robustesse** | Survente, dates, fuseaux, cookie, anti-brute-force, formulaires sans JS | 1.1 → 1.10 | P0, P1 | ✅ |
| **J2 — Socle qualité** | Tests, lint, CI, CSRF, Argon2id, en-têtes, migrations, journal, ADR | 2.1 → 2.7, 3.1 → 3.3, 4.1 → 4.4, 6.x | P0, P1 | ✅ |
| **J3 — Front et API** | CSS Tailwind généré, SEO, accessibilité, API versionnée et paginée | 7.1 → 7.4, 5.1 → 5.4 | **P0** (7.1), P1 | en cours (7.1 ✅) |
| **J4 — Exploitation locale** | Mode dev/prod, `/health`, sauvegardes, préparation HTTPS | 9.1 → 9.5, 3.4 | P1 | à faire |
| **J5 — Conformité** | Pages légales, registre, suppression de compte, purges | 8.1 → 8.6, 3.5, 3.6 | **P0**, P1 | à faire |
| **J6 — Métier simulé** | Paiement simulé, reçus, cycle de vie, back-office | 10.1 → 10.7 | P1 | à faire |
| **J7 — Documentation** | README, schémas, guides, changelog, portfolio | 11.2 → 11.7 | P1, P2 | à faire |

Les actions P2 non citées sont faites ensuite, au choix.

---

## 13. Indicateurs de réussite

- [ ] Section « Limites connues » sans point P0/P1 non traité ou non justifié.
- [x] Aucun secret dans le dépôt.
- [x] CSP active **sans** `unsafe-inline`. — ✅ J3 (7.1)
- [x] Couverture des tests ≥ 60 % ; CI verte. — ✅ J2 (82,6 %)
- [ ] Lighthouse ≥ 90 (Performance, Accessibilité, SEO) sur `/` et `/servers`.
- [ ] Parcours complet sur WAMP : inscription → paiement simulé → serveur simulé → reçu → résiliation.
- [ ] Réinstallation sur un WAMP vierge en suivant uniquement la procédure.

---

## Glossaire

| Terme | Explication courte |
|---|---|
| **ADR** | *Architecture Decision Record* : fiche qui explique une décision technique et pourquoi elle a été prise. |
| **Amélioration progressive** | Le site fonctionne d'abord en HTML pur ; JavaScript ne fait qu'améliorer le confort. |
| **API versionnée** | Le numéro dans l'URL (`/api/v1`) permet de changer l'API sans casser les anciens clients. |
| **Argon2id** | Algorithme moderne pour hacher (transformer de façon irréversible) les mots de passe. |
| **CI (intégration continue)** | Les tests se lancent automatiquement sur GitHub à chaque envoi de code. |
| **CSP** | *Content Security Policy* : en-tête qui dit au navigateur quels scripts et styles il a le droit de charger ; limite les failles XSS. |
| **CSRF** | Attaque où un autre site fait envoyer un formulaire à votre insu ; le jeton CSRF la bloque. |
| **`EXPLAIN`** | Commande MySQL qui montre comment une requête est exécutée et si elle utilise un index. |
| **HSTS** | En-tête qui oblige le navigateur à toujours utiliser HTTPS. N'a de sens qu'avec un vrai certificat. |
| **Idempotence** | Envoyer deux fois la même requête produit le même résultat qu'une seule fois. |
| **Index** | Structure qui accélère les recherches dans une table, comme l'index d'un livre. |
| **Lighthouse** | Outil d'audit intégré à Chrome (F12 → Lighthouse) : performance, accessibilité, SEO. |
| **Lint** | Vérification automatique du code (ici : syntaxe PHP avec `php -l`). |
| **Machine à états** | Liste des états possibles d'un objet et des passages autorisés entre eux. |
| **Migration** | Fichier SQL numéroté qui fait évoluer la base pas à pas, et peut être annulé. |
| **`mysqldump`** | Outil fourni avec MySQL (donc avec WAMP) qui exporte une base dans un fichier SQL. |
| **Open Graph** | Balises `<meta>` qui contrôlent l'aperçu d'un lien partagé sur les réseaux sociaux. |
| **OWASP Top 10** | Liste des 10 familles de failles web les plus courantes. |
| **Pagination** | Renvoyer une liste par pages au lieu de tout d'un coup. |
| **Planificateur de tâches** | Outil de Windows qui lance un programme à heure fixe (équivalent de `cron`). |
| **PSR-3 / PSR-12** | Recommandations PHP communes : PSR-3 pour les journaux, PSR-12 pour le style du code. |
| **PWA** | Site installable comme une application, grâce à un fichier `manifest.json`. |
| **Rate limiting** | Limiter le nombre de tentatives dans un temps donné (contre la force brute). |
| **RGPD** | Règlement européen sur la protection des données personnelles. |
| **Seed** | Données de démonstration chargées dans une base vide. |
| **SEO** | Référencement : aider les moteurs de recherche à comprendre les pages. |
| **Transaction** | Groupe de requêtes SQL exécutées « tout ou rien ». `FOR UPDATE` verrouille la ligne pendant ce temps. |
| **WCAG** | Règles internationales d'accessibilité du web (niveau AA = niveau attendu). |

---

*Plan établi à partir de `DOCUMENTATION.md` et `AGENTS.md`. Cadre : **WAMP en local** ; aucun serveur distant, Docker ni déploiement automatisé ; **paiement uniquement simulé** ; aucune dépendance sans accord du professeur.*
