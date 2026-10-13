<a href="<?= e(url('/servers/' . $server['id'])) ?>" data-server-card data-search="<?= e(strtolower($server['name'] . ' ' . $server['game'] . ' ' . $server['datacenter'])) ?>" class="card group flex flex-col p-5 transition-colors hover:border-line-strong hover:bg-raised">
    <div class="flex items-center justify-between">
        <span class="icon text-3xl text-muted transition-colors group-hover:text-accent"><?= e($server['icon']) ?></span>
        <?php if ($server['available'] < 1): ?>
            <span class="flex items-center gap-2 font-mono text-xs text-danger"><span class="status-dot"></span>Rupture de stock</span>
        <?php else: ?>
            <span class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span><?= (int) $server['available'] ?> en stock</span>
        <?php endif; ?>
    </div>
    <h3 class="mt-5 text-lg font-medium"><?= e($server['name']) ?></h3>
    <p class="font-mono text-xs text-faint"><?= e($server['game']) ?> · <?= e($server['datacenter']) ?></p>
    <p class="mt-4 font-mono text-sm text-muted"><?= e($server['cpu']) ?> · <?= (int) $server['ram_gb'] ?> Go</p>
    <p class="font-mono text-sm text-muted"><?= (int) $server['storage_gb'] ?> Go SSD · <?= (int) $server['slots'] ?> joueurs</p>
    <p class="mt-auto pt-6"><span class="text-2xl font-semibold"><?= price($server['price_per_month']) ?></span><span class="text-sm text-faint"> / mois</span></p>
</a>
