<?php

declare(strict_types=1);

namespace App;

use App\Models\User;

final class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireUser(): array
    {
        return self::user() ?? json(['error' => 'Connexion requise.'], 401);
    }

    // Le rôle est relu en base et non en session : un compte rétrogradé perd l'accès tout de suite.
    public static function isAdmin(): bool
    {
        return self::check() && (User::find((int) self::id())['role'] ?? null) === 'admin';
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();

        if (!self::isAdmin()) {
            json(['error' => 'Accès réservé aux administrateurs.'], 403);
        }

        return $user;
    }
}
