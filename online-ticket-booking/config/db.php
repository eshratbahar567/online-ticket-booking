<?php
// Start session once across the entire application
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-detect base URL so links work in both XAMPP (/online-ticket-booking) and php -S (/)
$projectDir = '/' . basename(dirname(__DIR__));
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$pos = strpos($scriptName, $projectDir . '/');
define('BASE_URL', $pos !== false ? substr($scriptName, 0, $pos + strlen($projectDir)) : '');

// MySQL connection settings (XAMPP default: user 'root', empty password)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ticket_booking');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Make sure MySQL is running and database/schema.sql is imported.');
}
