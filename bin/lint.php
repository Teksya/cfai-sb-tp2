<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$count = 0;
$failures = 0;

foreach (['bin', 'config', 'public', 'routes', 'src', 'tests', 'views'] as $folder) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $count++;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            $failures++;
            echo implode(PHP_EOL, $output), PHP_EOL;
        }

        $output = [];
    }
}

echo $failures === 0 ? "{$count} fichiers PHP sans erreur de syntaxe." : "{$failures} fichier(s) en erreur sur {$count}.", PHP_EOL;

exit($failures === 0 ? 0 : 1);
