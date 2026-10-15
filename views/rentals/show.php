<?php
$active = 'rentals';
$start = new DateTimeImmutable($rental['start_date']);
$end = new DateTimeImmutable($rental['end_date']);
$today = new DateTimeImmutable('today');
$period = $start->diff($end);
// Une fin ramenée au dernier jour du mois (31 janvier → 30 avril) compte pour un mois entier.
$months = $period->y * 12 + $period->m + ($period->d > 0 ? 1 : 0);
$daysLeft = $today->diff($end)->days;
$progress = $period->days > 0 ? min(100, intdiv($start->diff($today)->days * 100, $period->days)) : 100;
$address = strtolower($rental['datacenter']) . '-' . $rental['id'] . '.spawnly.test:' . $rental['port'];
?>
<?php require ROOT_PATH . '/views/partials/account-nav.php'; ?>

<section class="px-4 py-8 sm:px-8">
    <a href="<?= e(url('/rentals')) ?>" class="text-sm text-muted transition-colors hover:text-fg">← Toutes mes locations</a>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-xl border border-line bg-surface">
                <span class="icon text-3xl text-accent"><?= e($rental['icon']) ?></span>
            </span>
            <div>
                <p class="font-mono text-sm text-faint"><?= e($rental['game']) ?> · location n° <?= (int) $rental['id'] ?></p>
                <h2 class="text-3xl font-semibold tracking-tight"><?= e($rental['server_name']) ?></h2>
            </div>
        </div>
        <?php require ROOT_PATH . '/views/partials/rental-status.php'; ?>
    </div>

    <?php if ($rental['state'] === 'active'): ?>
        <div class="card mt-8 flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="min-w-0">
                <p class="font-mono text-xs text-faint">adresse de connexion</p>
                <p class="mt-1 truncate font-mono text-lg"><?= e($address) ?></p>
            </div>
            <button type="button" data-copy="<?= e($address) ?>" data-js-only class="btn btn-ghost">
                <span class="icon text-lg">content_copy</span>
                <span data-copy-label>Copier</span>
            </button>
        </div>

        <div class="mt-6">
            <div class="flex justify-between font-mono text-xs text-faint">
                <span><?= e($start->format('d/m/Y')) ?></span>
                <span><?= $daysLeft === 0 ? 'se termine aujourd\'hui' : "encore {$daysLeft} jour" . ($daysLeft > 1 ? 's' : '') ?></span>
                <span><?= e($end->format('d/m/Y')) ?></span>
            </div>
            <progress max="100" value="<?= $progress ?>" aria-label="Durée écoulée" class="mt-2 block h-1.5 w-full appearance-none overflow-hidden rounded-full border-0 bg-raised [&::-moz-progress-bar]:rounded-full [&::-moz-progress-bar]:bg-accent [&::-webkit-progress-bar]:bg-raised [&::-webkit-progress-value]:rounded-full [&::-webkit-progress-value]:bg-accent"><?= $progress ?> %</progress>
        </div>
    <?php endif; ?>
</section>

<section class="grid border-t border-line lg:grid-cols-3">
    <dl class="grid grid-cols-2 gap-px bg-line lg:col-span-2">
        <?php foreach ([
            ['début', e($start->format('d/m/Y'))],
            ['fin', e($end->format('d/m/Y'))],
            ['processeur', e($rental['cpu'])],
            ['mémoire vive', (int) $rental['ram_gb'] . ' Go'],
            ['stockage ssd', (int) $rental['storage_gb'] . ' Go'],
            ['joueurs max', (int) $rental['slots']],
            ['datacenter', e($rental['datacenter'])],
            ['port', (int) $rental['port']],
        ] as [$label, $value]): ?>
            <div class="bg-bg p-6">
                <dt class="font-mono text-xs text-faint"><?= $label ?></dt>
                <dd class="mt-2 text-lg"><?= $value ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <aside class="border-t border-line p-6 sm:p-8 lg:border-t-0 lg:border-l">
        <p class="font-mono text-xs text-faint">récapitulatif</p>
        <dl class="mt-4 space-y-2 font-mono text-sm">
            <div class="flex justify-between gap-4"><dt class="text-muted">Prix mensuel</dt><dd><?= price($rental['total_price'] / $months) ?></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-muted">Durée</dt><dd><?= $months ?> mois</dd></div>
            <div class="flex justify-between gap-4 border-t border-line pt-2 text-base"><dt>Total payé</dt><dd class="font-semibold"><?= price($rental['total_price']) ?></dd></div>
        </dl>

        <?php if ($rental['state'] === 'active'): ?>
            <?php $flash = flash("/rentals/{$rental['id']}/cancel"); ?>
            <form data-api-form action="<?= e(url("/api/rentals/{$rental['id']}/cancel")) ?>" method="post" data-confirm="Résilier cette location ? Le serveur sera arrêté immédiatement." class="mt-8">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <p data-form-error class="<?= isset($flash['error']) ? '' : 'hidden ' ?>mb-3 text-sm text-danger"><?= e($flash['error'] ?? '') ?></p>
                <button type="submit" class="btn btn-danger w-full">Résilier la location</button>
            </form>
            <p class="mt-3 text-xs text-faint">La résiliation arrête le serveur immédiatement.</p>
        <?php else: ?>
            <p class="mt-8 font-mono text-sm text-muted">
                <?= $rental['state'] === 'cancelled'
                    ? 'Résiliée le ' . e(date('d/m/Y', strtotime($rental['cancelled_at'])))
                    : 'Cette location est terminée' ?>
            </p>
            <a href="<?= e(url('/servers/' . $rental['server_id'])) ?>" class="btn btn-primary mt-4 w-full">Louer à nouveau</a>
        <?php endif; ?>
    </aside>
</section>
