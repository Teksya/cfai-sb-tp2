# 0005 — Cookie de session `SameSite=Lax` plutôt que `Strict`

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

La feuille de route suggère `SameSite=Strict` sur les cookies sensibles. Le site n'a qu'un cookie : celui de session. Les e-mails envoyés contiennent des liens vers l'espace client (« Voir mes locations »).

## Décision

Le cookie de session reste en `SameSite=Lax`, avec `HttpOnly`, `Secure` dès que la requête arrive en HTTPS, et le mode strict des sessions (`session.use_strict_mode`). La protection CSRF est assurée par un jeton explicite exigé sur tous les POST (en-tête `X-CSRF-Token` ou champ `csrf`).

## Conséquences

- ✅ Un lien reçu par e-mail ouvre l'espace client sans redemander la connexion. En `Strict`, le navigateur n'enverrait pas le cookie lors de cette navigation venue d'un autre site : l'utilisateur arriverait déconnecté.
- ✅ `Lax` bloque déjà le cookie sur les POST venus d'un autre site ; le jeton CSRF ajoute une seconde barrière indépendante du navigateur.
