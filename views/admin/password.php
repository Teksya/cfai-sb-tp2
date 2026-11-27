<?php $active = 'password'; ?>
<?php require ROOT_PATH . '/views/partials/admin-nav.php'; ?>

<section class="px-4 py-8 sm:px-8">
    <div class="card max-w-xl p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Nouveau mot de passe</h2>
        <p class="mt-1 text-sm text-muted">Pour un utilisateur qui n'a plus accès à son e-mail. Communiquez-lui le mot de passe de vive voix, puis demandez-lui de le changer dans son profil.</p>

        <?php $passwordFlash = flash('/admin/password'); ?>
        <form data-api-form action="<?= e(url('/api/admin/password')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Utilisateur</span>
                <select name="user_id" required class="input">
                    <option value="">Choisir un compte…</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['id'] ?>"><?= e($user['name']) ?> · <?= e($user['email']) ?></option>
                    <?php endforeach; ?>
                </select>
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
</section>
