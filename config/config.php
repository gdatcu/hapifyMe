<?php
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php'); // Adjust path if necessary


// $dotenv = Dotenv\Dotenv::createImmutable(__DIR__); // Use the directory where your .env file is located
// $dotenv->load(); // Loads .env variables into PHP environment

ob_start(); // Turns on output buffering

// Only start session if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timezone = date_default_timezone_set("Europe/Bucharest");

// Database connection using MySQLi
$servername = "localhost";
$username = "gbrmlvka_hapifymeadm";
$password = "qazXSW@1393";
$dbname = "gbrmlvka_testsocial";

// Create connection
$con = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
?>
