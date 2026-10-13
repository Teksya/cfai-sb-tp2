<?php

declare(strict_types=1);

use App\Database;
use App\Logger;

// Simule une panne de base de données en cachant la table des serveurs le temps d'une requête.
function withoutServersTable(callable $request): array
{
    Database::connection()->exec('RENAME TABLE servers TO servers_hidden');

    try {
        return $request();
    } finally {
        Database::connection()->exec('RENAME TABLE servers_hidden TO servers');
    }
}

function todayLog(): string
{
    return (string) file_get_contents(ROOT_PATH . '/logs/test-' . date('Y-m-d') . '.log');
}

return [
    "une erreur affiche une page 500 générique et détaille l'erreur dans le journal" => function () {
        $response = withoutServersTable(fn () => (new Browser())->get('/servers'));

        assertSame(500, $response['status']);
        assertTrue(str_contains($response['body'], 'Une erreur est survenue'), 'Page 500 attendue.');
        assertTrue(!str_contains($response['body'], 'SQLSTATE') && !str_contains($response['body'], "doesn't exist"), "La page ne doit rien révéler de l'erreur.");
        assertTrue(str_contains(todayLog(), "1146 La table 'game_hosting_test.servers'") || str_contains(todayLog(), "1146 Table 'game_hosting_test.servers'"), "L'erreur doit être journalisée.");
    },

    "une erreur dans l'API renvoie un JSON 500 générique" => function () {
        $response = withoutServersTable(fn () => (new Browser())->get('/api/servers'));

        assertSame(500, $response['status']);
        assertSame(['error' => 'Une erreur interne est survenue. Réessayez dans quelques instants.'], $response['json']);
    },

    'le journal remplace les {clés} du message par le contexte' => function () {
        $marker = 'repère-' . random_int(1, PHP_INT_MAX);
        Logger::info('Test du journal : {marker}', ['marker' => $marker]);

        assertTrue(str_contains(todayLog(), "INFO Test du journal : {$marker}"), 'Ligne de journal attendue.');
    },
];
