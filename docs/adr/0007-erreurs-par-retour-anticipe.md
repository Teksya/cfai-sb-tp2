# 0007 — Erreurs par retour anticipé, sans exceptions typées ni DTO

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

La feuille de route propose des exceptions typées (`ValidationException`, `NotFoundException`, `ConflictException`) converties en codes HTTP, et des objets de transfert typés (DTO) pour les entrées.

Dans Spawnly, chaque contrôleur valide ses entrées puis répond directement avec `json($data, $code)`. Cette fonction est typée `never` : elle termine la requête, et sert donc de retour anticipé. Elle gère aussi le cas du formulaire envoyé sans JavaScript (redirection 303 et message gardé en session).

## Décision

- Les erreurs prévues (validation 422, introuvable 404, conflit 409…) restent des retours anticipés `json([...], code)` dans les contrôleurs, au plus près de la règle métier qu'elles expriment.
- Les erreurs imprévues (exception PDO, bug) sont prises en charge par un gestionnaire unique (`set_exception_handler` dans `public/index.php`) : journal détaillé dans `logs/`, page 500 ou JSON 500 générique pour le visiteur.
- Pas de DTO : chaque action lit ses quelques champs avec un cast explicite (`(string) ($data['email'] ?? '')`, `(int) …`).
- Les valeurs fermées qui traversent plusieurs fichiers deviennent des `enum` PHP (`VerificationPurpose`).

## Conséquences

- ✅ Une action se lit de haut en bas, sans saut vers une classe d'exception ni un mapping central.
- ✅ Aucun détail technique n'atteint le visiteur ; tout est dans le journal.
- ⚠️ Un modèle ne peut pas signaler une erreur métier par exception : il renvoie `null` (ex. `Rental::create()` en rupture de stock) et le contrôleur décide du code HTTP.
- ⚠️ À réévaluer si les mêmes validations se répètent dans plus de trois actions.
