<?php
ob_start(); //Turns on output buffering
session_start();

$timezone = date_default_timezone_set("Europe/Bucharest");

// // prod setup
// $con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_social");

// // demo setup
// $con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_demosocial");

// // ift setup
// $con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_itfsocial");

// // test setup
// $con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_testsocial");

// local setup
$con = mysqli_connect("localhost", "root", "qazXSW@13", "social");

if(mysqli_connect_errno()) {
    echo "Failed to connect: " . mysqli_connect_errno();
}
?>
