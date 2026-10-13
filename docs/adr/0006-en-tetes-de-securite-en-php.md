# 0006 — En-têtes de sécurité envoyés par PHP, CSP à nonce

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

La feuille de route place les en-têtes de sécurité dans `public/.htaccess`. Or les tests tournent sur le serveur PHP intégré, qui ignore `.htaccess`, et le site doit rester déplaçable vers un autre serveur web. Par ailleurs, le layout contient un petit script en ligne (thème appliqué avant l'affichage) et Tailwind est compilé dans le navigateur depuis son CDN.

## Décision

- Les en-têtes (`Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, et `Strict-Transport-Security` en HTTPS seulement) sont envoyés par `public/index.php`.
- Le script en ligne est autorisé par un **nonce** tiré au hasard à chaque requête, plutôt que par une empreinte (hash) : l'empreinte changerait dès que git convertit les fins de ligne en CRLF sous Windows, et la CSP bloquerait alors le script.
- Tant que Tailwind est compilé dans le navigateur, la CSP autorise `https://cdn.jsdelivr.net` pour les scripts et `'unsafe-inline'` pour les styles (Tailwind injecte ses propres balises `<style>`).

## Conséquences

- ✅ Les en-têtes sont vérifiés par la suite de tests et identiques sous Apache, sous le serveur intégré ou ailleurs.
- ✅ Aucun script en ligne ne peut s'exécuter sans le nonce : `script-src` ne contient ni `unsafe-inline` ni `unsafe-eval`.
- ⚠️ Les fichiers statiques servis directement par Apache (`app.js`, `home.js`) ne reçoivent pas ces en-têtes.
- ⚠️ `style-src 'unsafe-inline'` sera retiré quand le CSS sera généré à l'avance (jalon J3).
