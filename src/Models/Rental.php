<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use DateTimeImmutable;

final class Rental
{
    // La date du jour est passée par PHP (premier paramètre) pour ne dépendre que de son fuseau.
    private const QUERY = "SELECT r.*, s.name AS server_name, s.game, s.icon, s.cpu, s.ram_gb, s.storage_gb, s.datacenter, s.port, s.slots,
            CASE
                WHEN r.status = 'cancelled' THEN 'cancelled'
                WHEN r.end_date >= ? THEN 'active'
                ELSE 'expired'
            END AS state
        FROM rentals r
        JOIN servers s ON s.id = r.server_id";

    // Même jour N mois plus tard ; si ce jour n'existe pas (31 janvier + 1 mois), dernier jour du mois.
    public static function endDate(DateTimeImmutable $start, int $months): DateTimeImmutable
    {
        $end = $start->modify("first day of +{$months} months");

        return $end->setDate((int) $end->format('Y'), (int) $end->format('m'), min((int) $start->format('d'), (int) $end->format('t')));
    }

    public static function create(int $serverId, int $userId, string $startDate, string $endDate, float $totalPrice): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO rentals (server_id, user_id, start_date, end_date, total_price) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$serverId, $userId, $startDate, $endDate, $totalPrice]);

        return (int) $pdo->lastInsertId();
    }

    public static function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(self::QUERY . ' WHERE r.user_id = ? ORDER BY r.start_date DESC, r.id DESC');
        $statement->execute([date('Y-m-d'), $userId]);

        return $statement->fetchAll();
    }

    public static function find(int $id, int $userId): ?array
    {
        $statement = Database::connection()->prepare(self::QUERY . ' WHERE r.id = ? AND r.user_id = ?');
        $statement->execute([date('Y-m-d'), $id, $userId]);

        return $statement->fetch() ?: null;
    }

    public static function cancel(int $id): void
    {
        Database::connection()
            ->prepare("UPDATE rentals SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?")
            ->execute([$id]);
    }
}
