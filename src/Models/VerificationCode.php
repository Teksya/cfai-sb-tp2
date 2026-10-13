<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class VerificationCode
{
    private const MAX_ATTEMPTS = 5;

    public static function create(int $userId, VerificationPurpose $purpose): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pdo = Database::connection();

        $pdo->prepare('DELETE FROM verification_codes WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose->value]);
        $pdo->prepare(
            'INSERT INTO verification_codes (user_id, purpose, code_hash, expires_at)
            VALUES (?, ?, ?, NOW() + INTERVAL 10 MINUTE)'
        )->execute([$userId, $purpose->value, password_hash($code, PASSWORD_DEFAULT)]);

        return $code;
    }

    public static function sentRecently(int $userId, VerificationPurpose $purpose): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM verification_codes
            WHERE user_id = ? AND purpose = ? AND created_at > NOW() - INTERVAL 1 MINUTE'
        );
        $statement->execute([$userId, $purpose->value]);

        return $statement->fetchColumn() !== false;
    }

    public static function verify(int $userId, VerificationPurpose $purpose, string $code): bool
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'SELECT id, code_hash FROM verification_codes
            WHERE user_id = ? AND purpose = ? AND expires_at > NOW() AND attempts < ?'
        );
        $statement->execute([$userId, $purpose->value, self::MAX_ATTEMPTS]);
        $row = $statement->fetch();

        if ($row === false) {
            return false;
        }

        if (!password_verify($code, $row['code_hash'])) {
            $pdo->prepare('UPDATE verification_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
            return false;
        }

        $pdo->prepare('DELETE FROM verification_codes WHERE id = ?')->execute([$row['id']]);

        return true;
    }
}
