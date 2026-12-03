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
    private static string $driver = '';

    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$pdo = null;
    }

    /** Verbindt met MySQL/MariaDB; maakt de database aan als die nog niet bestaat. */
    private static function connectMysql(array $c, array $options): PDO
    {
        $server = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $c['host'], $c['port']);
        try {
            $options[PDO::ATTR_TIMEOUT] = 3; // niet lang wachten als MySQL er niet is
            return new PDO($server . ';dbname=' . $c['name'], $c['user'], $c['pass'], $options);
        } catch (\PDOException $e) {
            // 1049 = database bestaat nog niet: automatisch aanmaken (bijv. in XAMPP)
            if ((int) ($e->errorInfo[1] ?? 0) !== 1049 && !str_contains($e->getMessage(), '1049')) {
                throw $e;
            }
            $pdo = new PDO($server, $c['user'], $c['pass'], $options);
            $name = str_replace('`', '', $c['name']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");
            return $pdo;
        }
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

        $driver = $c['driver'] ?? 'auto';
        if ($driver === 'auto') {
            try {
                self::$pdo = self::connectMysql($c, $options);
                $driver = 'mysql';
            } catch (\PDOException $e) {
                // Geen MySQL bereikbaar, of geen eigen databasegegevens ingesteld (bijv. op een
                // hostingserver waar root niet mag inloggen)? Dan de ingebouwde database.
                $unreachable = (bool) preg_match('/\b(2002|2003|2005|2006)\b/', $e->getMessage() . ' ' . ($e->errorInfo[1] ?? ''));
                if ((!$unreachable && !empty($c['explicit'])) || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                    throw $e;
                }
                $driver = 'sqlite';
            }
        } elseif ($driver === 'mysql') {
            self::$pdo = self::connectMysql($c, $options);
        }
        if ($driver === 'sqlite') {
            $dir = dirname($c['path']);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            self::$pdo = new PDO('sqlite:' . $c['path'], null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        }
        self::$driver = $driver;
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
        return (self::$driver ?: ($c['driver'] ?? 'mysql')) === 'sqlite'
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
