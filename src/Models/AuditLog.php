<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class AuditLog
{
    public static function record(int $userId, string $action, ?string $details = null): void
    {
        Database::connection()
            ->prepare('INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR']]);
    }
}
