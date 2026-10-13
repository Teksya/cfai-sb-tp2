<?php

declare(strict_types=1);

use App\Database;

return [
    "l'accueil s'affiche même avec un catalogue vide" => function () {
        Database::connection()->exec('DELETE FROM servers');

        assertSame(200, (new Browser())->get('/')['status']);
    },

    'un visiteur accède aux pages de connexion et d\'inscription' => function () {
        $browser = new Browser();

        assertSame(200, $browser->get('/login')['status']);
        assertSame(200, $browser->get('/register')['status']);
    },

    'un utilisateur connecté est renvoyé vers son espace depuis connexion et inscription' => function () {
        $browser = loggedIn(createUser());

        foreach (['/login', '/register'] as $path) {
            $response = $browser->get($path);
            assertSame(302, $response['status'], $path);
            assertSame('/rentals', $response['location'], $path);
        }
    },

    'un visiteur est renvoyé vers la connexion depuis les pages protégées' => function () {
        $browser = new Browser();

        foreach (['/rentals', '/rentals/1', '/profile'] as $path) {
            assertSame('/login', $browser->get($path)['location'], $path);
        }
    },
];
