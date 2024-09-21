<?php
ob_start(); //Turns on output buffering
session_start();

$timezone = date_default_timezone_set("Europe/Bucharest");

$con = mysqli_connect("localhost", "ggehgokt_adm", "qazXSW@1393", "ggehgokt_demosocial");
#####//// $con = mysqli_connect("localhost", "root", "qazXSW@13", "social");

if(mysqli_connect_errno()) {
    echo "Failed to connect: " . mysqli_connect_errno();
}
?>
