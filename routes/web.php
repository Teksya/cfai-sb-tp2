<?php

declare(strict_types=1);

use App\Controllers\PageController;

$router->get('/', [PageController::class, 'home']);
$router->get('/servers', [PageController::class, 'servers']);
$router->get('/servers/{id}', [PageController::class, 'server']);
$router->get('/login', [PageController::class, 'login']);
$router->get('/register', [PageController::class, 'register']);
$router->get('/verify', [PageController::class, 'verify']);
$router->get('/forgot-password', [PageController::class, 'forgotPassword']);
$router->get('/reset-password', [PageController::class, 'resetPassword']);
$router->get('/rentals', [PageController::class, 'rentals']);
$router->get('/rentals/{id}', [PageController::class, 'rental']);
$router->get('/profile', [PageController::class, 'profile']);
$router->get('/legal', [PageController::class, 'legalNotice']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/privacy', [PageController::class, 'privacy']);
