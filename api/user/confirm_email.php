<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
// header("Access-Control-Allow-Origin: *");
// header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
// header("Access-Control-Allow-Headers: Authorization, Content-Type");

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Max-Age: 86400"); // Cache preflight request for 1 day

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once('../config.php');

header("Content-Type: application/json; charset=UTF-8");

try {
    if (!isset($_GET['token']) || empty($_GET['token'])) {
        echo json_encode([
            "status" => "error",
            "message" => "Confirmation token is required."
        ]);
        exit;
    }

    $token = $_GET['token'];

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

    $stmt = $pdo->prepare("UPDATE users SET confirmed = 1, is_activated = 1, confirmation_token = NULL WHERE confirmation_token = ?");
    $stmt->execute([$token]);

    echo json_encode([
        "status" => "success",
        "message" => "Email confirmed successfully. You can now log in."
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "An error occurred while processing your request. Please try again later."
    ]);
}
