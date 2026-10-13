<?php

use App\Auth;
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
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.3.3"></script>
    <style type="text/tailwindcss">
        @custom-variant dark (&:where([data-theme=dark], [data-theme=dark] *));
        @custom-variant light (&:where([data-theme=light], [data-theme=light] *));

        @theme {
            --font-sans: "Mona Sans", system-ui, sans-serif;
            --font-mono: "JetBrains Mono", ui-monospace, monospace;
            --color-bg: var(--bg);
            --color-surface: var(--surface);
            --color-raised: var(--raised);
            --color-line: var(--line);
            --color-line-strong: var(--line-strong);
            --color-fg: var(--fg);
            --color-muted: var(--muted);
            --color-faint: var(--faint);
            --color-accent: var(--accent);
            --color-ok: var(--ok);
            --color-warn: var(--warn);
            --color-danger: var(--danger);
            --color-violet: var(--violet);
        }

        @layer components {
            .btn {
                @apply inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg px-4 text-sm font-medium transition-colors;
            }
            .btn-primary {
                @apply bg-accent text-white hover:bg-accent/85;
            }
            .btn-ghost {
                @apply border border-line-strong text-fg hover:bg-raised;
            }
            .btn-danger {
                @apply border border-line-strong text-danger hover:bg-danger/10;
            }
            .card {
                @apply rounded-xl border border-line bg-surface;
            }
            .label {
                @apply mb-2 block text-sm text-muted;
            }
            .input {
                @apply w-full rounded-lg border border-line-strong bg-bg px-3.5 py-2.5 text-fg placeholder:text-faint focus:border-accent focus:outline-none;
            }
            .link {
                @apply underline decoration-faint underline-offset-4 transition-colors hover:text-fg hover:decoration-accent;
            }
            .status-dot {
                @apply inline-block size-2 shrink-0 rounded-full bg-current;
                box-shadow: 0 0 10px currentColor;
            }
            /* Classe à nous plutôt que .material-symbols-outlined : celle de Google n'est pas dans un layer et écraserait les utilitaires Tailwind (taille, hidden…). */
            .icon {
                font-family: "Material Symbols Outlined";
                font-weight: normal;
                font-style: normal;
                font-size: 1.5rem;
                line-height: 1;
                display: inline-block;
                white-space: nowrap;
                direction: ltr;
                font-feature-settings: "liga";
                font-variation-settings: "wght" 300;
                -webkit-font-smoothing: antialiased;
            }
        }
    </style>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0a0a0a;
            --surface: #111111;
            --raised: #191919;
            --line: #222222;
            --line-strong: #303030;
            --fg: #f5f5f5;
            --muted: #a3a3a3;
            --faint: #6b6b6b;
            --accent: #3d7bfd;
            --ok: #34d399;
            --warn: #f5a524;
            --danger: #fb7185;
            --violet: #a78bfa;
        }

        :root[data-theme="light"] {
            color-scheme: light;
            --bg: #fafafa;
            --surface: #ffffff;
            --raised: #f4f4f5;
            --line: #e5e5e5;
            --line-strong: #d4d4d4;
            --fg: #0a0a0a;
            --muted: #525252;
            --faint: #8a8a8a;
            --accent: #2563eb;
            --ok: #059669;
            --warn: #d97706;
            --danger: #e11d48;
            --violet: #7c3aed;
        }

        @keyframes marquee {
            to {
                transform: translateX(-50%);
            }
        }

        @keyframes drift {
            to {
                background-position: 160px 160px;
            }
        }

        @keyframes fade-up {
            from {
                opacity: 0;
                transform: translateY(0.5rem);
            }
        }

        html:not(.js) [data-js-only] {
            display: none;
        }

        .js [data-reveal] {
            opacity: 0;
            transform: translateY(1.25rem);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }

        .js [data-reveal].is-visible {
            opacity: 1;
            transform: none;
        }

        @media (prefers-reduced-motion: reduce) {
            .js [data-reveal] {
                opacity: 1;
                transform: none;
                transition: none;
            }
        }
    </style>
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
            <p class="font-mono text-xs">spawnly · v1.0</p>
        </div>
    </footer>

    <script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
