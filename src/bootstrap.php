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

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
