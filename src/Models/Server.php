<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class Server
{
    private const QUERY = "SELECT s.*, CAST(s.stock AS SIGNED) - (
            SELECT COUNT(*) FROM rentals r
            WHERE r.server_id = s.id AND r.status = 'active' AND r.end_date >= CURDATE()
        ) AS available
        FROM servers s";

    public static function all(): array
    {
        return Database::connection()->query(self::QUERY . ' ORDER BY s.id')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(self::QUERY . ' WHERE s.id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }
}
