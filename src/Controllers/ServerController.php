<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Server;

final class ServerController
{
    public function index(): void
    {
        json(['servers' => Server::all()]);
    }

    public function show(string $id): void
    {
        $server = Server::find((int) $id);

        if ($server === null) {
            json(['error' => 'Serveur introuvable.'], 404);
        }

        json(['server' => $server]);
    }
}
