<?php

declare(strict_types=1);

return [
    'le cookie de session est HttpOnly, SameSite=Lax et non Secure en HTTP' => function () {
        preg_match('/^Set-Cookie: PHPSESSID=.*$/mi', (new Browser())->get('/login')['headers'], $cookie);

        assertTrue(isset($cookie[0]), 'Aucun cookie de session envoyé.');
        assertTrue(str_contains($cookie[0], 'HttpOnly'), 'Le cookie de session doit être HttpOnly.');
        assertTrue(str_contains($cookie[0], 'SameSite=Lax'), 'Le cookie de session doit être SameSite=Lax.');
        assertTrue(!str_contains(strtolower($cookie[0]), 'secure'), 'En HTTP, le cookie ne doit pas être Secure.');
    },

    "un identifiant de session inventé n'est pas accepté" => function () {
        $curl = curl_init('http://' . TEST_HOST . '/login');
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => 'PHPSESSID=identifiantinvente123']);
        preg_match('/^Set-Cookie: PHPSESSID=([^;]+)/mi', (string) curl_exec($curl), $cookie);

        assertTrue(isset($cookie[1]) && $cookie[1] !== 'identifiantinvente123', 'Le serveur doit émettre un nouvel identifiant de session.');
    },

    'la connexion change l\'identifiant de session' => function () {
        $user = createUser();
        $browser = new Browser();
        preg_match('/PHPSESSID=([^;]+)/', $browser->get('/login')['headers'], $before);
        preg_match('/PHPSESSID=([^;]+)/', $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD])['headers'], $after);

        assertTrue(isset($before[1], $after[1]) && $before[1] !== $after[1], "L'identifiant de session doit changer à la connexion.");
    },
];
