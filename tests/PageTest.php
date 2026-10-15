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

    'les pages légales sont publiques et liées depuis le pied de page de chaque page' => function () {
        $browser = new Browser();
        $titles = ['/legal' => 'Mentions légales', '/terms' => 'Conditions générales', '/privacy' => 'Politique de confidentialité'];

        foreach ($titles as $path => $title) {
            $response = $browser->get($path);
            assertSame(200, $response['status'], $path);
            assertTrue(str_contains($response['body'], "<title>{$title} · Spawnly</title>"), "Titre attendu sur {$path}.");
        }

        foreach (['/', '/servers', '/login', '/page-inexistante'] as $page) {
            $body = $browser->get($page)['body'];

            foreach (array_keys($titles) as $path) {
                assertTrue(str_contains($body, "href=\"{$path}\""), "Lien {$path} attendu dans le pied de page de {$page}.");
            }
        }
    },

    "la politique de confidentialité cite les sous-traitants et l'unique cookie" => function () {
        $body = (new Browser())->get('/privacy')['body'];

        foreach (['Mailjet', 'Google Fonts', 'PHPSESSID', 'CNIL'] as $mention) {
            assertTrue(str_contains($body, $mention), "{$mention} doit figurer dans la politique de confidentialité.");
        }
    },

    'un visiteur est renvoyé vers la connexion depuis les pages protégées' => function () {
        $browser = new Browser();

        foreach (['/rentals', '/rentals/1', '/profile'] as $path) {
            assertSame('/login', $browser->get($path)['location'], $path);
        }
    },
];
