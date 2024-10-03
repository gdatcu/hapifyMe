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
        <style>
            @font-face {
                font-family: "Bellota-LightItalic";
                src: url("../fonts/Bellota-LightItalic.otf");
            }
            @font-face {
                font-family: "Bellota-BoldItalic";
                src: url("../fonts/Bellota-BoldItalic.otf");
            }
            body {
                font-family: "Bellota-LightItalic", sans-serif;
                background-color: #f4f4f4;
                margin: 0;
                padding: 0;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                background-image: url("../images/backgrounds/desktop.jpg");
                background-size: cover;
            }
            .confirm_box {
                background-color: #ffffff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
                text-align: center;
                max-width: 500px;
                width: 100%;
                opacity: 0.98;
            }
            .confirm_header {
                font-size: 24px;
                color: #3498db;
                margin-bottom: 20px;
            }
            .confirm_box p {
                font-size: 18px;
                color: #333;
            }
            .button {
                display: inline-block;
                padding: 10px 20px;
                background-color: #3498db;
                color: #fff;
                text-decoration: none;
                border-radius: 5px;
                margin-top: 20px;
                transition: background-color 0.3s;
            }
            .button:hover {
                background-color: #2980b9;
            }
        </style>
    </head>
    <body>
        <div class="confirm_box">
            <div class="confirm_header">' . ($status === 'success' ? 'Success!' : 'Error!') . '</div>
            <p>' . $message . '</p>
            <a class="button" href="/login">Go to Login</a>
        </div>
    </body>
    </html>';
}
