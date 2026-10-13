# 0002 — Modèles à méthodes statiques, sans ORM

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

Les accès à la base sont peu nombreux et connus à l'avance. Un ORM (Doctrine, Eloquent) ajouterait une dépendance et cacherait le SQL réellement exécuté.

## Décision

Chaque table a une classe `final` dans `src/Models/` dont les méthodes statiques contiennent le SQL, toujours en requêtes préparées PDO, et renvoient des tableaux associatifs. Les colonnes calculées (`available`, `state`) sont écrites une fois dans une constante `QUERY`.

## Conséquences

- ✅ Le SQL est lisible et optimisable directement (index vérifiés avec `EXPLAIN`).
- ✅ Les requêtes préparées sont la seule façon d'écrire une requête : pas d'injection SQL possible par concaténation.
- ⚠️ Pas d'objets métier : les données circulent en tableaux, sans typage par champ.
- ⚠️ Le passage de transaction (`Rental::create`) est écrit à la main.
