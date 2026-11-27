<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ProfileController;
use App\Controllers\RentalController;
use App\Controllers\ServerController;

$router->get('/api/me', [AuthController::class, 'me']);
$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/verify', [AuthController::class, 'verify']);
$router->post('/api/auth/resend', [AuthController::class, 'resend']);
$router->post('/api/auth/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/api/auth/reset-password', [AuthController::class, 'resetPassword']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);
$router->post('/api/profile', [ProfileController::class, 'update']);
$router->post('/api/profile/password', [ProfileController::class, 'password']);
$router->post('/api/profile/two-factor', [ProfileController::class, 'twoFactor']);
$router->get('/api/servers', [ServerController::class, 'index']);
$router->get('/api/servers/{id}', [ServerController::class, 'show']);
$router->get('/api/rentals', [RentalController::class, 'index']);
$router->post('/api/rentals', [RentalController::class, 'store']);
$router->get('/api/rentals/{id}', [RentalController::class, 'show']);
$router->post('/api/rentals/{id}/cancel', [RentalController::class, 'cancel']);
$router->post('/api/admin/users/{id}/role', [AdminController::class, 'updateRole']);
$router->post('/api/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
$router->post('/api/admin/password', [AdminController::class, 'resetPassword']);
$router->post('/api/admin/emails/smtp', [AdminController::class, 'updateSmtp']);
$router->post('/api/admin/emails/test', [AdminController::class, 'sendTestEmail']);
$router->post('/api/admin/maintenance', [AdminController::class, 'updateMaintenance']);
