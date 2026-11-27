<?php

use App\Auth;
use App\Models\Setting;

$isAdmin = Auth::isAdmin();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($title) ?> · Spawnly</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%233d7bfd'/><path d='M9 22 16 9l7 13z' fill='white'/></svg>">
    <script nonce="<?= e(CSP_NONCE) ?>">
        document.documentElement.classList.add('js');
        document.documentElement.dataset.theme = localStorage.getItem('theme') ?? (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mona+Sans:wght@400..700&family=JetBrains+Mono:wght@400;500&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=block">
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body class="flex min-h-screen flex-col bg-bg font-sans text-fg antialiased" data-base="<?= e(BASE_PATH) ?>">
    <header class="sticky top-0 z-50 border-b border-line bg-bg/85 backdrop-blur-md">
        <nav class="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 sm:px-8">
            <a href="<?= e(url('/')) ?>" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                <span class="icon text-accent">sports_esports</span>
                Spawnly
            </a>
            <a href="<?= e(url('/servers')) ?>" class="text-sm text-muted transition-colors hover:text-fg">Serveurs</a>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" data-theme-toggle data-js-only aria-label="Changer de thème" title="Changer de thème" class="btn btn-ghost w-10 px-0">
                    <span class="icon text-xl light:hidden">light_mode</span>
                    <span class="icon text-xl dark:hidden">dark_mode</span>
                </button>
                <?php if (Auth::check()): ?>
                    <?php if ($isAdmin): ?>
                        <a href="<?= e(url('/admin')) ?>" class="btn btn-ghost"><span class="icon text-lg">admin_panel_settings</span>Admin</a>
                    <?php endif; ?>
                    <a href="<?= e(url('/rentals')) ?>" class="btn btn-ghost">Mon espace</a>
                    <form action="<?= e(url('/api/auth/logout')) ?>" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <button type="submit" class="btn text-muted hover:text-fg">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('/login')) ?>" class="btn btn-ghost">Connexion</a>
                    <a href="<?= e(url('/register')) ?>" class="btn btn-primary">Inscription</a>
                <?php endif; ?>
            </div>
        </nav>
        <?php if ($isAdmin && Setting::get('maintenance') === '1'): ?>
            <p class="border-t border-warn/30 bg-warn/10 px-4 py-2 text-center text-sm text-warn">
                Mode maintenance actif : les visiteurs voient la page de maintenance.
                <a href="<?= e(url('/admin/maintenance')) ?>" class="link">Gérer</a>
            </p>
        <?php endif; ?>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 border-x border-line">
        <?= $content ?>
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto grid max-w-6xl gap-10 border-x border-line px-4 py-12 sm:grid-cols-2 sm:px-8 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <a href="<?= e(url('/')) ?>" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                    <span class="icon text-accent">sports_esports</span>
                    Spawnly
                </a>
                <p class="mt-3 max-w-[30ch] text-sm text-muted">Serveurs de jeux loués au mois, hébergés en Europe et résiliables à tout moment.</p>
            </div>
            <nav aria-label="Serveurs">
                <p class="flex items-center gap-2 text-sm"><span class="status-dot text-accent"></span>Serveurs</p>
                <ul class="mt-4 space-y-2 text-sm text-muted">
                    <li><a href="<?= e(url('/servers')) ?>" class="hover:text-fg">Catalogue</a></li>
                    <li><a href="<?= e(url('/')) ?>#faq" class="hover:text-fg">Questions fréquentes</a></li>
                </ul>
            </nav>
            <nav aria-label="Compte">
                <p class="flex items-center gap-2 text-sm"><span class="status-dot text-ok"></span>Compte</p>
                <ul class="mt-4 space-y-2 text-sm text-muted">
                    <?php if (Auth::check()): ?>
                        <li><a href="<?= e(url('/rentals')) ?>" class="hover:text-fg">Mes locations</a></li>
                        <li><a href="<?= e(url('/profile')) ?>" class="hover:text-fg">Profil</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('/login')) ?>" class="hover:text-fg">Connexion</a></li>
                        <li><a href="<?= e(url('/register')) ?>" class="hover:text-fg">Inscription</a></li>
                        <li><a href="<?= e(url('/forgot-password')) ?>" class="hover:text-fg">Mot de passe oublié</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div>
                <p class="flex items-center gap-2 text-sm"><span class="status-dot text-violet"></span>Datacenters</p>
                <ul class="mt-4 space-y-2 font-mono text-sm text-muted">
                    <li>Paris</li>
                    <li>Francfort</li>
                    <li>Londres</li>
                    <li>Amsterdam</li>
                </ul>
            </div>
        </div>
        <div class="mx-auto flex max-w-6xl flex-col gap-2 border-x border-t border-line px-4 py-5 text-sm text-faint sm:flex-row sm:justify-between sm:px-8">
            <p>© <?= date('Y') ?> Spawnly · Serveurs de jeux loués au mois</p>
            <nav aria-label="Informations légales" class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="<?= e(url('/legal')) ?>" class="hover:text-fg">Mentions légales</a>
                <a href="<?= e(url('/terms')) ?>" class="hover:text-fg">CGU / CGV</a>
                <a href="<?= e(url('/privacy')) ?>" class="hover:text-fg">Confidentialité</a>
                <span class="font-mono text-xs">spawnly · v1.0</span>
            </nav>
        </div>
    </footer>

    <script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
