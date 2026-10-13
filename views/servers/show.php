<section class="px-4 py-10 sm:px-8">
    <a href="<?= e(url('/servers')) ?>" class="text-sm text-muted transition-colors hover:text-fg">← Tous les serveurs</a>
    <div class="mt-6 flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-xl border border-line bg-surface">
            <span class="icon text-3xl text-accent"><?= e($server['icon']) ?></span>
        </span>
        <div>
            <p class="font-mono text-sm text-faint"><?= e($server['game']) ?> · :<?= (int) $server['port'] ?></p>
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl"><?= e($server['name']) ?></h1>
        </div>
    </div>
    <p class="mt-6 max-w-2xl text-muted"><?= e($server['description']) ?></p>
</section>

<section class="grid border-t border-line lg:grid-cols-3">
    <dl class="grid grid-cols-2 gap-px bg-line lg:col-span-2">
        <?php foreach ([
            ['processeur', e($server['cpu'])],
            ['mémoire vive', (int) $server['ram_gb'] . ' Go'],
            ['stockage ssd', (int) $server['storage_gb'] . ' Go'],
            ['joueurs max', (int) $server['slots']],
            ['datacenter', e($server['datacenter'])],
            ['port par défaut', (int) $server['port']],
        ] as [$label, $value]): ?>
            <div class="bg-bg p-6">
                <dt class="font-mono text-xs text-faint"><?= $label ?></dt>
                <dd class="mt-2 text-lg"><?= $value ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <aside class="border-t border-line p-6 sm:p-8 lg:border-t-0 lg:border-l">
        <p class="font-mono text-xs text-faint">prix</p>
        <p class="mt-2"><span class="text-4xl font-semibold"><?= price($server['price_per_month']) ?></span><span class="text-faint"> / mois</span></p>

        <?php if ($server['available'] < 1): ?>
            <p class="mt-4 flex items-center gap-2 font-mono text-sm text-danger"><span class="status-dot"></span>Rupture de stock, revenez bientôt</p>
        <?php else: ?>
            <p class="mt-4 flex items-center gap-2 font-mono text-sm text-ok"><span class="status-dot"></span><?= (int) $server['available'] ?> en stock</p>

            <?php if (\App\Auth::check()): ?>
                <?php $flash = flash('/rentals'); ?>
                <form data-api-form action="<?= e(url('/api/rentals')) ?>" method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="server_id" value="<?= (int) $server['id'] ?>">
                    <label for="months" class="label mt-6">Durée de location</label>
                    <select id="months" name="months" class="input">
                        <?php for ($month = 1; $month <= 12; $month++): ?>
                            <option value="<?= $month ?>"><?= $month ?> mois · <?= price($server['price_per_month'] * $month) ?></option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn btn-primary mt-4 w-full">Louer ce serveur</button>
                    <p data-form-error class="<?= isset($flash['error']) ? '' : 'hidden ' ?>mt-3 text-sm text-danger"><?= e($flash['error'] ?? '') ?></p>
                </form>
            <?php else: ?>
                <p class="mt-6 text-sm text-muted">Connectez-vous pour louer ce serveur.</p>
                <a href="<?= e(url('/login')) ?>" class="btn btn-primary mt-4 w-full">Se connecter</a>
            <?php endif; ?>
        <?php endif; ?>

        <p class="mt-6 text-xs text-faint">Sans engagement · résiliable à tout moment depuis votre espace.</p>
    </aside>
</section>

<section class="border-t border-line px-4 py-10 sm:px-8">
    <h2 class="text-2xl font-semibold tracking-tight">Inclus<br><span class="text-faint">dans chaque offre.</span></h2>
    <ul class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2">
        <?php foreach ([
            'Protection anti-DDoS permanente',
            'Sauvegarde quotidienne de votre monde',
            'Console et accès aux fichiers',
            'Installation automatique du jeu',
            'Hébergement en Europe',
            'Support par e-mail 7j/7',
        ] as $feature): ?>
            <li class="flex items-center gap-3 text-muted">
                <span class="icon text-xl text-ok">check_circle</span>
                <?= e($feature) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
