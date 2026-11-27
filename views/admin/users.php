<?php

use App\Auth;

$active = 'users';
require ROOT_PATH . '/views/partials/admin-nav.php';
?>

<section class="px-4 py-8 sm:px-8">
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
            <thead class="border-b border-line font-mono text-xs text-faint">
                <tr>
                    <th class="px-5 py-3 font-normal">utilisateur</th>
                    <th class="px-5 py-3 font-normal">rôle</th>
                    <th class="px-5 py-3 font-normal">e-mail vérifié</th>
                    <th class="px-5 py-3 font-normal">locations</th>
                    <th class="px-5 py-3 font-normal">inscrit le</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($users as $user): ?>
                    <tr class="align-top transition-colors hover:bg-raised">
                        <td class="px-5 py-4">
                            <?= e($user['name']) ?>
                            <span class="block font-mono text-xs text-faint"><?= e($user['email']) ?></span>
                        </td>
                        <td class="px-5 py-4">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="flex items-center gap-2 font-mono text-xs text-violet"><span class="status-dot"></span>admin</span>
                            <?php else: ?>
                                <span class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot"></span>utilisateur</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-4 font-mono text-muted"><?= $user['email_verified_at'] === null ? 'non' : 'oui' ?></td>
                        <td class="px-5 py-4 font-mono text-muted"><?= (int) $user['rental_count'] ?></td>
                        <td class="px-5 py-4 font-mono text-muted"><?= e(date('d/m/Y', strtotime($user['created_at']))) ?></td>
                        <td class="px-5 py-4">
                            <?php if ($user['id'] === Auth::id()): ?>
                                <p class="text-right font-mono text-xs text-faint">vous</p>
                            <?php else: ?>
                                <div class="flex justify-end gap-2">
                                    <?php $roleFlash = flash("/admin/users/{$user['id']}/role"); ?>
                                    <form data-api-form action="<?= e(url("/api/admin/users/{$user['id']}/role")) ?>" method="post">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>">
                                        <button type="submit" class="btn btn-ghost h-8 px-3"><?= $user['role'] === 'admin' ? 'Retirer admin' : 'Passer admin' ?></button>
                                        <p data-form-error class="<?= isset($roleFlash['error']) ? '' : 'hidden ' ?>mt-2 text-xs text-danger"><?= e($roleFlash['error'] ?? '') ?></p>
                                    </form>
                                    <?php $deleteFlash = flash("/admin/users/{$user['id']}/delete"); ?>
                                    <form data-api-form data-confirm="Supprimer le compte <?= e($user['email']) ?> ?" action="<?= e(url("/api/admin/users/{$user['id']}/delete")) ?>" method="post">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <button type="submit" class="btn btn-danger h-8 px-3">Supprimer</button>
                                        <p data-form-error class="<?= isset($deleteFlash['error']) ? '' : 'hidden ' ?>mt-2 max-w-48 text-xs text-danger"><?= e($deleteFlash['error'] ?? '') ?></p>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
