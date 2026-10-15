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

    "la CSP n'autorise ni les styles en ligne ni le CDN de Tailwind" => function () {
        $policy = (string) responseHeader((new Browser())->get('/'), 'Content-Security-Policy');
        preg_match('/style-src ([^;]+)/', $policy, $styles);

        assertTrue(!str_contains($styles[1], 'unsafe-inline'), 'style-src ne doit pas contenir unsafe-inline.');
        assertTrue(!str_contains($policy, 'cdn.jsdelivr.net'), 'La CSP ne doit plus autoriser jsDelivr.');
    },

    'les pages chargent le CSS généré, servi par le site' => function () {
        $browser = new Browser();
        $page = $browser->get('/');
        $stylesheet = $browser->get('/assets/css/app.css');

        assertTrue(str_contains($page['body'], 'href="/assets/css/app.css"'), 'Le layout doit charger assets/css/app.css.');
        assertTrue(!str_contains($page['body'], 'cdn.jsdelivr.net'), 'Le script CDN de Tailwind ne doit plus être chargé.');
        assertSame(200, $stylesheet['status']);
        assertTrue(str_contains($stylesheet['body'], '.btn-primary'), 'Le CSS généré doit contenir les composants du design system.');
    },

    "aucune vue n'a de style en ligne, que la CSP bloquerait" => function () {
        $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT_PATH . '/views', FilesystemIterator::SKIP_DOTS));

        foreach ($views as $view) {
            // Les e-mails ne sont pas soumis à la CSP et les clients mail exigent des styles en ligne.
            if (str_contains($view->getPathname(), 'emails')) {
                continue;
            }

            $html = (string) file_get_contents($view->getPathname());
            assertTrue(!str_contains($html, 'style=') && !str_contains($html, '<style'), "Style en ligne dans {$view->getFilename()}.");
        }
    },

    "HSTS n'est pas envoyé en HTTP" => function () {
        assertSame(null, responseHeader((new Browser())->get('/'), 'Strict-Transport-Security'));
    },

    "l'API envoie aussi les en-têtes" => function () {
        assertSame('nosniff', responseHeader((new Browser())->get('/api/servers'), 'X-Content-Type-Options'));
    },
];
