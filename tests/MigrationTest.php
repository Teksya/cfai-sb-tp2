<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

function tables(): array
{
    return Database::connection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
}

return [
    'relancer les migrations ne réapplique rien' => function () {
        assertSame([], Migrator::migrate());
    },

    'toutes les migrations sont réversibles puis réapplicables' => function () {
        $before = tables();

        while (Migrator::rollback() !== null) {
        }

        assertSame(['migrations'], tables(), 'Après annulation complète, seule la table migrations doit rester.');

        Migrator::migrate();
        sort($before);
        $after = tables();
        sort($after);
        assertSame($before, $after);
    },

    'le seed peut être relancé sans créer de doublon' => function () {
        Migrator::seed();

        assertSame(6, (int) Database::connection()->query('SELECT COUNT(*) FROM servers')->fetchColumn());
    },

    'toutes les tables sont en InnoDB' => function () {
        $engines = Database::connection()->query("SELECT DISTINCT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll(PDO::FETCH_COLUMN);

        assertSame(['InnoDB'], $engines);
    },
];
