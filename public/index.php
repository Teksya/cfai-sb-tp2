<?php

declare(strict_types=1);

use App\Router;

require __DIR__ . '/../src/bootstrap.php';

$router = new Router();

require ROOT_PATH . '/routes/web.php';
require ROOT_PATH . '/routes/api.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
