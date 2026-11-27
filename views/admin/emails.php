<?php $active = 'emails'; ?>
<?php require ROOT_PATH . '/views/partials/admin-nav.php'; ?>

<section class="grid gap-4 px-4 py-8 sm:px-8 lg:grid-cols-[1.4fr_1fr]">
    <div class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Serveur SMTP</h2>
                <p class="mt-1 text-sm text-muted">Laissez le serveur vide pour désactiver le SMTP : l'envoi repasse alors par Mailjet, ou à défaut par le journal.</p>
            </div>
            <span class="flex items-center gap-2 font-mono text-xs <?= $transport === 'log' ? 'text-warn' : 'text-ok' ?>">
                <span class="status-dot"></span><?= ['smtp' => 'SMTP actif', 'mailjet' => 'Mailjet actif', 'log' => 'journal uniquement'][$transport] ?>
            </span>
        </div>

        <?php $smtpFlash = flash('/admin/emails/smtp'); ?>
        <form data-api-form action="<?= e(url('/api/admin/emails/smtp')) ?>" method="post" class="mt-6 grid gap-5 sm:grid-cols-[1fr_7rem]">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Serveur</span>
                <input name="host" type="text" value="<?= e($smtp['host']) ?>" placeholder="mail.exemple.fr" class="input font-mono">
            </label>
            <label class="block">
                <span class="label">Port</span>
                <input name="port" type="number" min="1" max="65535" value="<?= e($smtp['port']) ?>" class="input font-mono">
            </label>
            <label class="block sm:col-span-2">
                <span class="label">Chiffrement</span>
                <select name="encryption" class="input">
                    <option value="ssl" <?= $smtp['encryption'] === 'ssl' ? 'selected' : '' ?>>SSL/TLS (port 465)</option>
                    <option value="tls" <?= $smtp['encryption'] === 'tls' ? 'selected' : '' ?>>STARTTLS (port 587)</option>
                </select>
            </label>
            <label class="block sm:col-span-2">
                <span class="label">Identifiant (adresse d'expédition)</span>
                <input name="username" type="email" value="<?= e($smtp['username']) ?>" autocomplete="off" class="input font-mono">
            </label>
            <label class="block sm:col-span-2">
                <span class="label">Mot de passe<?= $smtp['hasPassword'] ? ' (enregistré : laissez vide pour le garder)' : '' ?></span>
                <input name="password" type="password" autocomplete="new-password" placeholder="<?= $smtp['hasPassword'] ? '••••••••' : '' ?>" class="input">
            </label>

            <p data-form-error class="<?= isset($smtpFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger sm:col-span-2"><?= e($smtpFlash['error'] ?? '') ?></p>

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>

    <div class="card self-start p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">E-mail de test</h2>
        <p class="mt-1 text-sm text-muted">Vérifie que l'envoi fonctionne de bout en bout. En cas d'échec, la réponse du serveur est écrite dans <code class="font-mono text-fg">logs/</code>.</p>

        <?php $testFlash = flash('/admin/emails/test'); ?>
        <form data-api-form action="<?= e(url('/api/admin/emails/test')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Destinataire</span>
                <input name="email" type="email" required value="<?= e($adminEmail) ?>" class="input">
            </label>

            <p data-form-error class="<?= isset($testFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($testFlash['error'] ?? '') ?></p>
            <p data-form-success class="<?= isset($testFlash['message']) ? '' : 'hidden ' ?>text-sm text-ok"><?= e($testFlash['message'] ?? '') ?></p>

            <button type="submit" class="btn btn-primary"><span class="icon text-lg">send</span>Envoyer</button>
        </form>
    </div>
</section>
