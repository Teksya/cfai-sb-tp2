<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Rental;
use App\Models\Server;
use App\Models\User;
use App\Models\VerificationPurpose;

final class PageController
{
    public function home(): void
    {
        $servers = Server::all();

        view('home', [
            'title' => 'Accueil',
            'servers' => $servers,
            'gameCount' => count(array_unique(array_column($servers, 'game'))),
            'datacenterCount' => count(array_unique(array_column($servers, 'datacenter'))),
            'stockCount' => array_sum(array_map(fn (array $server) => max(0, $server['available']), $servers)),
            'minPrice' => $servers === [] ? null : min(array_column($servers, 'price_per_month')),
        ]);
    }

    public function servers(): void
    {
        view('servers/index', [
            'title' => 'Serveurs',
            'servers' => Server::all(),
        ]);
    }

    public function server(string $id): void
    {
        $server = Server::find((int) $id);

        if ($server === null) {
            http_response_code(404);
            view('errors/404', ['title' => 'Page introuvable']);
            return;
        }

        view('servers/show', [
            'title' => $server['name'],
            'server' => $server,
        ]);
    }

    public function login(): void
    {
        if (Auth::check()) {
            redirect('/rentals');
        }

        view('auth/index', [
            'title' => 'Connexion',
            'tab' => 'login',
            'passwordReset' => isset($_GET['reset']),
        ]);
    }

    public function register(): void
    {
        if (Auth::check()) {
            redirect('/rentals');
        }

        view('auth/index', [
            'title' => 'Inscription',
            'tab' => 'register',
            'passwordReset' => false,
        ]);
    }

    public function verify(): void
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null || $pending['purpose'] === VerificationPurpose::ResetPassword) {
            redirect('/login');
        }

        view('auth/verify', [
            'title' => 'Vérification',
            'pending' => $pending,
        ]);
    }

    public function forgotPassword(): void
    {
        view('auth/forgot-password', ['title' => 'Mot de passe oublié']);
    }

    public function resetPassword(): void
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null || $pending['purpose'] !== VerificationPurpose::ResetPassword) {
            redirect('/forgot-password');
        }

        view('auth/reset-password', [
            'title' => 'Nouveau mot de passe',
            'email' => $pending['email'],
        ]);
    }

    public function rentals(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }

        $rentals = Rental::forUser((int) Auth::id());
        $activeRentals = array_filter($rentals, fn (array $rental) => $rental['state'] === 'active');

        view('rentals/index', [
            'title' => 'Mes locations',
            'rentals' => $rentals,
            'activeCount' => count($activeRentals),
            'totalSpent' => array_sum(array_column($rentals, 'total_price')),
            'nextEndDate' => $activeRentals === [] ? null : min(array_column($activeRentals, 'end_date')),
        ]);
    }

    public function rental(string $id): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }

        $rental = Rental::find((int) $id, (int) Auth::id());

        if ($rental === null) {
            http_response_code(404);
            view('errors/404', ['title' => 'Page introuvable']);
            return;
        }

        view('rentals/show', [
            'title' => $rental['server_name'],
            'rental' => $rental,
        ]);
    }

    public function profile(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }

        view('profile/index', [
            'title' => 'Profil',
            'user' => User::find((int) Auth::id()),
        ]);
    }

    public function legalNotice(): void
    {
        view('legal/notice', ['title' => 'Mentions légales']);
    }

    public function terms(): void
    {
        view('legal/terms', ['title' => 'Conditions générales']);
    }

    public function privacy(): void
    {
        view('legal/privacy', ['title' => 'Politique de confidentialité']);
    }
}
