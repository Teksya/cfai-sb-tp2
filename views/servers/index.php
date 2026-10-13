<section class="px-4 py-10 sm:px-8 sm:py-14">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Catalogue<br><span class="text-faint">des serveurs.</span></h1>
    <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-muted">Choisissez votre jeu et louez au mois.</p>
        <label data-js-only class="flex w-full items-center gap-3 rounded-lg border border-line-strong bg-bg px-3 focus-within:border-faint sm:max-w-sm">
            <span class="icon text-xl text-faint">search</span>
            <input type="search" data-search-input placeholder="Rechercher un jeu, une ville…" aria-label="Rechercher un serveur" class="min-h-11 w-full min-w-0 bg-transparent text-sm text-fg outline-none placeholder:text-faint">
        </label>
    </div>
</section>

<section class="border-t border-line px-4 py-8 sm:px-8">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($servers as $server): ?>
            <?php require ROOT_PATH . '/views/partials/server-card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
