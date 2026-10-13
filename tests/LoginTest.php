<?php

declare(strict_types=1);

use App\Database;

function failLogin(Browser $browser, string $email, int $times): void
{
    for ($attempt = 1; $attempt <= $times; $attempt++) {
        assertSame(401, $browser->json('/api/auth/login', ['email' => $email, 'password' => 'mauvais'])['status'], "Échec n° {$attempt}");
    }
}

return [
    'un compte est bloqué après 5 échecs, même avec le bon mot de passe' => function () {
        $user = createUser();
        $browser = new Browser();
        failLogin($browser, $user['email'], 5);

        $response = $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD]);
        assertSame(429, $response['status']);
        assertSame(['error' => 'Trop de tentatives de connexion. Réessayez dans 1 minute.'], $response['json']);
    },

    'le délai double à chaque nouvel échec après le blocage' => function () {
        $user = createUser();
        $browser = new Browser();
        failLogin($browser, $user['email'], 5);
        Database::connection()->exec('UPDATE login_attempts SET created_at = created_at - INTERVAL 61 SECOND');
        failLogin($browser, $user['email'], 1);

        assertSame('Trop de tentatives de connexion. Réessayez dans 2 minutes.', $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['json']['error']);
    },

    'la connexion redevient possible une fois le délai écoulé' => function () {
        $user = createUser();
        $browser = new Browser();
        failLogin($browser, $user['email'], 5);
        Database::connection()->exec('UPDATE login_attempts SET created_at = created_at - INTERVAL 61 SECOND');

        assertSame(['redirect' => '/rentals'], $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['json']);
        assertSame(0, (int) Database::connection()->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn(), 'Une connexion réussie efface les échecs du compte.');
    },

    'une adresse inconnue est freinée comme un vrai compte' => function () {
        $browser = new Browser();
        failLogin($browser, 'inconnu@example.test', 5);

        assertSame(429, $browser->json('/api/auth/login', ['email' => 'inconnu@example.test', 'password' => 'mauvais'])['status']);
    },

    'une même IP est bloquée après 20 échecs, tous comptes confondus' => function () {
        $browser = new Browser();

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            failLogin($browser, "victime{$attempt}@example.test", 1);
        }

        $user = createUser();
        assertSame(429, $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['status']);
    },

    "aucune adresse e-mail n'est stockée en clair" => function () {
        failLogin(new Browser(), 'secret@example.test', 1);

        assertSame(hash('sha256', 'secret@example.test'), Database::connection()->query('SELECT email_hash FROM login_attempts')->fetchColumn());
    },
];
