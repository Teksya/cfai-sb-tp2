<?php $isLogin = $pending['purpose'] === 'login'; ?>
<section class="flex justify-center px-4 py-14 sm:py-20">
    <div class="w-full max-w-md">
        <p class="flex items-center gap-2 font-mono text-xs text-accent"><span class="status-dot"></span><?= $isLogin ? 'double authentification' : 'vérification' ?></p>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight">
            <?= $isLogin ? 'Vérification<br><span class="text-faint">en deux étapes.</span>' : 'Confirmez<br><span class="text-faint">votre adresse e-mail.</span>' ?>
        </h1>
        <p class="mt-4 text-muted">
            Saisissez le code à 6 chiffres envoyé à <span class="font-mono text-sm text-fg"><?= e($pending['email']) ?></span>. Il expire dans 10 minutes.
        </p>

        <form data-api-form="/auth/verify" class="card mt-8 space-y-5 p-6 sm:p-8">
            <input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" aria-label="Code de vérification" class="input text-center font-mono text-2xl tracking-[0.5em]">

            <p data-form-error class="hidden text-sm text-danger"></p>

            <button type="submit" class="btn btn-primary w-full">Valider</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">
            Pas reçu de code ?
            <button type="button" data-resend class="cursor-pointer text-fg underline decoration-faint underline-offset-4 hover:decoration-accent">Renvoyer</button>
        </p>
        <p data-resend-message class="mt-2 hidden text-center text-sm text-ok"></p>
    </div>
</section>
