<?php
// api/config.php

// Database configuration (supports environment variables for Docker/local, with hosted server defaults)
$host    = getenv('DB_HOST') ?: 'localhost';
$port    = getenv('DB_PORT') ?: '3306';
$db      = getenv('DB_NAME') ?: 'gbrmlvka_testsocial';
$user    = getenv('DB_USER') ?: 'gbrmlvka_hapifymeadm';
$pass    = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) ? getenv('DB_PASS') : 'qazXSW@1393';
$charset = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    if (($host === 'localhost' || $host === '127.0.0.1') && $port === '3306') {
        try {
            $dsn = "mysql:host=$host;port=3307;dbname=$db;charset=$charset";
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e2) {
            try {
                $pdo = new PDO($dsn, 'root', '', $options);
            } catch (PDOException $e3) {
                error_log("Database connection error: " . $e->getMessage());
                if (!headers_sent()) {
                    header("Content-Type: application/json");
                    http_response_code(500);
                }
                echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
                exit;
            }
        }
    } else {
        error_log("Database connection error: " . $e->getMessage());
        if (!headers_sent()) {
            header("Content-Type: application/json");
            http_response_code(500);
        }
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }
}
?>
