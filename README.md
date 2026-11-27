# 🎮 Spawnly (cfai-tp2-sb-site)

Bienvenue sur le dépôt de **Spawnly**, un site de location de serveurs de jeux (Minecraft, Valheim, Rust, Counter-Strike 2, ARK, Palworld) réalisé en PHP sans framework pour le TP2 du CFAI.

> 🦖 Le design s'inspire du nouveau site de [Pterodactyl](https://pterodactyl.io/) : fond sombre, bordures fines, données en police mono, pastilles de statut lumineuses. Tout le code est écrit pour ce projet.

| Où ? | Quoi ? |
| --- | --- |
| [Ce dépôt](https://github.com/Teksya/cfai-tp2-sb-site) | Le code du site |
| http://localhost/cfai/ | Le site en local, avec WampServer |
| [AGENTS.md](AGENTS.md) | Les règles du projet : KISS, sécurité, langue, commits |
| [database/](database/) | Les migrations de la base et les 6 offres de démo (`seed.sql`) |
| [DOCUMENTATION.md](DOCUMENTATION.md) | La documentation technique et les limites connues (TP 2bis) |
| [TODO_LIST.md](TODO_LIST.md) | Le plan d'améliorations P0 / P1 / P2 par jalons (TP 2bis) |
| [PROMPTS.md](PROMPTS.md) | Les consignes données à l'agent IA (TP 2bis) |

### 📚 Concept du projet

Un client choisit un serveur dans le catalogue, crée son compte, puis loue le serveur de 1 à 12 mois. Son espace lui montre ses locations, l'adresse de connexion à donner à ses amis, le temps restant, et lui permet de résilier en un clic.

> 🧪 C'est un projet d'école : le paiement est simulé et les serveurs n'existent pas. Les adresses de connexion se terminent en `.spawnly.test`, un domaine réservé qui ne mène nulle part.

### 🚀 Fonctionnalités

- **Catalogue** : 6 offres avec processeur, mémoire, stockage, joueurs max, port et datacenter. Recherche instantanée par jeu ou par ville.
- **Stock** : chaque offre a un nombre de serveurs. Une location en prend un, une résiliation le rend. « Rupture de stock » quand il n'en reste plus.
- **Inscription et connexion** sur une seule page, avec des onglets.
- **Code par e-mail** à 6 chiffres pour confirmer l'adresse à l'inscription. Il expire en 10 minutes, avec 5 essais maximum et un renvoi par minute au plus.
- **Mot de passe oublié** : un code par e-mail, puis le nouveau mot de passe. La réponse est la même que l'adresse existe ou non.
- **Double authentification** par e-mail, activable dans le profil.
- **Profil** : modifier son nom et son mot de passe.
- **Locations** : détail avec adresse de connexion à copier, barre de progression de la période, prix mensuel × durée, et résiliation.
- **Espace client** : locations actives, total dépensé, prochaine échéance.
- **E-mails** par SMTP (réglé dans le panel) ou, à défaut, Mailjet : code, bienvenue, confirmation de location, résiliation.
- **Panel admin** (`/admin`, comptes au rôle `admin`) avec quatre modules :
  - **Utilisateurs** : liste des comptes, passage admin / utilisateur, suppression d'un compte sans location ;
  - **Mot de passe** : définir un nouveau mot de passe pour un utilisateur ;
  - **E-mails** : configuration du serveur SMTP (le mot de passe n'est jamais réaffiché) et e-mail de test ;
  - **Maintenance** : fermer le site aux visiteurs avec un message ; connexion et administrateurs restent ouverts.
  
  Chaque action est inscrite dans le journal d'audit.
- **Thème sombre et clair** : suit le réglage du système, bascule dans l'en-tête, choix mémorisé dans le navigateur.
- **Animations de l'accueil** :
  - la console s'écrit ligne par ligne ;
  - les compteurs montent ;
  - les jeux défilent en bande ;
  - les sections apparaissent au défilement ;
  - une rue en pixel art isométrique illustre l'isolation des serveurs (voir plus bas).
- **Accessibilité** : les animations sont coupées avec `prefers-reduced-motion`, le site est utilisable au clavier et s'affiche sur mobile.

### 🏘️ « Voisins bruyants, sous contrôle »

Trois maisons représentent trois serveurs. La fête passe de l'une à l'autre toutes les 9 secondes, ou au clic. La maison qui reçoit la fête monte à son quota de processeur, tandis que les jauges de ses voisines restent au repos.

- Scène en pixel art isométrique, dessinée sur un `<canvas>` de 224 × 156 px puis agrandie avec `image-rendering: pixelated`.
- Maisons tirées au hasard à chaque chargement : taille, étages, fenêtres, couleurs, cheminée, buissons.
- La fête se voit de l'intérieur : vitres colorées, éclats de boule à facettes, silhouettes qui dansent.
- Nuit étoilée en thème sombre, plein jour en thème clair.
- L'animation s'arrête quand la scène n'est plus à l'écran.

### 📸 Aperçu

| Accueil | Voisins bruyants |
| :---: | :---: |
| <img src="docs/screenshots/accueil.jpg" width="400" alt="Accueil de Spawnly"> | <img src="docs/screenshots/voisins-bruyants.jpg" width="400" alt="Rue isométrique des voisins bruyants"> |

### 🔍 Jusqu'où va le projet

- Le panel ne gère pas encore le catalogue : le stock se modifie dans phpMyAdmin (colonne `servers.stock`).
- Le premier administrateur se crée dans phpMyAdmin : `UPDATE users SET role = 'admin' WHERE email = '…';`.
- On ne peut pas encore changer d'adresse e-mail.
- La résiliation est immédiate et sans remboursement, puisque le paiement est simulé.

## 🛠️ Lancer en local

Il te faut [WampServer](https://www.wampserver.com/) avec PHP 8.3 et MySQL 8.4.

1. Copie `config/config.example.php` en `config/config.php`, puis renseigne la base et, si tu veux de vrais e-mails, les clés Mailjet.
2. Crée la base et ses tables, puis ajoute les offres de démo :

```bash
bin\migrate.bat
```

```bash
bin\migrate.bat seed
```

3. Rends le dossier `public/` accessible dans `www` avec un lien (PowerShell) :

```powershell
New-Item -ItemType Junction -Path C:\wamp64\www\cfai -Target "$PWD\public"
```

4. Ouvre http://localhost/cfai/.

> 🗃️ `bin\migrate.bat` n'applique que les migrations manquantes : tu peux le relancer après chaque `git pull` sans perdre tes données. `bin\migrate.bat fresh`, lui, **supprime toutes les tables** avant de tout recréer.

| Réglage dans `config/config.php` | Rôle |
| --- | --- |
| `db` | Hôte, port, nom de la base, utilisateur, mot de passe |
| `app_url` | Adresse du site, utilisée dans les liens des e-mails |
| `mail.api_key`, `mail.api_secret` | Clés de l'API Mailjet (offre gratuite) |
| `mail.from_email`, `mail.from_name` | Expéditeur, sur un domaine validé dans Mailjet |

> 📬 Sans clé Mailjet, aucun e-mail ne part : son contenu, code compris, est écrit dans `logs/app-AAAA-MM-JJ.log`. C'est pratique pour tester en local. Les erreurs du site arrivent dans le même fichier.

### 🧪 Tests et lint

Aucune dépendance à installer : les scripts utilisent le PHP de WAMP (et son Xdebug pour la couverture).

```bash
bin\test.bat
```

```bash
bin\coverage.bat
```

```bash
bin\lint.bat
```

Les tests utilisent une base dédiée, `game_hosting_test`, vidée avant chaque test, et le serveur PHP intégré sur `127.0.0.1:8765` : ta base `game_hosting` n'est jamais touchée et aucun e-mail ne part. Les mêmes tests tournent sur GitHub Actions à chaque push.

### 🌐 Ouvrir le site au réseau local

Par défaut, WampServer refuse les autres postes (erreur 403). Pour ouvrir uniquement `/cfai`, ajoute ce bloc dans la `<VirtualHost>` de `C:\wamp64\bin\apache\apache2.4.65\conf\extra\httpd-vhosts.conf`, puis redémarre Apache :

```apache
<Location "/cfai">
  Require all granted
</Location>
```

phpMyAdmin et le reste de `www` restent accessibles uniquement en local.

## ⚙️ Comment ça marche

1. **Point d'entrée unique** : `.htaccess` envoie toutes les requêtes vers `public/index.php`, qui charge les routes et appelle le bon contrôleur.
2. **Pages** (`routes/web.php`) rendues en PHP dans `views/`, avec `layout.php` autour.
3. **API JSON** (`routes/api.php`) : les formulaires sont envoyés en JSON par `app.js`, et l'API répond `{ redirect }`, `{ message }` ou `{ error }`. Sans JavaScript, les mêmes formulaires partent en POST classique et l'API redirige vers la bonne page.
4. **Sécurité** :
   - requêtes SQL préparées (PDO) ;
   - affichage échappé avec `e()` ;
   - mots de passe hachés en Argon2id, codes hachés ;
   - jeton CSRF exigé sur toutes les requêtes `POST` ;
   - en-têtes de sécurité, dont une politique de contenu (CSP) qui bloque tout script non prévu ;
   - identifiant de session régénéré à la connexion ;
   - cookie `HttpOnly` et `SameSite=Lax`, `Secure` dès que le site est en HTTPS ;
   - actions sensibles (mot de passe, double authentification, résiliation) inscrites dans une table d'audit ;
   - connexion freinée après 5 échecs sur un compte ou 20 depuis une même IP ;
   - stock vérifié et location créée dans une même transaction, avec verrou sur le serveur ;
   - une location n'est visible que par son propriétaire.
5. **E-mails** : `src/Mailer.php` appelle l'API HTTP de Mailjet avec curl, sans librairie. Les certificats de Windows sont utilisés, car WAMP n'en fournit pas.

| Méthode | Route | Rôle |
| --- | --- | --- |
| `GET` | `/api/servers`, `/api/servers/{id}` | Catalogue et stock disponible |
| `GET` | `/api/me` | Utilisateur connecté |
| `POST` | `/api/auth/register`, `/api/auth/login`, `/api/auth/logout` | Compte |
| `POST` | `/api/auth/verify`, `/api/auth/resend` | Code reçu par e-mail |
| `POST` | `/api/auth/forgot-password`, `/api/auth/reset-password` | Mot de passe oublié |
| `GET` / `POST` | `/api/rentals` | Mes locations / louer un serveur |
| `GET` | `/api/rentals/{id}` | Détail d'une location |
| `POST` | `/api/rentals/{id}/cancel` | Résilier |
| `POST` | `/api/profile`, `/api/profile/password`, `/api/profile/two-factor` | Profil, mot de passe, double authentification |

### 🗂️ Structure du code

```text
.
├── public/                 Seul dossier exposé
│   ├── index.php           Point d'entrée
│   ├── .htaccess           Réécriture vers index.php
│   └── assets/js/          app.js (formulaires, thème, onglets) et home.js (animations de l'accueil)
├── routes/                 web.php (pages) et api.php (API JSON)
├── src/
│   ├── Router.php          Routes avec paramètres {id}
│   ├── Database.php        Connexion PDO
│   ├── Auth.php            Session de l'utilisateur
│   ├── Mailer.php          Envoi des e-mails (Mailjet)
│   ├── Logger.php          Journal dans logs/
│   ├── Migrator.php        Migrations de la base
│   ├── helpers.php         e(), url(), price(), view(), json(), csrfToken()…
│   ├── Controllers/        Pages, compte, profil, serveurs, locations
│   └── Models/             User, Server, Rental, VerificationCode, LoginAttempt, AuditLog
├── views/                  Templates PHP : pages, partials, e-mails, erreurs 404 et 500
├── config/                 config.example.php (config.php est ignoré par git), config.test.php
├── database/
│   ├── migrations/         Évolutions du schéma, une par fichier (up / down)
│   └── seed.sql            Offres de démo
├── tests/                  Tests lancés par run.php sur la base game_hosting_test
├── bin/                    migrate.bat, test.bat, coverage.bat et lint.bat
├── logs/                   Journal du site, un fichier par jour (ignoré par git)
├── docs/adr/               Décisions d'architecture
└── docs/screenshots/       Captures du README
```

### 🧰 Sous le capot

| Besoin | Solution |
| --- | --- |
| Serveur | WampServer : Apache 2.4, PHP 8.3, MySQL 8.4 |
| Styles | [Tailwind CSS 4](https://tailwindcss.com/), CSS généré par son exécutable autonome (`bin\css.bat`, sans Node) |
| Polices | Mona Sans et JetBrains Mono (Google Fonts) |
| Icônes | [Material Symbols](https://fonts.google.com/icons) |
| E-mails | [API Mailjet v3.1](https://dev.mailjet.com/email/guides/send-api-v31/) |
| Animations | JavaScript sans librairie et `<canvas>` 2D |
