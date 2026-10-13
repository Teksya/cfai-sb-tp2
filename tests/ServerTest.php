<?php

declare(strict_types=1);

return [
    'le catalogue renvoie les 6 serveurs de démo' => function () {
        $response = (new Browser())->get('/api/servers');

        assertSame(200, $response['status']);
        assertSame(6, count($response['json']['servers']));
    },

    'un serveur inconnu renvoie 404' => function () {
        $response = (new Browser())->get('/api/servers/999');

        assertSame(404, $response['status']);
        assertSame(['error' => 'Serveur introuvable.'], $response['json']);
    },

    'une route API inconnue renvoie 404 en JSON' => function () {
        $response = (new Browser())->get('/api/nope');

        assertSame(404, $response['status']);
        assertSame(['error' => 'Route introuvable.'], $response['json']);
    },
];
