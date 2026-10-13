<?php $isLogin = $pending['purpose'] === \App\Models\VerificationPurpose::Login; ?>
<section class="flex justify-center px-4 py-14 sm:py-20">
    <div class="w-full max-w-md">
        <p class="flex items-center gap-2 font-mono text-xs text-accent"><span class="status-dot"></span><?= $isLogin ? 'double authentification' : 'vérification' ?></p>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight">
            <?= $isLogin ? 'Vérification<br><span class="text-faint">en deux étapes.</span>' : 'Confirmez<br><span class="text-faint">votre adresse e-mail.</span>' ?>
        </h1>
        <p class="mt-4 text-muted">
            Saisissez le code à 6 chiffres envoyé à <span class="font-mono text-sm text-fg"><?= e($pending['email']) ?></span>. Il expire dans 10 minutes.
        </p>

        <?php $flash = flash('/auth/verify'); ?>
        <form data-api-form action="<?= e(url('/api/auth/verify')) ?>" method="post" class="card mt-8 space-y-5 p-6 sm:p-8">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" aria-label="Code de vérification" class="input text-center font-mono text-2xl tracking-[0.5em]">

            <p data-form-error class="<?= isset($flash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($flash['error'] ?? '') ?></p>

            <button type="submit" class="btn btn-primary w-full">Valider</button>
        </form>

        <?php $resendFlash = flash('/auth/resend'); ?>
        <form data-api-form action="<?= e(url('/api/auth/resend')) ?>" method="post" class="mt-6 text-center text-sm text-muted">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            Pas reçu de code ?
            <button type="submit" class="cursor-pointer text-fg underline decoration-faint underline-offset-4 hover:decoration-accent">Renvoyer</button>
            <p data-form-error class="<?= isset($resendFlash['error']) ? '' : 'hidden ' ?>mt-2 text-danger"><?= e($resendFlash['error'] ?? '') ?></p>
            <p data-form-success class="<?= isset($resendFlash['message']) ? '' : 'hidden ' ?>mt-2 text-ok"><?= e($resendFlash['message'] ?? '') ?></p>
        </form>
    </div>
</section>
