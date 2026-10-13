<?php

declare(strict_types=1);

use App\Models\User;

return [
    "l'inscription hache le mot de passe en Argon2id" => function () {
        (new Browser())->json('/api/auth/register', ['name' => 'Nouveau', 'email' => 'nouveau@example.test', 'password' => TEST_PASSWORD]);

        assertTrue(str_starts_with(User::findByEmail('nouveau@example.test')['password_hash'], '$argon2id$'), 'Hachage Argon2id attendu.');
    },

    'un ancien hachage bcrypt est converti en Argon2id à la connexion' => function () {
        $user = createUser();
        User::updatePassword($user['id'], password_hash(TEST_PASSWORD, PASSWORD_BCRYPT));

        loggedIn($user);
        $hash = User::find($user['id'])['password_hash'];

        assertTrue(str_starts_with($hash, '$argon2id$'), 'Le hachage aurait dû être converti.');
        assertTrue(password_verify(TEST_PASSWORD, $hash), 'Le mot de passe doit rester le même.');
        loggedIn($user);
    },

    'un mot de passe erroné ne modifie pas le hachage' => function () {
        $user = createUser();
        User::updatePassword($user['id'], password_hash(TEST_PASSWORD, PASSWORD_BCRYPT));
        $before = User::find($user['id'])['password_hash'];

        (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => 'mauvais']);

        assertSame($before, User::find($user['id'])['password_hash']);
    },

    'le changement de mot de passe hache en Argon2id' => function () {
        $user = createUser();
        loggedIn($user)->json('/api/profile/password', ['current_password' => TEST_PASSWORD, 'password' => 'nouveau-mot-de-passe']);

        $hash = User::find($user['id'])['password_hash'];
        assertTrue(str_starts_with($hash, '$argon2id$') && password_verify('nouveau-mot-de-passe', $hash), 'Nouveau hachage Argon2id attendu.');
    },
];
