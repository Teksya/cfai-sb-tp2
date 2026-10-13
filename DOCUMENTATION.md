# Spawnly — Documentation technique

Spawnly est un site de **location de serveurs de jeux au mois** (Minecraft, Valheim, Rust, CS2, ARK, Palworld). Un visiteur parcourt le catalogue ; un utilisateur inscrit (e-mail vérifié) loue un serveur pour 1 à 12 mois, suit ses locations, les résilie et gère son profil (nom, mot de passe, double authentification par e-mail).

Ce document décrit comment le site est construit : stack, architecture, conventions, routes, API, base de données, sécurité, front-end et e-mails.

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
| Back-end | **PHP 8.3 natif** | Aucun framework, aucun Composer. Autoloader maison, `declare(strict_types=1)` partout |
| Base de données | **MySQL 8.4** | Accès via **PDO** uniquement, requêtes préparées, `utf8mb4` |
| Réécriture d'URL | Apache `mod_rewrite` | `public/.htaccess` envoie tout vers `index.php` |
| Sessions | Sessions PHP natives | Cookie `HttpOnly` + `SameSite=Lax` |
| E-mails | **Mailjet** API HTTP v3.1 | Appel direct avec **cURL**, pas de SDK |
| CSS | **Tailwind CSS v4** (build navigateur) | CDN `@tailwindcss/browser@4.3.3` (jsDelivr), config dans `<style type="text/tailwindcss">` |
| Polices | Google Fonts | **Mona Sans** (texte), **JetBrains Mono** (données), **Material Symbols Outlined** (icônes) |
| JavaScript | **Vanilla JS** (ES2020+) | Pas de framework, pas de bundler. `fetch`, `IntersectionObserver`, Canvas 2D |
| Thèmes | Variables CSS + `data-theme` | Sombre / clair, mémorisé dans `localStorage` |

Il n'y a **aucune dépendance installée** (pas de `composer.json`, pas de `package.json`). Les seules ressources externes sont les CDN Tailwind et Google Fonts côté navigateur, et l'API Mailjet côté serveur.

---

## 2. Installation et lancement
