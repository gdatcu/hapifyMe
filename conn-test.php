<?php
$servername = "188.241.222.114";
$username = "ggehgokt_adm";
$password = "1393";
$dbname = "ggehgokt_testsocial";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Connected successfully";
?>
