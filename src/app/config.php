<?php
/**
 * Configuratie. Waarden komen uit omgevingsvariabelen (zie compose.yaml),
 * met verstandige standaardwaarden voor de Docker-opzet.
 */
declare(strict_types=1);

$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

$config = [
    'app' => [
        'env'      => $env('APP_ENV', 'production'),   // 'development' toont foutmeldingen
        'timezone' => 'Europe/Amsterdam',
    ],
    'db' => [
        // 'auto'  = MySQL proberen; is die niet bereikbaar, dan de ingebouwde SQLite-database
        // 'mysql' = altijd MySQL/MariaDB   'sqlite' = altijd SQLite
        'driver'   => $env('DB_DRIVER', 'auto'),
        'host'     => $env('DB_HOST', 'localhost'),     // Docker zet hier 'db'; XAMPP/Herd: localhost
        'port'     => $env('DB_PORT', '3306'),
        'name'     => $env('DB_NAME', 'ontmoet'),
        'user'     => $env('DB_USER', 'root'),
        'pass'     => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',  // XAMPP: leeg wachtwoord
        'path'     => $env('DB_PATH', __DIR__ . '/../data/oudegracht.sqlite'), // ingebouwde database
        'auto_install' => $env('DB_AUTO_INSTALL', '1') === '1', // lege database automatisch vullen
        // Zijn er geen eigen databasegegevens ingesteld? Dan mag de app terugvallen op SQLite.
        'explicit' => getenv('DB_HOST') !== false,
    ],
    'uploads' => [
        'dir'       => __DIR__ . '/../public/uploads',
        'url'       => 'uploads',
        'max_bytes' => 8 * 1024 * 1024,                 // 8 MB per afbeelding
        'mime'      => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],
    ],
    'security' => [
        'max_login_attempts' => 5,      // pogingen ...
        'lockout_minutes'    => 10,     // ... binnen zoveel minuten
        'session_name'       => 'oudegracht_cms',
    ],
];

// Op een gewone hostingserver (zonder Docker) zet je de databasegegevens in
// app/config.local.php. Zie config.local.example.php. Dit bestand staat niet in git.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $localConfig = require $local;
    $config = array_replace_recursive($config, $localConfig);
    if (isset($localConfig['db'])) {
        $config['db']['explicit'] = true;
    }
}

return $config;
