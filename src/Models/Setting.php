<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class Setting
{
    public static function get(string $name): ?string
    {
        $statement = Database::connection()->prepare('SELECT value FROM settings WHERE name = ?');
        $statement->execute([$name]);
        $value = $statement->fetchColumn();

        return $value === false ? null : $value;
    }

    public static function set(string $name, string $value): void
    {
        Database::connection()
            ->prepare('INSERT INTO settings (name, value) VALUES (?, ?) AS new ON DUPLICATE KEY UPDATE value = new.value')
            ->execute([$name, $value]);
    }
}
