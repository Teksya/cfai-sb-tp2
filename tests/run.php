<?php

declare(strict_types=1);

putenv('APP_ENV=test');

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/helpers.php';

$db = config()['db'];
$admin = new PDO(
    "mysql:host={$db['host']};port={$db['port']};charset=utf8mb4",
    $db['user'],
    $db['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$schema = str_replace('game_hosting', $db['name'], file_get_contents(ROOT_PATH . '/database/schema.sql'));
$statements = array_filter(array_map('trim', preg_split('/;\s*$/m', $schema)));

$log = sys_get_temp_dir() . '/spawnly-test-server.log';
$server = proc_open(
    [PHP_BINARY, '-S', TEST_HOST, '-t', ROOT_PATH . '/public'],
    [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes
);

for ($attempt = 0; (new Browser())->get('/')['status'] === 0; $attempt++) {
    if ($attempt === 50) {
        exit("Le serveur de test n'a pas démarré sur " . TEST_HOST . " (voir {$log}).\n");
    }

    usleep(100_000);
}

$count = 0;
$failures = 0;

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    echo basename($file, '.php'), PHP_EOL;

    foreach (require $file as $name => $test) {
        $count++;

        foreach ($statements as $statement) {
            $admin->exec($statement);
        }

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
