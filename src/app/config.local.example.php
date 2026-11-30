<?php
/**
 * Voorbeeld voor een hostingserver zonder Docker.
 * Kopieer dit bestand naar config.local.php (in dezelfde map) en vul de
 * gegevens van de database van je hostingpartij in.
 */
return [
    'app' => [
        'env' => 'production',            // geen technische foutmeldingen tonen
    ],
    'db' => [
        'driver' => 'mysql',
        'host'   => 'localhost',          // staat in het controlepaneel van je hosting
        'port'   => '3306',
        'name'   => 'naam_van_je_database',
        'user'   => 'gebruikersnaam',
        'pass'   => 'wachtwoord',
    ],
];
