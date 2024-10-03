<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://hapifyme.com");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

require_once('../config.php');

header("Content-Type: text/html; charset=UTF-8");

function displayPage($status, $message) {
    $buttonText = ($status === 'success') ? 'Go to Login' : 'Go Back to Confirm Account';
    $buttonLink = ($status === 'success') ? '/login' : '/confirm_account.php';

    echo '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Email Confirmation</title>
        <link rel="stylesheet" href="/assets/css/confirm_style.css">
    </head>
    <body>
        <div class="wrapper">
            <div class="confirm_box">
                <div class="confirm_header">' . ($status === 'success' ? 'Success!' : 'Error!') . '</div>
                <p>' . $message . '</p>
                <a href="' . $buttonLink . '">
                    <input type="submit" value="' . $buttonText . '">
                </a>
            </div>
        </div>
    </body>
    </html>';
}

try {
    // Check if token is provided
    if (!isset($_GET['token'])) {
        displayPage('error', 'Confirmation token is required.');
        exit;
    }

    $token = $_GET['token'];

    // Check if the token exists in the database and get the associated user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE confirmation_token = ? AND confirmed = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        displayPage('error', 'Invalid or expired confirmation token.');
        exit;
    }

    // Update the user to mark them as confirmed and clear the token
    $stmt = $pdo->prepare("UPDATE users SET confirmed = 1, is_activated = 1, confirmation_token = NULL WHERE confirmation_token = ?");
    $stmt->execute([$token]);

    // Show success message
    displayPage('success', 'Email confirmed successfully. You can now log in.');
} catch (Exception $e) {
    displayPage('error', 'An error occurred while processing your request. Please try again later.');
}
