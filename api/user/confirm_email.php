<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../config.php');

header("Content-Type: application/json");

// Check if token is provided
if (!isset($_GET['token'])) {
    http_response_code(400); // Bad Request
    displayPage('error', 'Confirmation token is required.');
    exit;
}

$token = $_GET['token'];

// Check if the token exists in the database and get the associated user
$stmt = $pdo->prepare("SELECT * FROM users WHERE confirmation_token = ? AND confirmed = 0");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    // If no user is found or already confirmed
    http_response_code(400); // Bad Request
    displayPage('error', 'Invalid or expired confirmation token.');
    exit;
}

// Update the user to mark them as confirmed and clear the token
$stmt = $pdo->prepare("UPDATE users SET confirmed = 1, is_activated = 1, confirmation_token = NULL WHERE confirmation_token = ?");
$stmt->execute([$token]);

// Display success message
http_response_code(200); // OK
displayPage('success', 'Email confirmed successfully. You can now log in.');

function displayPage($status, $message) {
    echo '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Email Confirmation</title>
        <link rel="stylesheet" href="../../assets/css/confirm_style.css">
        <link rel="stylesheet" href="../../assets/register_style.css">
        <style>
            @font-face {
                font-family: "Bellota-LightItalic";
                src: url("../fonts/Bellota-LightItalic.otf");
            }
            @font-face {
                font-family: "Bellota-BoldItalic";
                src: url("../fonts/Bellota-BoldItalic.otf");
            }
        </style>
    </head>
    <body>
        <div class="wrapper">
            <div class="confirm_box">
                <div class="confirm_header">' . ($status === 'success' ? 'Success!' : 'Error!') . '</div>
                <p>' . $message . '</p>
                <a class="button" href="/login">Go to Login</a>
            </div>
        </div>
    </body>
    </html>';
}
