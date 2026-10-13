# 0008 — Migrations SQL maison, tables InnoDB explicites

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

`database/schema.sql` supprimait et recréait toutes les tables : impossible de faire évoluer une base sans perdre ses données. Phinx résoudrait le problème mais ajoute Composer ([0004](0004-outillage-sans-dependance.md)).

En plus, le `my.ini` de WAMP crée les tables en **MyISAM** par défaut : les transactions, les verrous de ligne et les clés étrangères (dont `ON DELETE CASCADE`) étaient silencieusement ignorés.

## Décision

- Une migration = un fichier SQL `database/migrations/NNN_description.sql` avec une section `-- migrate:up` et une section `-- migrate:down`.
- `App\Migrator` applique les fichiers dans l'ordre et note chaque nom dans la table `migrations`. `bin\migrate.bat` expose `up`, `rollback`, `seed` et `fresh`.
- La migration `001_initial_schema` reprend le schéma existant avec `CREATE TABLE IF NOT EXISTS` : sur une base créée par l'ancien `schema.sql`, elle ne fait rien et sert de point de départ.
- Les données de démonstration sont dans `database/seed.sql` (`INSERT IGNORE` avec des identifiants fixes : relançable sans doublon).
- Toute table est créée avec `ENGINE = InnoDB` explicitement.
- Une migration déjà appliquée n'est jamais modifiée : on en ajoute une nouvelle.

## Conséquences

- ✅ La base de développement évolue sans perte de données ; la base de test est recréée par les mêmes migrations, et un test vérifie que toutes sont réversibles.
- ⚠️ MySQL valide automatiquement chaque instruction de structure (`CREATE`, `ALTER`) : une migration qui échoue au milieu n'est pas annulée d'elle-même. Les migrations restent donc courtes, et la section `down` permet de revenir en arrière.
- ⚠️ `rollback` de `001_initial_schema` supprime toutes les tables : à réserver au poste de développement, comme `fresh`.
