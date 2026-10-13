<?php

declare(strict_types=1);

use App\Migrator;

require __DIR__ . '/../src/bootstrap.php';

$command = $argv[1] ?? 'up';
$database = config()['db']['name'];

if (!in_array($command, ['up', 'rollback', 'seed', 'fresh'], true)) {
    echo "Usage : migrate [up|rollback|seed|fresh]\n"
        . "  up        applique les migrations en attente (par défaut)\n"
        . "  rollback  annule la dernière migration\n"
        . "  seed      ajoute les offres de démonstration\n"
        . "  fresh     SUPPRIME toutes les tables, puis migre et ajoute la démo\n";
    exit(1);
}

Migrator::createDatabase();

if ($command === 'fresh') {
    Migrator::dropAll();
    echo "Tables de {$database} supprimées.", PHP_EOL;
}

if ($command === 'up' || $command === 'fresh') {
    $names = Migrator::migrate();
    echo $names === [] ? 'Aucune migration en attente.' : 'Migrations appliquées : ' . implode(', ', $names), PHP_EOL;
}

if ($command === 'rollback') {
    echo 'Migration annulée : ', Migrator::rollback() ?? 'aucune', PHP_EOL;
}

if ($command === 'seed' || $command === 'fresh') {
    Migrator::seed();
    echo 'Offres de démonstration ajoutées.', PHP_EOL;
}
