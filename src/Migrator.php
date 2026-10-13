<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Migrator
{
    private const FOLDER = ROOT_PATH . '/database/migrations';

    public static function createDatabase(): void
    {
        $db = config()['db'];

        // Un nom de base ne peut pas être un paramètre de requête préparée : seuls lettres, chiffres et _ sont acceptés.
        if (preg_match('/^\w+$/', $db['name']) !== 1) {
            throw new RuntimeException("Nom de base invalide : {$db['name']}");
        }

        $server = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    // Applique, dans l'ordre des fichiers, les migrations pas encore passées ; renvoie leurs noms.
    public static function migrate(): array
    {
        $pdo = self::connection();
        $applied = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $names = [];

        foreach (glob(self::FOLDER . '/*.sql') as $file) {
            $name = basename($file, '.sql');

            if (in_array($name, $applied, true)) {
                continue;
            }

            self::run(self::section($file, 'up'));
            $pdo->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
            $names[] = $name;
        }

        return $names;
    }

    // Annule la dernière migration appliquée ; renvoie son nom, ou null s'il n'y en a plus.
    public static function rollback(): ?string
    {
        $pdo = self::connection();
        $name = $pdo->query('SELECT name FROM migrations ORDER BY name DESC LIMIT 1')->fetchColumn();

        if ($name === false) {
            return null;
        }

        self::run(self::section(self::FOLDER . "/{$name}.sql", 'down'));
        $pdo->prepare('DELETE FROM migrations WHERE name = ?')->execute([$name]);

        return $name;
    }

    public static function seed(): void
    {
        self::run(file_get_contents(ROOT_PATH . '/database/seed.sql'));
    }

    // Supprime toutes les tables : réservé au poste de développement et aux tests.
    public static function dropAll(): void
    {
        $pdo = Database::connection();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        // Les noms viennent de MySQL lui-même (SHOW TABLES), pas d'une saisie.
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $pdo->exec("DROP TABLE `{$table}`");
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    private static function connection(): PDO
    {
        $pdo = Database::connection();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            name VARCHAR(190) PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE = InnoDB');

        return $pdo;
    }

    private static function section(string $file, string $direction): string
    {
        $sections = explode('-- migrate:down', file_get_contents($file));

        if (count($sections) !== 2) {
            throw new RuntimeException(basename($file) . ' doit contenir une seule ligne « -- migrate:down ».');
        }

        return $direction === 'up' ? $sections[0] : $sections[1];
    }

    private static function run(string $sql): void
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);

        foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $statement) {
            Database::connection()->exec($statement);
        }
    }
}
