<?php

declare(strict_types=1);

use App\Database;
use App\Models\Rental;

return [
    'le dernier exemplaire en stock ne peut être loué qu\'une fois' => function () {
        Database::connection()->exec('UPDATE servers SET stock = 1 WHERE id = 5');

        assertSame(201, loggedIn(createUser())->json('/api/rentals', ['server_id' => 5, 'months' => 1])['status']);

        $response = loggedIn(createUser())->json('/api/rentals', ['server_id' => 5, 'months' => 1]);
        assertSame(409, $response['status']);
        assertSame(['error' => 'Cette offre est en rupture de stock.'], $response['json']);
        assertSame(1, (int) Database::connection()->query('SELECT COUNT(*) FROM rentals WHERE server_id = 5')->fetchColumn());
    },

    'la vérification du stock attend le verrou posé par une location concurrente' => function () {
        $db = config()['db'];
        $concurrent = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']}", $db['user'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $concurrent->beginTransaction();
        $concurrent->query('SELECT id FROM servers WHERE id = 1 FOR UPDATE');
        Database::connection()->exec('SET innodb_lock_wait_timeout = 1');
        $user = createUser();

        try {
            Rental::create(1, $user['id'], date('Y-m-d'), date('Y-m-d', strtotime('+1 month')), 9.9);
            $errorCode = null;
        } catch (PDOException $exception) {
            $errorCode = $exception->errorInfo[1];
        } finally {
            $concurrent->rollBack();
            Database::connection()->rollBack();
            Database::connection()->exec('SET innodb_lock_wait_timeout = DEFAULT');
        }

        assertSame(1205, $errorCode, 'Rental::create() aurait dû attendre le verrou du serveur (erreur MySQL 1205).');
    },

    'la fin de location garde le même jour quand il existe' => function () {
        assertSame('2026-02-15', Rental::endDate(new DateTimeImmutable('2026-01-15'), 1)->format('Y-m-d'));
        assertSame('2027-01-31', Rental::endDate(new DateTimeImmutable('2026-01-31'), 12)->format('Y-m-d'));
    },

    'la fin de location ne déborde pas sur le mois suivant' => function () {
        assertSame('2026-02-28', Rental::endDate(new DateTimeImmutable('2026-01-31'), 1)->format('Y-m-d'));
        assertSame('2028-02-29', Rental::endDate(new DateTimeImmutable('2028-01-30'), 1)->format('Y-m-d'));
        assertSame('2026-04-30', Rental::endDate(new DateTimeImmutable('2026-03-31'), 1)->format('Y-m-d'));
        assertSame('2026-04-30', Rental::endDate(new DateTimeImmutable('2026-01-31'), 3)->format('Y-m-d'));
    },

    'une location calcule sa fin et son prix' => function () {
        $response = loggedIn(createUser())->json('/api/rentals', ['server_id' => 1, 'months' => 3]);

        assertSame(201, $response['status']);
        assertSame(Rental::endDate(new DateTimeImmutable('today'), 3)->format('Y-m-d'), $response['json']['rental']['end_date']);
        assertSame(29.7, $response['json']['rental']['total_price']);
    },

    'une durée hors 1 à 12 mois est refusée' => function () {
        $browser = loggedIn(createUser());

        assertSame(422, $browser->json('/api/rentals', ['server_id' => 1, 'months' => 0])['status']);
        assertSame(422, $browser->json('/api/rentals', ['server_id' => 1, 'months' => 13])['status']);
    },
];
