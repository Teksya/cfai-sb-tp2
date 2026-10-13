<section class="flex justify-center px-4 py-14 sm:py-20">
    <div class="w-full max-w-md">
        <h1 class="text-3xl font-semibold tracking-tight">Nouveau<br><span class="text-faint">mot de passe.</span></h1>
        <p class="mt-4 text-muted">
            Si un compte existe pour <span class="font-mono text-sm text-fg"><?= e($email) ?></span>, un code à 6 chiffres vient de lui être envoyé. Il expire dans 10 minutes.
        </p>

        <form data-api-form="/auth/reset-password" class="card mt-8 space-y-5 p-6 sm:p-8">
            <label class="block">
                <span class="label">Code reçu par e-mail</span>
                <input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" class="input text-center font-mono text-2xl tracking-[0.5em]">
            </label>
            <label class="block">
                <span class="label">Nouveau mot de passe (8 caractères minimum)</span>
                <input name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
            </label>

            <p data-form-error class="hidden text-sm text-danger"></p>

            <button type="submit" class="btn btn-primary w-full">Changer le mot de passe</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">
            Pas reçu de code ?
            <button type="button" data-resend class="cursor-pointer text-fg underline decoration-faint underline-offset-4 hover:decoration-accent">Renvoyer</button>
        </p>
        <p data-resend-message class="mt-2 hidden text-center text-sm text-ok"></p>
    </div>
</section>
