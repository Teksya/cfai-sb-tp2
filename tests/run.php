<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

putenv('APP_ENV=test');

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/helpers.php';

const COVERAGE_THRESHOLD = 60;

$coverage = in_array('--coverage', $argv, true);
$serverCommand = [PHP_BINARY, '-S', TEST_HOST, '-t', ROOT_PATH . '/public'];

if ($coverage) {
    if (!str_contains((string) ini_get('xdebug.mode'), 'coverage')) {
        echo 'La couverture demande Xdebug en mode coverage : php -d xdebug.mode=coverage tests/run.php --coverage', PHP_EOL;
        exit(1);
    }

    $coverageDir = sys_get_temp_dir() . '/spawnly-coverage';
    array_map('unlink', glob("{$coverageDir}/*.json") ?: []);
    is_dir($coverageDir) || mkdir($coverageDir);
    putenv("COVERAGE_DIR={$coverageDir}");
    array_push($serverCommand, '-d', 'xdebug.mode=coverage', '-d', 'auto_prepend_file=' . __DIR__ . '/coverage-request.php');
    xdebug_start_code_coverage(XDEBUG_CC_UNUSED | XDEBUG_CC_DEAD_CODE);
}

Migrator::createDatabase();
Migrator::dropAll();
Migrator::migrate();
$pdo = Database::connection();

$log = sys_get_temp_dir() . '/spawnly-test-server.log';
$server = proc_open($serverCommand, [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes);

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

if ($coverage) {
    // Une ligne compte comme couverte si un test ou une requête l'a exécutée (1) ; -1 = jamais exécutée.
    $lines = [];
    $root = str_replace('\\', '/', ROOT_PATH);

    foreach ([xdebug_get_code_coverage(), ...array_map(fn ($file) => json_decode(file_get_contents($file), true), glob("{$coverageDir}/*.json"))] as $run) {
        foreach ($run as $path => $fileLines) {
            $path = str_replace('\\', '/', $path);

            if (!str_starts_with($path, "{$root}/src/")) {
                continue;
            }

            foreach ($fileLines as $line => $state) {
                if ($state !== -2) {
                    $lines[$path][$line] = max($lines[$path][$line] ?? -1, $state);
                }
            }
        }
    }

    ksort($lines);
    $covered = 0;
    $total = 0;
    echo PHP_EOL, 'Couverture de src/ par fichier :', PHP_EOL;

    foreach ($lines as $path => $fileLines) {
        $fileCovered = count(array_filter($fileLines, fn ($state) => $state === 1));
        $covered += $fileCovered;
        $total += count($fileLines);
        printf('  %5.1f %%  %s%s', 100 * $fileCovered / count($fileLines), substr($path, strlen($root) + 1), PHP_EOL);
    }

    $percent = 100 * $covered / $total;
    printf('%sTotal : %.1f %% (%d / %d lignes), seuil %d %%.%s', PHP_EOL, $percent, $covered, $total, COVERAGE_THRESHOLD, PHP_EOL);
    $failures += $percent < COVERAGE_THRESHOLD ? 1 : 0;
}

exit($failures === 0 ? 0 : 1);
