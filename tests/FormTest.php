<?php

declare(strict_types=1);

use App\Database;
use App\Models\User;

return [
    'les formulaires visent une vraie URL en POST' => function () {
        $body = (new Browser())->get('/login')['body'];

        assertTrue(str_contains($body, 'action="/api/auth/login" method="post"'), 'Le formulaire de connexion doit avoir une action.');
        assertTrue(str_contains($body, 'action="/api/auth/register" method="post"'), "Le formulaire d'inscription doit avoir une action.");
    },

    'une connexion sans JavaScript redirige vers l\'espace client' => function () {
        $user = createUser();
        $browser = new Browser();
        $response = $browser->form('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD], TEST_URL . '/login');

        assertSame(303, $response['status']);
        assertSame('/rentals', $response['location']);
        assertSame(200, $browser->get('/rentals')['status']);
    },

    'une erreur sans JavaScript est affichée une seule fois sur la page du formulaire' => function () {
        $browser = new Browser();
        $response = $browser->form('/api/auth/login', ['email' => 'inconnu@example.test', 'password' => 'mauvais'], TEST_URL . '/login');

        assertSame(303, $response['status']);
        assertSame('/login', $response['location']);
        assertTrue(str_contains($browser->get('/login')['body'], 'Email ou mot de passe incorrect.'), "Le message d'erreur doit s'afficher.");
        assertTrue(!str_contains($browser->get('/login')['body'], 'Email ou mot de passe incorrect.'), 'Le message ne doit pas réapparaître.');
    },

    'un succès sans JavaScript est affiché sous le bon formulaire' => function () {
        $user = createUser();
        $browser = loggedIn($user);
        $response = $browser->form('/api/profile', ['name' => 'Nouveau nom'], TEST_URL . '/profile');

        assertSame('/profile', $response['location']);
        assertSame('Nouveau nom', User::find($user['id'])['name']);
        $page = $browser->get('/profile')['body'];
        assertTrue(str_contains($page, 'Profil mis à jour.'), 'Le message de succès doit s\'afficher.');
        assertSame(1, substr_count($page, 'Profil mis à jour.'), 'Le message ne doit apparaître que sous le formulaire concerné.');
    },

    'une location et une résiliation fonctionnent sans JavaScript' => function () {
        $browser = loggedIn(createUser());

        assertSame('/rentals', $browser->form('/api/rentals', ['server_id' => 1, 'months' => 2], TEST_URL . '/servers/1')['location']);
        $rentalId = (int) Database::connection()->query('SELECT id FROM rentals')->fetchColumn();

        assertSame("/rentals/{$rentalId}", $browser->form("/api/rentals/{$rentalId}/cancel", [], TEST_URL . "/rentals/{$rentalId}")['location']);
        assertSame('cancelled', Database::connection()->query('SELECT status FROM rentals')->fetchColumn());
    },

    'la déconnexion fonctionne sans JavaScript' => function () {
        $browser = loggedIn(createUser());

        assertSame('/', $browser->form('/api/auth/logout')['location']);
        assertSame('/login', $browser->get('/rentals')['location']);
    },

    "le Referer ne permet pas de rediriger hors du site" => function () {
        $browser = new Browser();

        foreach (['https://evil.example//evil.example', 'https://evil.example/\\evil.example', 'javascript:alert(1)'] as $referer) {
            assertSame('/', $browser->form('/api/auth/login', ['email' => 'x@example.test', 'password' => 'x'], $referer)['location'], $referer);
        }
    },

    "l'API répond toujours en JSON aux appels JavaScript" => function () {
        $response = loggedIn(createUser())->json('/api/auth/logout');

        assertSame(200, $response['status']);
        assertSame(['redirect' => '/'], $response['json']);
    },
];
