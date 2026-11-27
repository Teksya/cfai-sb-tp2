<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Mailer;
use App\Models\AuditLog;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;

final class AdminController
{
    public function dashboard(): void
    {
        $this->requireAdminPage();
        $users = User::all();

        view('admin/dashboard', [
            'title' => 'Administration',
            'userCount' => count($users),
            'adminCount' => count(array_filter($users, fn (array $user) => $user['role'] === 'admin')),
            'mailTransport' => Mailer::transport(),
            'maintenance' => Setting::get('maintenance') === '1',
        ]);
    }

    public function users(): void
    {
        $this->requireAdminPage();

        view('admin/users', [
            'title' => 'Utilisateurs',
            'users' => User::all(),
        ]);
    }

    public function password(): void
    {
        $this->requireAdminPage();

        view('admin/password', [
            'title' => 'Mot de passe',
            'users' => User::all(),
        ]);
    }

    public function emails(): void
    {
        $this->requireAdminPage();

        view('admin/emails', [
            'title' => 'E-mails',
            'transport' => Mailer::transport(),
            'smtp' => [
                'host' => Setting::get('smtp_host') ?? '',
                'port' => Setting::get('smtp_port') ?? '465',
                'encryption' => Setting::get('smtp_encryption') ?? 'ssl',
                'username' => Setting::get('smtp_username') ?? '',
                'hasPassword' => (Setting::get('smtp_password') ?? '') !== '',
            ],
            'adminEmail' => Auth::user()['email'],
        ]);
    }

    public function maintenance(): void
    {
        $this->requireAdminPage();

        view('admin/maintenance', [
            'title' => 'Maintenance',
            'enabled' => Setting::get('maintenance') === '1',
            'message' => Setting::get('maintenance_message') ?? '',
        ]);
    }

    public function updateRole(string $id): void
    {
        $admin = Auth::requireAdmin();
        $user = User::find((int) $id) ?? json(['error' => 'Utilisateur introuvable.'], 404);
        $role = requestBody()['role'] ?? '';

        if (!in_array($role, ['user', 'admin'], true)) {
            json(['error' => 'Rôle inconnu.'], 422);
        }

        if ($user['id'] === $admin['id']) {
            json(['error' => 'Vous ne pouvez pas modifier votre propre rôle.'], 422);
        }

        User::setRole($user['id'], $role);
        AuditLog::record($admin['id'], 'role_changed', "{$user['email']} : {$role}");

        json(['redirect' => '/admin/users']);
    }

    public function deleteUser(string $id): void
    {
        $admin = Auth::requireAdmin();
        $user = User::find((int) $id) ?? json(['error' => 'Utilisateur introuvable.'], 404);

        if ($user['id'] === $admin['id']) {
            json(['error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        // Les locations servent de trace des paiements : on ne les supprime pas avec le compte.
        if (Rental::forUser($user['id']) !== []) {
            json(['error' => 'Ce compte a des locations : il ne peut pas être supprimé.'], 422);
        }

        User::delete($user['id']);
        AuditLog::record($admin['id'], 'user_deleted', $user['email']);

        json(['redirect' => '/admin/users']);
    }

    public function resetPassword(): void
    {
        $admin = Auth::requireAdmin();
        $data = requestBody();
        $user = User::find((int) ($data['user_id'] ?? 0)) ?? json(['error' => 'Choisissez un utilisateur.'], 422);
        $password = (string) ($data['password'] ?? '');

        if (strlen($password) < 8) {
            json(['error' => 'Le nouveau mot de passe doit faire 8 caractères minimum.'], 422);
        }

        User::updatePassword($user['id'], password_hash($password, User::PASSWORD_ALGORITHM));
        AuditLog::record($admin['id'], 'password_reset_by_admin', $user['email']);

        json(['message' => "Mot de passe de {$user['email']} modifié."]);
    }

    public function sendTestEmail(): void
    {
        Auth::requireAdmin();
        $email = trim((string) (requestBody()['email'] ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            json(['error' => 'Adresse e-mail invalide.'], 422);
        }

        if (Mailer::send($email, $email, 'E-mail de test Spawnly', 'test')) {
            json(['message' => "E-mail de test envoyé à {$email}."]);
        }

        if (Mailer::transport() === 'log') {
            json(['message' => "Aucun envoi n'est configuré : l'e-mail a été écrit dans le journal (logs/)."]);
        }

        json(['error' => "L'envoi a échoué. Le détail est dans le journal (logs/)."], 502);
    }

    public function updateSmtp(): void
    {
        $admin = Auth::requireAdmin();
        $data = requestBody();
        $host = trim((string) ($data['host'] ?? ''));
        $port = (int) ($data['port'] ?? 0);
        $encryption = (string) ($data['encryption'] ?? '');
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        // Serveur vide : le SMTP est désactivé et l'envoi repasse par Mailjet ou le journal.
        if ($host !== '' && preg_match('/^[a-z0-9.-]+$/i', $host) !== 1) {
            json(['error' => 'Serveur invalide : indiquez un nom d\'hôte, sans « smtp:// ».'], 422);
        }

        if ($host !== '' && ($port < 1 || $port > 65535)) {
            json(['error' => 'Port invalide.'], 422);
        }

        if ($host !== '' && !in_array($encryption, ['ssl', 'tls'], true)) {
            json(['error' => 'Chiffrement inconnu.'], 422);
        }

        if ($host !== '' && filter_var($username, FILTER_VALIDATE_EMAIL) === false) {
            json(['error' => "L'identifiant doit être une adresse e-mail : il sert aussi d'expéditeur."], 422);
        }

        Setting::set('smtp_host', $host);
        Setting::set('smtp_port', (string) $port);
        Setting::set('smtp_encryption', $encryption);
        Setting::set('smtp_username', $username);

        // Champ laissé vide : on garde le mot de passe enregistré, qui n'est jamais renvoyé au navigateur.
        if ($password !== '') {
            Setting::set('smtp_password', $password);
        }

        AuditLog::record($admin['id'], 'smtp_updated', $host === '' ? 'désactivé' : "{$username} @ {$host}:{$port}");

        json(['redirect' => '/admin/emails']);
    }

    public function updateMaintenance(): void
    {
        $admin = Auth::requireAdmin();
        $data = requestBody();
        $enabled = (string) ($data['enabled'] ?? '0') === '1';
        $message = trim((string) ($data['message'] ?? ''));

        if (mb_strlen($message) > 255) {
            json(['error' => 'Le message doit faire 255 caractères maximum.'], 422);
        }

        Setting::set('maintenance', $enabled ? '1' : '0');
        Setting::set('maintenance_message', $message);
        AuditLog::record($admin['id'], $enabled ? 'maintenance_enabled' : 'maintenance_disabled');

        json(['redirect' => '/admin/maintenance']);
    }

    private function requireAdminPage(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }

        if (!Auth::isAdmin()) {
            http_response_code(403);
            view('errors/403', ['title' => 'Accès refusé']);
            exit;
        }
    }
}
