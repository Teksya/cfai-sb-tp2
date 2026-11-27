<?php $active = 'dashboard'; ?>
<?php require ROOT_PATH . '/views/partials/admin-nav.php'; ?>

<section class="grid gap-4 px-4 py-8 sm:grid-cols-2 sm:px-8">
    <a href="<?= e(url('/admin/users')) ?>" class="card p-6 transition-colors hover:bg-raised sm:p-8">
        <span class="icon text-3xl text-accent">group</span>
        <h2 class="mt-4 text-xl font-semibold tracking-tight">Utilisateurs</h2>
        <p class="mt-1 text-sm text-muted">Lister les comptes, changer leur rôle, supprimer un compte.</p>
        <p class="mt-4 font-mono text-xs text-faint"><?= (int) $userCount ?> comptes · <?= (int) $adminCount ?> admin</p>
    </a>
    <a href="<?= e(url('/admin/password')) ?>" class="card p-6 transition-colors hover:bg-raised sm:p-8">
        <span class="icon text-3xl text-accent">key</span>
        <h2 class="mt-4 text-xl font-semibold tracking-tight">Mot de passe</h2>
        <p class="mt-1 text-sm text-muted">Définir un nouveau mot de passe pour un utilisateur.</p>
        <p class="mt-4 font-mono text-xs text-faint">haché en Argon2id</p>
    </a>
    <a href="<?= e(url('/admin/emails')) ?>" class="card p-6 transition-colors hover:bg-raised sm:p-8">
        <span class="icon text-3xl text-accent">mail</span>
        <h2 class="mt-4 text-xl font-semibold tracking-tight">E-mails</h2>
        <p class="mt-1 text-sm text-muted">Configurer le serveur SMTP et envoyer un e-mail de test.</p>
        <p class="mt-4 flex items-center gap-2 font-mono text-xs <?= $mailTransport === 'log' ? 'text-warn' : 'text-ok' ?>"><span class="status-dot"></span><?= ['smtp' => 'envoi par SMTP', 'mailjet' => 'envoi par Mailjet', 'log' => 'aucun envoi configuré'][$mailTransport] ?></p>
    </a>
    <a href="<?= e(url('/admin/maintenance')) ?>" class="card p-6 transition-colors hover:bg-raised sm:p-8">
        <span class="icon text-3xl text-accent">construction</span>
        <h2 class="mt-4 text-xl font-semibold tracking-tight">Maintenance</h2>
        <p class="mt-1 text-sm text-muted">Fermer le site aux visiteurs le temps d'une intervention.</p>
        <p class="mt-4 flex items-center gap-2 font-mono text-xs <?= $maintenance ? 'text-warn' : 'text-ok' ?>"><span class="status-dot"></span><?= $maintenance ? 'Maintenance active' : 'Site ouvert' ?></p>
    </a>
</section>
