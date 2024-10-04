<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://hapifyme.com");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

require_once('../config.php'); // Include your DB connection config

header("Content-Type: application/json; charset=UTF-8");

try {
    // Check if token is provided
    if (!isset($_GET['token']) || empty($_GET['token'])) {
        echo json_encode([
            "status" => "error",
            "message" => "Confirmation token is required."
        ]);
        exit;
    }

    $token = $_GET['token'];

    // Check if the token exists in the database and get the associated user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE confirmation_token = ? AND confirmed = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid or expired confirmation token."
        ]);
        exit;
    }

    // Update the user to mark them as confirmed and clear the token
    $stmt = $pdo->prepare("UPDATE users SET confirmed = 1, is_activated = 1, confirmation_token = NULL WHERE confirmation_token = ?");
    $stmt->execute([$token]);

    // Return success message
    echo json_encode([
        "status" => "success",
        "message" => "Email confirmed successfully. You can now log in."
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "An error occurred while processing your request. Please try again later."
    ]);
    exit;
}
