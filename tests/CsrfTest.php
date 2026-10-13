<?php

declare(strict_types=1);

function postWithoutBrowser(string $path, string $body, array $headers): array
{
    $curl = curl_init(TEST_URL . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers]);
    $body = (string) curl_exec($curl);

    return ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'json' => json_decode($body, true)];
}

return [
    'un POST sans jeton CSRF est refusé' => function () {
        $response = postWithoutBrowser('/api/auth/login', '{"email":"x@example.test","password":"x"}', ['Content-Type: application/json']);

        assertSame(403, $response['status']);
        assertSame(['error' => 'Votre session a expiré. Rechargez la page puis réessayez.'], $response['json']);
    },

    'un POST avec un faux jeton CSRF est refusé, en en-tête comme en champ' => function () {
        assertSame(403, postWithoutBrowser('/api/auth/logout', '{}', ['Content-Type: application/json', 'X-CSRF-Token: faux'])['status']);
        assertSame(403, postWithoutBrowser('/api/auth/logout', '{"csrf":"faux"}', ['Content-Type: application/json'])['status']);
        assertSame(403, postWithoutBrowser('/api/auth/logout', '{"csrf":["tableau"]}', ['Content-Type: application/json'])['status']);
    },

    'un formulaire sans jeton revient sur sa page avec un message' => function () {
        $curl = curl_init(TEST_URL . '/api/auth/forgot-password');
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POSTFIELDS => 'email=x%40example.test', CURLOPT_REFERER => TEST_URL . '/forgot-password']);
        $response = (string) curl_exec($curl);

        assertSame(303, curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
        assertTrue(str_contains($response, 'Location: /forgot-password'), 'Retour attendu sur /forgot-password.');
    },

    'le jeton est le même dans la balise meta et dans chaque formulaire' => function () {
        $body = (new Browser())->get('/login')['body'];
        preg_match('/<meta name="csrf-token" content="(\w+)">/', $body, $meta);
        preg_match_all('/name="csrf" value="(\w+)"/', $body, $fields);

        assertSame(64, strlen($meta[1]));
        assertSame([$meta[1], $meta[1]], $fields[1], 'Les deux formulaires de /login doivent porter le jeton.');
    },

    'le jeton reste valable après la connexion' => function () {
        $browser = loggedIn(createUser());

        assertSame(200, $browser->json('/api/profile', ['name' => 'Toujours valable'])['status']);
    },
];
