<?php
/**
 * Maakt een SQLite-testdatabase van het MySQL-schema en de seed.
 * Alleen voor automatische tests en snel lokaal bekijken zonder Docker.
 *
 * Gebruik: php src/tests/sqlite-setup.php /tmp/oudegracht.sqlite
 */
declare(strict_types=1);

$target = $argv[1] ?? sys_get_temp_dir() . '/oudegracht-test.sqlite';
@unlink($target);

$pdo = new PDO('sqlite:' . $target, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');

require __DIR__ . '/../app/Installer.php';
App\Installer::ensureInstalled($pdo, 'sqlite');

$count = $pdo->query('SELECT COUNT(*) FROM locations')->fetchColumn();
echo "SQLite-testdatabase klaar: $target ($count locaties)\n";
