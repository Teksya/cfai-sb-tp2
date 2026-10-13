<section class="flex justify-center px-4 py-14 sm:py-20">
    <div class="w-full max-w-md">
        <h1 class="text-3xl font-semibold tracking-tight">Mot de passe<br><span class="text-faint">oublié ?</span></h1>
        <p class="mt-4 text-muted">Indiquez votre adresse e-mail : nous vous enverrons un code pour choisir un nouveau mot de passe.</p>

        <form data-api-form="/auth/forgot-password" class="card mt-8 space-y-5 p-6 sm:p-8">
            <label class="block">
                <span class="label">Email</span>
                <input name="email" type="email" required autocomplete="email" class="input">
            </label>

            <p data-form-error class="hidden text-sm text-danger"></p>

            <button type="submit" class="btn btn-primary w-full">Recevoir un code</button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="<?= e(url('/login')) ?>" class="text-muted underline decoration-faint underline-offset-4 hover:text-fg hover:decoration-accent">Retour à la connexion</a>
        </p>
    </div>
</section>
