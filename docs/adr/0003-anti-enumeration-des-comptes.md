# 0003 — Ne jamais révéler si une adresse est inscrite

- **Date** : 2026-10-13
- **Statut** : Acceptée

## Contexte

Savoir qu'une adresse a un compte aide un attaquant : hameçonnage ciblé, essais de mots de passe. Trois endroits peuvent le trahir : la connexion, le mot de passe oublié et le blocage anti-force brute.

## Décision

- **Connexion** : un seul message, « Email ou mot de passe incorrect. », que l'adresse existe ou non.
- **Mot de passe oublié** : pour une adresse inconnue, on crée quand même un parcours en session (`pending` avec `user_id = null`). La page, le bouton « Renvoyer » et la saisie du code répondent exactement comme pour un vrai compte ; le code est simplement toujours refusé.
- **Anti-force brute** : les échecs sont comptés pour l'adresse saisie, inscrite ou non ; une adresse inconnue est donc bloquée comme une vraie.

## Conséquences

- ✅ Aucune réponse ne permet de distinguer une adresse inscrite d'une autre.
- ⚠️ À l'inscription, « Cet email est déjà utilisé » reste affiché : le cacher obligerait à valider l'inscription par e-mail avant de dire quoi que ce soit, ce qui complique le parcours pour un gain faible.
