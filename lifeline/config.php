<?php
// Database connection settings.
// Real credentials live in config.local.php (kept out of GitHub via .gitignore).
// To run this project yourself, copy config.local.example.php to config.local.php
// and fill in your own MySQL details. Without it, XAMPP defaults are used.

date_default_timezone_set('Africa/Nairobi');

if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
} else {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'lifeline_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

function get_db(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}
