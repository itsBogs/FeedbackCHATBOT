<?php
// test_db.php - quick DB connection tester
$host = 'sql301.ezyro.com';        // from your phpMyAdmin screenshot
$db   = 'ezyro_40624887_customer_feedback_system';
$user = 'ezyro_40624887';
$pass = '0b3cf681';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo 'DB connection OK';
} catch (PDOException $e) {
    echo 'DB connection failed: ' . htmlspecialchars($e->getMessage());
}
