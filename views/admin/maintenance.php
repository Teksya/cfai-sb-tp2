<?php $active = 'maintenance'; ?>
<?php require ROOT_PATH . '/views/partials/admin-nav.php'; ?>

<section class="px-4 py-8 sm:px-8">
    <div class="card max-w-xl p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Mode maintenance</h2>
                <p class="mt-1 text-sm text-muted">Les visiteurs voient une page d'attente. Les administrateurs gardent l'accès au site et peuvent toujours se connecter.</p>
            </div>
            <?php if ($enabled): ?>
                <span class="flex items-center gap-2 font-mono text-xs text-warn"><span class="status-dot"></span>Actif</span>
            <?php else: ?>
                <span class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>Site ouvert</span>
            <?php endif; ?>
        </div>

        <?php $maintenanceFlash = flash('/admin/maintenance'); ?>
        <form data-api-form action="<?= e(url('/api/admin/maintenance')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="enabled" value="<?= $enabled ? '0' : '1' ?>">
            <label class="block">
                <span class="label">Message affiché aux visiteurs (facultatif)</span>
                <textarea name="message" rows="3" maxlength="255" class="input" placeholder="Retour prévu vers 14 h."><?= e($message) ?></textarea>
            </label>

            <p data-form-error class="<?= isset($maintenanceFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($maintenanceFlash['error'] ?? '') ?></p>

            <?php if ($enabled): ?>
                <button type="submit" class="btn btn-primary">Rouvrir le site</button>
            <?php else: ?>
                <button type="submit" class="btn btn-danger">Activer la maintenance</button>
            <?php endif; ?>
        </form>
    </div>
</section>
