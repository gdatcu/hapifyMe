<?php
// config.php

$con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_social");

// For local setup
$host = 'localhost';
$db   = 'social';
$user = 'root';
$pass = 'qazXSW@13';
$charset = 'utf8mb4';

// // For hosted app (prod)
// $host = 'localhost';
// $db   = 'ggehgokt_social';
// $user = 'ggehgokt_adm';
// $pass = 'qazXSW@1393';
// $charset = 'utf8mb4';

// // For hosted app (demo)
// $host = 'localhost';
// $db   = 'ggehgokt_demosocial';
// $user = 'ggehgokt_adm';
// $pass = 'qazXSW@1393';
// $charset = 'utf8mb4';

// // For hosted app (itf)
// $host = 'localhost';
// $db   = 'ggehgokt_itfsocial';
// $user = 'ggehgokt_adm';
// $pass = 'qazXSW@1393';
// $charset = 'utf8mb4';

// // For hosted app (test)
// $host = 'localhost';
// $db   = 'ggehgokt_testsocial';
// $user = 'ggehgokt_adm';
// $pass = 'qazXSW@1393';
// $charset = 'utf8mb4';


$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    throw new PDOException($e->getMessage(), (int)$e->getCode());
}
?>
