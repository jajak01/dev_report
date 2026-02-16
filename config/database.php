<?php
// ==========================
// HARD DEBUG MODE
// ==========================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==========================
// Database Configuration
// ==========================
$DB_HOST = '127.0.0.1';   // IMPORTANT: not localhost
$DB_PORT = '5432';
$DB_NAME = 'postgres';
$DB_USER = 'postgres';
$DB_PASS = 's4r4b4';

try {
    $dsn = "pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME";

    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    echo "✅ PostgreSQL connected successfully<br>";

    // PROVE IT WORKS
    $stmt = $pdo->query("SELECT current_database(), current_user");
    $info = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "<pre>";
    print_r($info);
    echo "</pre>";

} catch (PDOException $e) {
    echo "<pre style='color:red'>";
    echo "❌ CONNECTION FAILED\n\n";
    echo $e->getMessage();
    echo "</pre>";
}
