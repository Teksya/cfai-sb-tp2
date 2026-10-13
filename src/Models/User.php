<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class User
{
    // Argon2id résiste mieux que bcrypt au cassage par carte graphique ; les anciens hachages sont convertis à la connexion.
    public const PASSWORD_ALGORITHM = PASSWORD_ARGON2ID;

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE email = ?');
        $statement->execute([$email]);

        return $statement->fetch() ?: null;
    }

    public static function create(string $name, string $email, string $passwordHash): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $statement->execute([$name, $email, $passwordHash]);

        return (int) $pdo->lastInsertId();
    }

    public static function markVerified(int $id): void
    {
        Database::connection()
            ->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?')
            ->execute([$id]);
    }

    public static function updateName(int $id, string $name): void
    {
        Database::connection()->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $id]);
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$passwordHash, $id]);
    }

    public static function setTwoFactor(int $id, bool $enabled): void
    {
        Database::connection()->prepare('UPDATE users SET two_factor_enabled = ? WHERE id = ?')->execute([(int) $enabled, $id]);
    }
}
