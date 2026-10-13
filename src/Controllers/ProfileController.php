<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\AuditLog;
use App\Models\User;

final class ProfileController
{
    public function update(): void
    {
        $userId = Auth::requireUser()['id'];
        $name = trim((string) (requestBody()['name'] ?? ''));

        if ($name === '') {
            json(['error' => 'Le nom est obligatoire.'], 422);
        }

        User::updateName($userId, $name);
        Auth::login(User::find($userId));

        json(['message' => 'Profil mis à jour.']);
    }

    public function password(): void
    {
        $user = User::find(Auth::requireUser()['id']);
        $data = requestBody();
        $password = (string) ($data['password'] ?? '');

        if (!password_verify((string) ($data['current_password'] ?? ''), $user['password_hash'])) {
            json(['error' => 'Mot de passe actuel incorrect.'], 422);
        }

        if (strlen($password) < 8) {
            json(['error' => 'Le nouveau mot de passe doit faire 8 caractères minimum.'], 422);
        }

        User::updatePassword($user['id'], password_hash($password, User::PASSWORD_ALGORITHM));
        AuditLog::record($user['id'], 'password_changed');

        json(['message' => 'Mot de passe modifié.']);
    }

    public function twoFactor(): void
    {
        $user = User::find(Auth::requireUser()['id']);
        $data = requestBody();

        if (!password_verify((string) ($data['password'] ?? ''), $user['password_hash'])) {
            json(['error' => 'Mot de passe incorrect.'], 422);
        }

        $enabled = (bool) ($data['enabled'] ?? false);
        User::setTwoFactor($user['id'], $enabled);
        AuditLog::record($user['id'], $enabled ? 'two_factor_enabled' : 'two_factor_disabled');

        json(['redirect' => '/profile']);
    }
}
