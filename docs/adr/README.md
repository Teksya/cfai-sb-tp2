# Décisions d'architecture (ADR)

Chaque fiche explique un choix structurant : le contexte, la décision et ce qu'elle implique. Une décision n'est jamais modifiée après coup : si elle change, une nouvelle fiche la remplace et l'ancienne passe au statut « Remplacée ».

| N° | Décision | Statut |
|---|---|---|
| [0001](0001-php-natif-sans-framework.md) | PHP natif, sans framework ni Composer | Acceptée |
| [0002](0002-modeles-statiques-sans-orm.md) | Modèles à méthodes statiques, sans ORM | Acceptée |
| [0003](0003-anti-enumeration-des-comptes.md) | Ne jamais révéler si une adresse est inscrite | Acceptée |
| [0004](0004-outillage-sans-dependance.md) | Tests, lint et couverture sans dépendance | Acceptée |
| [0005](0005-cookie-samesite-lax.md) | Cookie de session `SameSite=Lax` plutôt que `Strict` | Acceptée |
| [0006](0006-en-tetes-de-securite-en-php.md) | En-têtes de sécurité envoyés par PHP, CSP à nonce | Acceptée (exception Tailwind remplacée par 0009) |
| [0007](0007-erreurs-par-retour-anticipe.md) | Erreurs par retour anticipé, sans exceptions typées ni DTO | Acceptée |
| [0008](0008-migrations-sql-maison.md) | Migrations SQL maison, tables InnoDB explicites | Acceptée |
| [0009](0009-css-tailwind-genere.md) | CSS Tailwind généré à l'avance, sans Node | Acceptée |
