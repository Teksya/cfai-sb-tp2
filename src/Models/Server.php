<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class Server
{
    // La date du jour est passée par PHP (premier paramètre) pour ne dépendre que de son fuseau.
    private const QUERY = "SELECT s.*, CAST(s.stock AS SIGNED) - (
            SELECT COUNT(*) FROM rentals r
            WHERE r.server_id = s.id AND r.status = 'active' AND r.end_date >= ?
        ) AS available
        FROM servers s";

    public static function all(): array
    {
        $statement = Database::connection()->prepare(self::QUERY . ' ORDER BY s.id');
        $statement->execute([date('Y-m-d')]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(self::QUERY . ' WHERE s.id = ?');
        $statement->execute([date('Y-m-d'), $id]);

        return $statement->fetch() ?: null;
    }
}
