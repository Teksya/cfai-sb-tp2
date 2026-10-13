<?php

declare(strict_types=1);

use App\Router;

require __DIR__ . '/../src/bootstrap.php';

// Toute écriture doit présenter le jeton CSRF de la session : en-tête X-CSRF-Token (JavaScript) ou champ caché csrf.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? requestBody()['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals(csrfToken(), $csrf)) {
        json(['error' => 'Votre session a expiré. Rechargez la page puis réessayez.'], 403);
    }
}

$router = new Router();

require ROOT_PATH . '/routes/web.php';
require ROOT_PATH . '/routes/api.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
