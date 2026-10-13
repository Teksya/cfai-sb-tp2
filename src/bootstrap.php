<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
// Sous Windows, dirname() renvoie « \ » pour un script à la racine du site.
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

date_default_timezone_set('Europe/Paris');

spl_autoload_register(function (string $class): void {
    $file = ROOT_PATH . '/src/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require ROOT_PATH . '/src/helpers.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    // Secure dès que le site est servi en HTTPS ; le WAMP local reste en HTTP.
    'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
    // Lax et non Strict : avec Strict, un lien reçu par e-mail (« Voir mes locations ») arriverait déconnecté.
    'samesite' => 'Lax',
]);
session_start();
