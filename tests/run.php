<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

putenv('APP_ENV=test');

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/helpers.php';

Migrator::createDatabase();
Migrator::dropAll();
Migrator::migrate();
$pdo = Database::connection();

$log = sys_get_temp_dir() . '/spawnly-test-server.log';
$server = proc_open(
    [PHP_BINARY, '-S', TEST_HOST, '-t', ROOT_PATH . '/public'],
    [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes
);

for ($attempt = 0; (new Browser())->get('/')['status'] === 0; $attempt++) {
    if ($attempt === 50) {
        echo "Le serveur de test n'a pas démarré sur " . TEST_HOST . " (voir {$log}).", PHP_EOL;
        exit(1);
    }

    usleep(100_000);
}

$count = 0;
$failures = 0;

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    echo basename($file, '.php'), PHP_EOL;

    foreach (require $file as $name => $test) {
        $count++;

        // Tables vidées et démo rechargée avant chaque test : les tests ne dépendent pas les uns des autres.
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach (array_diff($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), ['migrations']) as $table) {
            $pdo->exec("TRUNCATE TABLE `{$table}`");
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        Migrator::seed();

        try {
            $test();
            echo "  [ok] {$name}", PHP_EOL;
        } catch (Throwable $exception) {
            $failures++;
            echo "  [KO] {$name}", PHP_EOL, '       ', $exception->getMessage(), ' (', failureLocation($exception), ')', PHP_EOL;
        }
    }
}

proc_terminate($server);
proc_close($server);

echo PHP_EOL, $failures === 0 ? "{$count} tests réussis." : "{$failures} test(s) en échec sur {$count}.", PHP_EOL;

exit($failures === 0 ? 0 : 1);
