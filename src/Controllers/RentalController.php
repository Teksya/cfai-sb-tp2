<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Mailer;
use App\Models\AuditLog;
use App\Models\Rental;
use App\Models\Server;
use DateTimeImmutable;

final class RentalController
{
    public function index(): void
    {
        json(['rentals' => Rental::forUser(Auth::requireUser()['id'])]);
    }

    public function show(string $id): void
    {
        $rental = Rental::find((int) $id, Auth::requireUser()['id']);

        if ($rental === null) {
            json(['error' => 'Location introuvable.'], 404);
        }

        json(['rental' => $rental]);
    }

    public function cancel(string $id): void
    {
        $user = Auth::requireUser();
        $rental = Rental::find((int) $id, $user['id']);

        if ($rental === null) {
            json(['error' => 'Location introuvable.'], 404);
        }

        if ($rental['state'] !== 'active') {
            json(['error' => 'Cette location n\'est plus active.'], 409);
        }

        Rental::cancel($rental['id']);
        AuditLog::record($user['id'], 'rental_cancelled', "Location n° {$rental['id']}");
        Mailer::send($user['email'], $user['name'], 'Résiliation de votre location', 'cancellation', [
            'name' => $user['name'],
            'serverName' => $rental['server_name'],
        ]);

        json(['redirect' => "/rentals/{$rental['id']}"]);
    }

    public function store(): void
    {
        $user = Auth::requireUser();
        $data = requestBody();
        $serverId = (int) ($data['server_id'] ?? 0);
        $months = (int) ($data['months'] ?? 0);

        if ($months < 1 || $months > 12) {
            json(['error' => 'La durée doit être comprise entre 1 et 12 mois.'], 422);
        }

        $server = Server::find($serverId);

        if ($server === null) {
            json(['error' => 'Serveur introuvable.'], 404);
        }

        $start = new DateTimeImmutable('today');
        $end = Rental::endDate($start, $months);
        $total = round((float) $server['price_per_month'] * $months, 2);

        $rentalId = Rental::create($serverId, $user['id'], $start->format('Y-m-d'), $end->format('Y-m-d'), $total);

        if ($rentalId === null) {
            json(['error' => 'Cette offre est en rupture de stock.'], 409);
        }

        Mailer::send($user['email'], $user['name'], 'Confirmation de votre location', 'rental', [
            'name' => $user['name'],
            'serverName' => $server['name'],
            'months' => $months,
            'startDate' => $start->format('d/m/Y'),
            'endDate' => $end->format('d/m/Y'),
            'total' => $total,
        ]);

        json([
            'rental' => [
                'id' => $rentalId,
                'end_date' => $end->format('Y-m-d'),
                'total_price' => $total,
            ],
            'redirect' => '/rentals',
        ], 201);
    }
}
