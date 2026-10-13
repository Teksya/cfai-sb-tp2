<?php

declare(strict_types=1);

use App\Database;
use App\Models\Rental;
use App\Models\Server;

return [
    "MySQL utilise le décalage horaire de PHP, heure d'été comprise" => function () {
        $row = Database::connection()->query('SELECT @@session.time_zone AS zone, UNIX_TIMESTAMP(NOW()) AS now')->fetch();

        assertSame(date('P'), $row['zone']);
        assertTrue(abs((int) $row['now'] - time()) <= 2, "L'horloge MySQL diverge de celle de PHP.");
        assertSame(date('Y-m-d H:i'), date('Y-m-d H:i', strtotime(Database::connection()->query('SELECT NOW()')->fetchColumn())));
    },

    "une location qui finit aujourd'hui (heure de Paris) est active et occupe le stock" => function () {
        $user = createUser();
        $id = Rental::create(1, $user['id'], date('Y-m-d', strtotime('-1 month')), date('Y-m-d'), 9.9);

        assertSame('active', Rental::find($id, $user['id'])['state']);
        assertSame(9, Server::find(1)['available']);
    },

    "une location finie hier est terminée et libère le stock" => function () {
        $user = createUser();
        $id = Rental::create(1, $user['id'], date('Y-m-d', strtotime('-1 month')), date('Y-m-d', strtotime('-1 day')), 9.9);

        assertSame('expired', Rental::find($id, $user['id'])['state']);
        assertSame(10, Server::find(1)['available']);
    },
];
