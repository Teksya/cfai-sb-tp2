<section class="px-4 pt-10 sm:px-8 sm:pt-14">
    <h1 class="text-4xl font-semibold tracking-tight">Mon espace</h1>
</section>
<nav class="mt-6 flex gap-1 border-b border-line px-4 sm:px-8">
    <a href="<?= e(url('/rentals')) ?>" class="-mb-px border-b-2 px-3 py-3 text-sm transition-colors <?= $active === 'rentals' ? 'border-accent text-fg' : 'border-transparent text-muted hover:text-fg' ?>">Mes locations</a>
    <a href="<?= e(url('/profile')) ?>" class="-mb-px border-b-2 px-3 py-3 text-sm transition-colors <?= $active === 'profile' ? 'border-accent text-fg' : 'border-transparent text-muted hover:text-fg' ?>">Profil</a>
</nav>
