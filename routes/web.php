<?php

declare(strict_types=1);

use App\Controllers\AdminController;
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
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->get('/admin/password', [AdminController::class, 'password']);
$router->get('/admin/emails', [AdminController::class, 'emails']);
$router->get('/admin/maintenance', [AdminController::class, 'maintenance']);
