# PROMPTS — Démarche IA du TP 2bis

Ce fichier garde une trace des consignes données à l'agent IA pour analyser et faire évoluer Spawnly.

**Agent utilisé :** Claude Code (application de bureau), lancé à la racine du dépôt, à la place d'OpenCode. Les règles qu'il doit respecter sont dans [`AGENTS.md`](AGENTS.md) (KISS, aucune dépendance sans accord, requêtes préparées, etc.).

---

## 1. Consignes du TP

### Partie A — Analyse et `DOCUMENTATION.md`

```text
Tu es développeur web senior. Analyse l'intégralité du site web présent dans le dossier courant et rédige un fichier DOCUMENTATION.md à la racine du projet.

Règles impératives :
  - Base-toi UNIQUEMENT sur le code réellement présent. N'invente rien : si une information manque, indique-le explicitement.
  - Écris en français, au format Markdown, avec une table des matières en haut du document.
  - Utilise un ton professionnel et des phrases courtes.

Plan attendu du document :
  1. Présentation générale du site (à quoi il sert, fonctionnalités principales).
  2. Stack technique (langages, versions, serveur, stockage des données, bibliothèques).
  3. Arborescence du projet (dossiers et fichiers importants, avec leur rôle).
  4. Points d'entrée et routage (comment une URL est traitée par le site).
  5. Stockage des données : indique où et comment les données sont stockées (à ce stade, le plus souvent des fichiers JSON). Si le site utilise une base de données, décris-la (tables, colonnes, relations, requêtes).
  6. Authentification, sessions et sécurité.
  7. Front-end (HTML, CSS, JavaScript, thème clair/sombre...).
  8. Intégrations externes (API, envoi d'e-mails, services tiers...).
  9. Configuration (fichiers de configuration, variables, constantes).
  10. Limites connues et risques : bugs potentiels, failles de sécurité, absence de tests, points fragiles à corriger en priorité.

Écris directement le fichier DOCUMENTATION.md.
```

### Partie C — Plan d'améliorations `TODO_LIST.md`

```text
Lis le fichier DOCUMENTATION.md présent à la racine du projet et génère un fichier TODO_LIST.md à la racine.

Contexte : je suis étudiant en BTS SIO 1re année. Les améliorations doivent être à ma portée et réalisables dans le cadre de mes TP.

Environnement imposé (à respecter absolument) :
  - Le site tourne uniquement en local sur WAMP (Apache + PHP + MySQL sous Windows).
  - Ne propose AUCUN serveur distant, VPS, Docker, Nginx, PHP-FPM, déploiement automatisé ni nom de domaine réel.
  - N'impose AUCUNE nouvelle dépendance (Composer, npm, framework) sans le signaler explicitement comme "sous accord du professeur".
  - Aucun paiement réel : toute fonctionnalité de paiement doit être une SIMULATION (aucune passerelle bancaire, aucune donnée de carte).
  - Stockage des données : elles sont actuellement dans des fichiers JSON. L'absence de base de données n'est PAS un défaut ; ne la signale pas comme une erreur.
  - Tu peux proposer, comme évolution optionnelle, un stockage en base SQLite (intégrée à PHP sous WAMP, aucune dépendance à installer).
  - Les actions doivent être adaptées à mon niveau : privilégie le simple et le concret.

Contenu attendu :
  - Organise les actions par thème (sécurité, stockage des données, qualité du code, front-end, conformité/RGPD, documentation, exploitation locale...).
  - Pour chaque action, indique : un titre clair, une priorité (P0 = critique, P1 = important, P2 = optionnel), un niveau de complexité (simple / moyen / complexe) et un critère d'acceptation vérifiable.
  - Ajoute une section "Définition de Terminé" : ce qui doit être vrai pour qu'une tâche soit considérée comme terminée.
  - Ajoute un séquencement par jalons (étapes), du plus urgent au moins urgent.
  - Vouvoie-moi et explique brièvement les termes techniques.

Écris directement le fichier TODO_LIST.md.
```

### Partie E — Évolution du site

```text
Lis le fichier TODO_LIST.md et fais évoluer le site pour mettre en œuvre les tâches, en commençant par les priorités P0.

Règles :
  - Traite les tâches UNE PAR UNE, de la plus prioritaire à la moins prioritaire.
  - Avant chaque tâche : explique ce que tu vas faire et quels fichiers tu vas modifier.
  - Après chaque tâche : indique précisément comment je peux la tester dans mon navigateur (WAMP local).
  - Le site doit rester fonctionnel à tout moment.
  - Contraintes : environnement WAMP local ; aucun paiement réel (simulation uniquement) ; aucune nouvelle dépendance sans mon accord ; modifications adaptées à mon niveau.
  - Ne passe à la tâche suivante qu'après ma validation.

Commence par la première tâche P0.
```

---

## 2. Consignes de cadrage et de correction

Décisions données à l'agent au fil des échanges (reprises dans `AGENTS.md` et les ADR de `docs/adr/`) :

| Sujet | Consigne donnée | Trace |
|---|---|---|
| Règles de travail | Appliquer KISS, pas de régression, pas de commentaire inutile, pas de dépendance sans accord, requêtes préparées, `htmlspecialchars()` | `AGENTS.md` |
| Outillage | Pas de Composer, PHPUnit ni PHPStan : un lanceur de tests en PHP pur et `php -l` | [ADR 0004](docs/adr/0004-outillage-sans-dependance.md) |
| Base de données | Ne jamais relancer de script destructif sur la base de développement ; passer par des migrations | [ADR 0008](docs/adr/0008-migrations-sql-maison.md) |
| CSS | Accord pour l'exécutable autonome de Tailwind (sans Node) au jalon J3 | `TODO_LIST.md` action 7.1 |
| Rythme | Un jalon à la fois, résumé puis validation avant le suivant ; petits commits | historique git |
| Mise au format du TP | « faire le tp 2bis que je t'ai donné » (avec l'énoncé collé) | ce fichier, commit `docs:` du 15/10/2026 |

---

## 3. Vérifications faites sur le travail de l'agent

- Chaque affirmation de `DOCUMENTATION.md` a été relue contre le code ; les écarts trouvés ont été corrigés.
- `TODO_LIST.md` a été contrôlé : aucun serveur distant, Docker ou déploiement automatisé ; paiement uniquement simulé ; outils externes marqués « sous accord du professeur » ou écartés.
- Après chaque jalon : `bin\lint.bat`, `bin\test.bat`, `bin\coverage.bat`, puis test manuel dans le navigateur sur `http://localhost/cfai/`.
- Esprit critique : certaines propositions de l'agent ont été refusées et justifiées par écrit (exceptions typées, PHPStan, Composer, Playwright) — voir les ADR.
