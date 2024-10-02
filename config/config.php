<?php
ob_start(); // Turns on output buffering

// Only start session if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timezone = date_default_timezone_set("Europe/Bucharest");

// Database connection using PDO
try {
    $pdo = new PDO("mysql:host=localhost;dbname=ggehgokt_testsocial", "ggehgokt_adm", "qazXSW@1393");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Set error mode to exception
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
