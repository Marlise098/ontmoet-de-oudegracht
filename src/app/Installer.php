<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Zet de database automatisch klaar als hij nog leeg is.
 * Zo werkt de website ook in XAMPP/Herd zonder handmatig SQL te importeren.
 */
final class Installer
{
    /** Is de database nog leeg? Dan schema en startinhoud inladen. */
    public static function ensureInstalled(PDO $pdo, string $driver): void
    {
        try {
            $pdo->query('SELECT 1 FROM locations LIMIT 1');
            return; // al geïnstalleerd
        } catch (\PDOException) {
            // tabel bestaat nog niet: installeren
        }

        $dir = __DIR__ . '/../database';
        foreach (['01_schema.sql', '02_seed.sql'] as $file) {
            $sql = (string) file_get_contents("$dir/$file");
            if ($driver === 'sqlite') {
                $sql = self::toSqlite($sql);
            }
            foreach (self::statements($sql) as $statement) {
                $pdo->exec($statement);
            }
        }
        error_log('[oudegracht] Database automatisch aangemaakt en gevuld.');
    }

    /** Splitst een SQL-bestand in losse statements (puntkomma aan het eind van een regel). */
    public static function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
    }

    /** Zet MySQL-schema om naar SQLite (voor tests en snel lokaal bekijken). */
    public static function toSqlite(string $sql): string
    {
        $sql = preg_replace('/^\s*SET NAMES .*?;\s*$/mi', '', $sql);
        $sql = preg_replace('/\)\s*ENGINE=.*?;/s', ');', $sql);
        $sql = preg_replace('/INT\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT/', 'INTEGER', $sql);
        $sql = preg_replace('/,\s*PRIMARY KEY \(id\)/', '', $sql);
        $sql = preg_replace('/\bid\s+INTEGER\b/', 'id INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/INT\s+UNSIGNED/', 'INTEGER', $sql);
        $sql = preg_replace('/,\s*UNIQUE KEY \w+ \((\w+)\)/', ', UNIQUE ($1)', $sql);
        $sql = preg_replace('/,\s*KEY \w+ \([^)]*\)/', '', $sql);
        $sql = preg_replace('/CONSTRAINT \w+ FOREIGN KEY/', 'FOREIGN KEY', $sql);
        return str_replace('\\n', "\n", $sql); // MySQL leest \n in tekst als regelafbreking, SQLite niet
    }
}
