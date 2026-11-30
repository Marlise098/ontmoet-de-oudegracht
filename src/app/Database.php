<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOStatement;

/**
 * Een gedeelde PDO-verbinding. Alle queries lopen via prepared statements.
 */
final class Database
{
    private static array $config = [];
    private static ?PDO $pdo = null;

    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$pdo = null;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $c = self::$config;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $driver = $c['driver'] ?? 'mysql';
        if ($driver === 'sqlite') {
            self::$pdo = new PDO('sqlite:' . $c['path'], null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $server = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $c['host'], $c['port']);
            try {
                self::$pdo = new PDO($server . ';dbname=' . $c['name'], $c['user'], $c['pass'], $options);
            } catch (\PDOException $e) {
                // 1049 = database bestaat nog niet: automatisch aanmaken (bijv. in XAMPP)
                if ((int) ($e->errorInfo[1] ?? 0) !== 1049 && !str_contains($e->getMessage(), '1049')) {
                    throw $e;
                }
                $pdo = new PDO($server, $c['user'], $c['pass'], $options);
                $name = str_replace('`', '', $c['name']);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `$name`");
                self::$pdo = $pdo;
            }
        }
        // Lege database? Dan tabellen en startinhoud automatisch klaarzetten.
        if (!empty($c['auto_install'])) {
            Installer::ensureInstalled(self::$pdo, $driver);
        }
        return self::$pdo;
    }

    /** Korte omschrijving van de verbinding (zonder wachtwoord), voor foutmeldingen. */
    public static function describe(): string
    {
        $c = self::$config;
        return ($c['driver'] ?? 'mysql') === 'sqlite'
            ? 'sqlite ' . ($c['path'] ?? '')
            : sprintf('mysql://%s@%s:%s/%s', $c['user'] ?? '', $c['host'] ?? '', $c['port'] ?? '', $c['name'] ?? '');
    }

    /** Voert een query uit met parameters en geeft het statement terug. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function lastId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /** Voert een functie uit binnen een transactie. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Huidige datum/tijd als string die in beide databases werkt. */
    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
