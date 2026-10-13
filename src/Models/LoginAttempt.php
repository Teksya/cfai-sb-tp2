<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use PDOStatement;

final class LoginAttempt
{
    private const ACCOUNT_LIMIT = 5;
    private const IP_LIMIT = 20;

    public static function record(string $email, string $ipAddress): void
    {
        Database::connection()
            ->prepare('INSERT INTO login_attempts (email_hash, ip_address) VALUES (?, ?)')
            ->execute([hash('sha256', $email), $ipAddress]);
    }

    public static function clear(string $email): void
    {
        Database::connection()->prepare('DELETE FROM login_attempts WHERE email_hash = ?')->execute([hash('sha256', $email)]);
    }

    // Secondes à attendre avant une nouvelle tentative (0 si elle est permise).
    public static function secondsToWait(string $email, string $ipAddress): int
    {
        $pdo = Database::connection();

        return max(
            self::wait($pdo->prepare(
                'SELECT COUNT(*) AS failures, TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS elapsed
                FROM login_attempts WHERE email_hash = ? AND created_at > NOW() - INTERVAL 1 HOUR'
            ), hash('sha256', $email), self::ACCOUNT_LIMIT),
            self::wait($pdo->prepare(
                'SELECT COUNT(*) AS failures, TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS elapsed
                FROM login_attempts WHERE ip_address = ? AND created_at > NOW() - INTERVAL 1 HOUR'
            ), $ipAddress, self::IP_LIMIT),
        );
    }

    private static function wait(PDOStatement $statement, string $value, int $limit): int
    {
        $statement->execute([$value]);
        $attempts = $statement->fetch();

        if ($attempts['failures'] < $limit) {
            return 0;
        }

        // Délai progressif : 1 minute au seuil, puis doublé à chaque nouvel échec, plafonné à 1 heure.
        $delay = min(3600, 60 * 2 ** ($attempts['failures'] - $limit));

        return max(0, $delay - $attempts['elapsed']);
    }
}
