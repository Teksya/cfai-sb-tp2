<?php

declare(strict_types=1);

use App\Models\Rental;

return [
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
