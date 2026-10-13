<?php

declare(strict_types=1);

function responseHeader(array $response, string $name): ?string
{
    return preg_match('/^' . preg_quote($name, '/') . ': (.*)$/mi', $response['headers'], $value) === 1 ? trim($value[1]) : null;
}

return [
    'les pages envoient les en-têtes de sécurité' => function () {
        $response = (new Browser())->get('/login');

        assertSame('nosniff', responseHeader($response, 'X-Content-Type-Options'));
        assertSame('DENY', responseHeader($response, 'X-Frame-Options'));
        assertSame('strict-origin-when-cross-origin', responseHeader($response, 'Referrer-Policy'));
        assertSame('camera=(), microphone=(), geolocation=(), payment=()', responseHeader($response, 'Permissions-Policy'));
        assertTrue(str_contains((string) responseHeader($response, 'Content-Security-Policy'), "frame-ancestors 'none'"), 'CSP attendue.');
    },

    "le script en ligne porte le nonce de la CSP, qui change à chaque requête" => function () {
        $browser = new Browser();
        $first = $browser->get('/');
        preg_match("/'nonce-([^']+)'/", (string) responseHeader($first, 'Content-Security-Policy'), $nonce);

        assertTrue(str_contains($first['body'], "<script nonce=\"{$nonce[1]}\">"), 'Le script du thème doit porter le nonce.');
        assertTrue(!str_contains((string) responseHeader($browser->get('/'), 'Content-Security-Policy'), $nonce[1]), 'Le nonce doit être unique par requête.');
    },

    "la CSP n'autorise pas les scripts en ligne sans nonce" => function () {
        $policy = (string) responseHeader((new Browser())->get('/'), 'Content-Security-Policy');
        preg_match('/script-src ([^;]+)/', $policy, $scripts);

        assertTrue(!str_contains($scripts[1], 'unsafe-inline') && !str_contains($scripts[1], 'unsafe-eval'), 'script-src ne doit pas contenir unsafe-inline ni unsafe-eval.');
    },

    "HSTS n'est pas envoyé en HTTP" => function () {
        assertSame(null, responseHeader((new Browser())->get('/'), 'Strict-Transport-Security'));
    },

    "l'API envoie aussi les en-têtes" => function () {
        assertSame('nosniff', responseHeader((new Browser())->get('/api/servers'), 'X-Content-Type-Options'));
    },
];
