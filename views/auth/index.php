<section class="grid min-h-[calc(100vh-4rem)] lg:grid-cols-2">
    <div class="relative hidden overflow-hidden border-r border-line p-10 lg:flex lg:flex-col lg:justify-between">
        <div class="absolute inset-0 animate-[drift_40s_linear_infinite] bg-[radial-gradient(var(--line-strong)_1px,transparent_1px)] [background-size:16px_16px] [mask-image:radial-gradient(ellipse_at_top_left,#000_10%,transparent_70%)] motion-reduce:animate-none" aria-hidden="true"></div>
        <div class="absolute -top-40 -left-40 size-[28rem] rounded-full bg-accent/15 blur-3xl" aria-hidden="true"></div>

        <p class="relative flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>espace client</p>
        <div class="relative">
            <h2 class="text-5xl font-semibold tracking-tight">Vos serveurs,<br><span class="text-faint">au même endroit.</span></h2>
            <ul class="mt-10 space-y-4 text-muted">
                <li class="flex items-center gap-3"><span class="status-dot text-accent"></span>Suivez vos locations et leur échéance</li>
                <li class="flex items-center gap-3"><span class="status-dot text-violet"></span>Double authentification par e-mail</li>
                <li class="flex items-center gap-3"><span class="status-dot text-warn"></span>Résiliation en un clic, sans engagement</li>
            </ul>
        </div>
        <p class="relative font-mono text-xs text-faint">Paris · Francfort · Londres · Amsterdam</p>
    </div>

    <div class="flex items-center justify-center px-4 py-14 sm:py-20">
        <div class="w-full max-w-md">
            <div role="tablist" aria-label="Connexion ou inscription" class="grid grid-cols-2 gap-1 rounded-lg border border-line p-1 text-sm">
                <a href="<?= e(url('/login')) ?>" role="tab" data-auth-tab="login" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>" class="flex h-9 items-center justify-center rounded-md text-muted transition-colors hover:text-fg aria-selected:bg-raised aria-selected:text-fg">Connexion</a>
                <a href="<?= e(url('/register')) ?>" role="tab" data-auth-tab="register" aria-selected="<?= $tab === 'register' ? 'true' : 'false' ?>" class="flex h-9 items-center justify-center rounded-md text-muted transition-colors hover:text-fg aria-selected:bg-raised aria-selected:text-fg">Inscription</a>
            </div>

            <?php if ($passwordReset): ?>
                <p class="mt-6 flex items-center gap-2 font-mono text-sm text-ok"><span class="status-dot"></span>Mot de passe modifié. Vous pouvez vous connecter.</p>
            <?php endif; ?>

            <?php $loginFlash = flash('/auth/login'); ?>
            <form data-auth-panel="login" data-api-form action="<?= e(url('/api/auth/login')) ?>" method="post" class="mt-8 animate-[fade-up_0.35s_ease-out] space-y-5" <?= $tab === 'login' ? '' : 'hidden' ?>>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <h1 class="text-3xl font-semibold tracking-tight">Bon retour<br><span class="text-faint">parmi nous.</span></h1>
                <label class="block">
                    <span class="label">Email</span>
                    <input name="email" type="email" required autocomplete="email" class="input">
                </label>
                <label class="block">
                    <span class="label flex justify-between">
                        Mot de passe
                        <a href="<?= e(url('/forgot-password')) ?>" class="link text-fg">Mot de passe oublié ?</a>
                    </span>
                    <input name="password" type="password" required autocomplete="current-password" class="input">
                </label>

                <p data-form-error class="<?= isset($loginFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($loginFlash['error'] ?? '') ?></p>

                <button type="submit" class="btn btn-primary w-full">Se connecter</button>
            </form>

            <?php $registerFlash = flash('/auth/register'); ?>
            <form data-auth-panel="register" data-api-form action="<?= e(url('/api/auth/register')) ?>" method="post" class="mt-8 animate-[fade-up_0.35s_ease-out] space-y-5" <?= $tab === 'register' ? '' : 'hidden' ?>>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <h1 class="text-3xl font-semibold tracking-tight">Créer un compte<br><span class="text-faint">en une minute.</span></h1>
                <label class="block">
                    <span class="label">Nom</span>
                    <input name="name" type="text" required autocomplete="name" class="input">
                </label>
                <label class="block">
                    <span class="label">Email</span>
                    <input name="email" type="email" required autocomplete="email" class="input">
                </label>
                <label class="block">
                    <span class="label">Mot de passe (8 caractères minimum)</span>
                    <input name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
                </label>

                <p data-form-error class="<?= isset($registerFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($registerFlash['error'] ?? '') ?></p>

                <button type="submit" class="btn btn-primary w-full">Créer mon compte</button>
                <p class="text-center text-xs text-faint">Un code de confirmation vous sera envoyé par e-mail.</p>
            </form>
        </div>
    </div>
</section>
