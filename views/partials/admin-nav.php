<section class="px-4 pt-10 sm:px-8 sm:pt-14">
    <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-violet"></span>panel admin</p>
    <h1 class="mt-2 text-4xl font-semibold tracking-tight">Administration</h1>
</section>
<nav class="mt-6 flex gap-1 overflow-x-auto border-b border-line px-4 sm:px-8">
    <?php foreach (['dashboard' => ['/admin', 'Tableau de bord'], 'users' => ['/admin/users', 'Utilisateurs'], 'password' => ['/admin/password', 'Mot de passe'], 'emails' => ['/admin/emails', 'E-mails'], 'maintenance' => ['/admin/maintenance', 'Maintenance']] as $module => [$path, $label]): ?>
        <a href="<?= e(url($path)) ?>" class="-mb-px shrink-0 border-b-2 px-3 py-3 text-sm transition-colors <?= $active === $module ? 'border-accent text-fg' : 'border-transparent text-muted hover:text-fg' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
