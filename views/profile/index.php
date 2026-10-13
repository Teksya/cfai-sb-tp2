<?php $active = 'profile'; ?>
<?php require ROOT_PATH . '/views/partials/account-nav.php'; ?>

<section class="grid gap-4 px-4 py-8 sm:px-8 lg:grid-cols-2">
    <div class="card p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Informations</h2>
        <p class="mt-1 font-mono text-xs text-faint">membre depuis le <?= e(date('d/m/Y', strtotime($user['created_at']))) ?></p>

        <?php $profileFlash = flash('/profile'); ?>
        <form data-api-form action="<?= e(url('/api/profile')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Nom</span>
                <input name="name" type="text" required autocomplete="name" value="<?= e($user['name']) ?>" class="input">
            </label>
            <div>
                <span class="label">Email</span>
                <p class="rounded-lg border border-line px-3.5 py-2.5 font-mono text-sm text-muted"><?= e($user['email']) ?></p>
            </div>

            <p data-form-error class="<?= isset($profileFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($profileFlash['error'] ?? '') ?></p>
            <p data-form-success class="<?= isset($profileFlash['message']) ? '' : 'hidden ' ?>text-sm text-ok"><?= e($profileFlash['message'] ?? '') ?></p>

            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </div>

    <div class="card p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Mot de passe</h2>

        <?php $passwordFlash = flash('/profile/password'); ?>
        <form data-api-form action="<?= e(url('/api/profile/password')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Mot de passe actuel</span>
                <input name="current_password" type="password" required autocomplete="current-password" class="input">
            </label>
            <label class="block">
                <span class="label">Nouveau mot de passe (8 caractères minimum)</span>
                <input name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
            </label>

            <p data-form-error class="<?= isset($passwordFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($passwordFlash['error'] ?? '') ?></p>
            <p data-form-success class="<?= isset($passwordFlash['message']) ? '' : 'hidden ' ?>text-sm text-ok"><?= e($passwordFlash['message'] ?? '') ?></p>

            <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
        </form>
    </div>

    <div class="card p-6 sm:p-8 lg:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Double authentification</h2>
                <p class="mt-1 text-sm text-muted">À chaque connexion, un code à 6 chiffres est envoyé à votre adresse e-mail.</p>
            </div>
            <?php if ($user['two_factor_enabled']): ?>
                <span class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>Activée</span>
            <?php else: ?>
                <span class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot"></span>Désactivée</span>
            <?php endif; ?>
        </div>

        <?php $twoFactorFlash = flash('/profile/two-factor'); ?>
        <form data-api-form action="<?= e(url('/api/profile/two-factor')) ?>" method="post" class="mt-6 max-w-sm space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="enabled" value="<?= $user['two_factor_enabled'] ? '0' : '1' ?>">
            <label class="block">
                <span class="label">Confirmez avec votre mot de passe</span>
                <input name="password" type="password" required autocomplete="current-password" class="input">
            </label>

            <p data-form-error class="<?= isset($twoFactorFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($twoFactorFlash['error'] ?? '') ?></p>

            <?php if ($user['two_factor_enabled']): ?>
                <button type="submit" class="btn btn-danger">Désactiver</button>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Activer</button>
            <?php endif; ?>
        </form>
    </div>
</section>
