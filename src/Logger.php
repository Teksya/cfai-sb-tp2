<?php

declare(strict_types=1);

namespace App;

final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    // Comme PSR-3 : chaque {clé} du message est remplacée par la valeur du contexte.
    private static function write(string $level, string $message, array $context): void
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            $replacements["{{$key}}"] = (string) $value;
        }

        $folder = ROOT_PATH . '/logs';

        if (!is_dir($folder)) {
            mkdir($folder);
        }

        // Un fichier par jour ; les tests ont le leur pour ne pas mêler leurs traces à celles du site.
        $channel = getenv('APP_ENV') === 'test' ? 'test' : 'app';
        $line = '[' . date('Y-m-d H:i:s') . "] {$level} " . strtr($message, $replacements) . PHP_EOL;
        file_put_contents("{$folder}/{$channel}-" . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
