<section class="px-4 py-24 text-center sm:px-8 sm:py-32">
    <span class="icon text-7xl text-warn">construction</span>
    <h1 class="mt-6 text-3xl font-semibold tracking-tight">Site en maintenance<br><span class="text-faint">de retour très vite.</span></h1>
    <?php if ($message !== ''): ?>
        <p class="mx-auto mt-6 max-w-md text-muted"><?= e($message) ?></p>
    <?php endif; ?>
    <a href="<?= e(url('/login')) ?>" class="link mt-8 inline-block text-sm text-faint">Connexion administrateur</a>
</section>
