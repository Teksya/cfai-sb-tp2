<?php $active = 'rentals'; ?>
<?php require ROOT_PATH . '/views/partials/account-nav.php'; ?>

<section class="grid gap-px border-b border-line bg-line sm:grid-cols-3">
    <div class="bg-bg px-4 py-6 sm:px-8">
        <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-ok"></span>locations actives</p>
        <p class="mt-2 text-3xl font-semibold"><?= (int) $activeCount ?></p>
    </div>
    <div class="bg-bg px-4 py-6 sm:px-8">
        <p class="font-mono text-xs text-faint">total dépensé</p>
        <p class="mt-2 text-3xl font-semibold"><?= price($totalSpent) ?></p>
    </div>
    <div class="bg-bg px-4 py-6 sm:px-8">
        <p class="font-mono text-xs text-faint">prochaine échéance</p>
        <p class="mt-2 font-mono text-3xl font-semibold"><?= $nextEndDate === null ? '—' : e(date('d/m/Y', strtotime($nextEndDate))) ?></p>
    </div>
</section>

<section class="px-4 py-8 sm:px-8">
    <?php if ($rentals === []): ?>
        <div class="card p-10 text-center">
            <p class="text-muted">Vous n'avez encore loué aucun serveur.</p>
            <a href="<?= e(url('/servers')) ?>" class="btn btn-primary mt-6">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead class="border-b border-line font-mono text-xs text-faint">
                    <tr>
                        <th class="px-5 py-3 font-normal">serveur</th>
                        <th class="px-5 py-3 font-normal">début</th>
                        <th class="px-5 py-3 font-normal">fin</th>
                        <th class="px-5 py-3 font-normal">total</th>
                        <th class="px-5 py-3 font-normal">statut</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($rentals as $rental): ?>
                        <tr class="transition-colors hover:bg-raised">
                            <td class="px-5 py-4">
                                <?= e($rental['server_name']) ?>
                                <span class="block font-mono text-xs text-faint"><?= e($rental['game']) ?></span>
                            </td>
                            <td class="px-5 py-4 font-mono text-muted"><?= e(date('d/m/Y', strtotime($rental['start_date']))) ?></td>
                            <td class="px-5 py-4 font-mono text-muted"><?= e(date('d/m/Y', strtotime($rental['end_date']))) ?></td>
                            <td class="px-5 py-4 font-mono"><?= price($rental['total_price']) ?></td>
                            <td class="px-5 py-4"><?php require ROOT_PATH . '/views/partials/rental-status.php'; ?></td>
                            <td class="px-5 py-4 text-right">
                                <a href="<?= e(url('/rentals/' . $rental['id'])) ?>" class="text-fg underline decoration-faint underline-offset-4 hover:decoration-accent">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
