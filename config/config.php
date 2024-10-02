<?php
ob_start(); // Turns on output buffering

// Only start session if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timezone = date_default_timezone_set("Europe/Bucharest");

// Database connection using MySQLi
$servername = "localhost";
$username = "ggehgokt_adm";
$password = "qazXSW@1393";
$dbname = "ggehgokt_testsocial";

// Create connection
$con = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
?>
