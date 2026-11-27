<?php

declare(strict_types=1);

use App\Auth;
use App\Logger;
use App\Models\Setting;
use App\Router;

require __DIR__ . '/../src/bootstrap.php';

// Le détail d'une erreur va dans le journal, jamais à l'écran du visiteur.
set_exception_handler(function (Throwable $exception): void {
    Logger::error("{class} : {message} ({file}:{line})\n{trace}", [
        'class' => $exception::class,
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString(),
    ]);

    // Une vue à moitié rendue ne doit pas précéder la page d'erreur.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (str_starts_with(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE_PATH)), '/api/')) {
        json(['error' => 'Une erreur interne est survenue. Réessayez dans quelques instants.'], 500);
    }

    http_response_code(500);
    view('errors/500', ['title' => 'Erreur interne']);
});

define('CSP_NONCE', base64_encode(random_bytes(16)));

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . CSP_NONCE . "'; "
    . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; "
    . "connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

if (($_SERVER['HTTPS'] ?? 'off') !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Toute écriture doit présenter le jeton CSRF de la session : en-tête X-CSRF-Token (JavaScript) ou champ caché csrf.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? requestBody()['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals(csrfToken(), $csrf)) {
        json(['error' => 'Votre session a expiré. Rechargez la page puis réessayez.'], 403);
    }
}

// Pendant la maintenance, seule la connexion reste ouverte : un administrateur doit pouvoir entrer pour la couper.
$path = rtrim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/', strlen(BASE_PATH)), '/') ?: '/';
$maintenanceOpenPaths = ['/login', '/verify', '/api/auth/login', '/api/auth/verify', '/api/auth/resend', '/api/auth/logout'];

if (Setting::get('maintenance') === '1' && !in_array($path, $maintenanceOpenPaths, true) && !Auth::isAdmin()) {
    if (str_starts_with($path, '/api/')) {
        json(['error' => 'Le site est en maintenance. Réessayez dans quelques instants.'], 503);
    }

    http_response_code(503);
    view('errors/maintenance', ['title' => 'Maintenance', 'message' => Setting::get('maintenance_message') ?? '']);
    exit;
}

$router = new Router();

require ROOT_PATH . '/routes/web.php';
require ROOT_PATH . '/routes/api.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
