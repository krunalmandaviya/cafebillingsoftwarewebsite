<?php
// config/db.php — Database connection using PDO
// Include this from api.php or any backend file.

declare(strict_types=1);

$DB_HOST    = 'localhost:3307';
$DB_NAME    = 'cafe_pos';
$DB_USER    = 'root';
$DB_PASS    = '';
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=$DB_CHARSET";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Don't expose details in production
    http_response_code(500);
    die('Database connection failed: ' . $e->getMessage());
}