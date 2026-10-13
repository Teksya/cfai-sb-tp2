<?php

declare(strict_types=1);

use App\Database;
use App\Models\User;

// Le vrai code n'est connu que haché : on le remplace par un code connu, comme si on lisait l'e-mail.
function knownCode(string $email, string $purpose): string
{
    Database::connection()
        ->prepare('UPDATE verification_codes SET code_hash = ? WHERE purpose = ? AND user_id = (SELECT id FROM users WHERE email = ?)')
        ->execute([password_hash('123456', PASSWORD_DEFAULT), $purpose, $email]);

    return '123456';
}

function auditActions(int $userId): array
{
    $statement = Database::connection()->prepare('SELECT action FROM audit_logs WHERE user_id = ? ORDER BY id');
    $statement->execute([$userId]);

    return $statement->fetchAll(PDO::FETCH_COLUMN);
}

return [
    'inscription, vérification, location puis résiliation' => function () {
        $browser = new Browser();
        $email = 'parcours@example.test';

        assertSame(['redirect' => '/verify'], $browser->json('/api/auth/register', ['name' => 'Parcours', 'email' => $email, 'password' => TEST_PASSWORD])['json']);
        assertSame('/login', $browser->get('/rentals')['location'], "Pas connecté tant que l'e-mail n'est pas vérifié.");
        assertSame(422, $browser->json('/api/auth/verify', ['code' => '000000'])['status']);
        assertSame(['redirect' => '/rentals'], $browser->json('/api/auth/verify', ['code' => knownCode($email, 'register')])['json']);
        assertTrue(User::findByEmail($email)['email_verified_at'] !== null, 'E-mail marqué vérifié.');

        $rentalId = $browser->json('/api/rentals', ['server_id' => 3, 'months' => 1])['json']['rental']['id'];
        assertSame(200, $browser->get("/rentals/{$rentalId}")['status']);
        assertSame(['redirect' => "/rentals/{$rentalId}"], $browser->json("/api/rentals/{$rentalId}/cancel")['json']);
        assertSame(409, $browser->json("/api/rentals/{$rentalId}/cancel")['status'], 'Une location résiliée ne peut pas l\'être deux fois.');
        assertSame(['rental_cancelled'], auditActions(User::findByEmail($email)['id']));
    },

    "la location d'un autre utilisateur est introuvable" => function () {
        $owner = loggedIn(createUser());
        $rentalId = $owner->json('/api/rentals', ['server_id' => 1, 'months' => 1])['json']['rental']['id'];
        $stranger = loggedIn(createUser());

        assertSame(404, $stranger->get("/rentals/{$rentalId}")['status']);
        assertSame(404, $stranger->json("/api/rentals/{$rentalId}/cancel")['status']);
    },

    'mot de passe oublié puis connexion avec le nouveau' => function () {
        $user = createUser();
        $browser = new Browser();

        assertSame(['redirect' => '/reset-password'], $browser->json('/api/auth/forgot-password', ['email' => $user['email']])['json']);
        assertSame(422, $browser->json('/api/auth/reset-password', ['code' => '000000', 'password' => 'nouveau-mot-de-passe'])['status']);
        assertSame(['redirect' => '/login?reset=1'], $browser->json('/api/auth/reset-password', ['code' => knownCode($user['email'], 'reset_password'), 'password' => 'nouveau-mot-de-passe'])['json']);

        assertSame(401, (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['status']);
        assertSame(['redirect' => '/rentals'], (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => 'nouveau-mot-de-passe'])['json']);
        assertSame(['password_reset'], auditActions($user['id']));
    },

    'mot de passe oublié : même réponse pour une adresse inconnue' => function () {
        $browser = new Browser();

        assertSame(['redirect' => '/reset-password'], $browser->json('/api/auth/forgot-password', ['email' => 'personne@example.test'])['json']);
        assertSame(['message' => 'Un nouveau code vous a été envoyé.'], $browser->json('/api/auth/resend')['json']);
        assertSame(['error' => 'Code invalide ou expiré.'], $browser->json('/api/auth/reset-password', ['code' => '123456', 'password' => 'nouveau-mot-de-passe'])['json']);
    },

    'double authentification : activation, code à la connexion, désactivation' => function () {
        $user = createUser();
        $browser = loggedIn($user);

        assertSame(422, $browser->json('/api/profile/two-factor', ['password' => 'mauvais', 'enabled' => '1'])['status']);
        assertSame(['redirect' => '/profile'], $browser->json('/api/profile/two-factor', ['password' => TEST_PASSWORD, 'enabled' => '1'])['json']);

        $second = new Browser();
        assertSame(['redirect' => '/verify'], $second->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['json']);
        assertSame('/login', $second->get('/rentals')['location'], 'Pas connecté avant le code.');
        assertTrue(str_contains($second->get('/verify')['body'], 'double authentification'), 'La page /verify doit annoncer la double authentification.');
        assertSame(['redirect' => '/rentals'], $second->json('/api/auth/verify', ['code' => knownCode($user['email'], 'login')])['json']);

        $second->json('/api/profile/two-factor', ['password' => TEST_PASSWORD, 'enabled' => '0']);
        assertSame(['two_factor_enabled', 'two_factor_disabled'], auditActions($user['id']));
        assertSame(['redirect' => '/rentals'], (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['json']);
    },

    'un code est invalidé après 5 essais erronés' => function () {
        $user = createUser(['two_factor_enabled' => true]);
        $browser = new Browser();
        $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD]);
        $code = knownCode($user['email'], 'login');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $browser->json('/api/auth/verify', ['code' => '000000']);
        }

        assertSame(422, $browser->json('/api/auth/verify', ['code' => $code])['status']);
    },

    'le changement de mot de passe est journalisé' => function () {
        $user = createUser();
        loggedIn($user)->json('/api/profile/password', ['current_password' => TEST_PASSWORD, 'password' => 'nouveau-mot-de-passe']);

        assertSame(['password_changed'], auditActions($user['id']));
    },
];
