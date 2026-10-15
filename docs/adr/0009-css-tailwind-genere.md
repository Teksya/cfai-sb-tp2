# 0009 — CSS Tailwind généré à l'avance, sans Node

- **Date** : 2026-10-15
- **Statut** : Acceptée — remplace, dans [0006](0006-en-tetes-de-securite-en-php.md), l'exception de CSP accordée à Tailwind

## Contexte

Tailwind était compilé dans le navigateur par le script `@tailwindcss/browser` chargé depuis jsDelivr. Conséquences : pages sans mise en forme sans JavaScript, dépendance à un CDN tiers sans empreinte SRI, et CSP obligée d'autoriser jsDelivr pour les scripts et `'unsafe-inline'` pour les styles. Le CLI Tailwind classique exige Node et `npm`, exclus par [0001](0001-php-natif-sans-framework.md).

## Décision

- Le CSS est généré par l'**exécutable autonome** officiel de Tailwind (`tailwindcss-windows-x64.exe`, même version 4.3.3 que le CDN), un seul fichier sans Node. Utilisation acceptée par le professeur.
- Source : `resources/app.css` (contenu des anciennes balises `<style>` du layout). Sortie minifiée : `public/assets/css/app.css`, **versionnée**, pour que le site fonctionne sans l'outil (WAMP neuf, CI).
- L'exécutable (≈ 110 Mo) n'est **pas versionné** (`bin/tailwindcss.exe` dans `.gitignore`) ; `bin\css.bat` indique où le télécharger s'il manque. Sa somme SHA-256 est comparée à celle publiée avec la release.
- La CSP retire jsDelivr et `'unsafe-inline'` ; le seul `style` en ligne (barre de progression d'une location) devient une balise `<progress>`.

## Conséquences

- ✅ Pages mises en forme sans JavaScript, aucun script tiers, CSP sans `unsafe-inline`.
- ✅ Plus de compilation à chaque visite : le navigateur reçoit un fichier de 30 Ko.
- ✅ Un test vérifie la CSP, le chargement du CSS et l'absence de style en ligne dans les vues.
- ⚠️ Toute nouvelle classe Tailwind exige de relancer `bin\css.bat` et de commiter `app.css`.
