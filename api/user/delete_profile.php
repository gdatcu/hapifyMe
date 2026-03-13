<?php
// api/user/delete_profile.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * 1. LOADING DEPENDENCIES
 * Using absolute paths to ensure the server finds them correctly.
 */
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/api/config.php');
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php');
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/keys.php');

// Use the Firebase JWT namespace
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * 2. JWT KEY SETUP
 * We use $config['jwt_key'] to match your keys.php file.
 */
$jwt_secret_key = $config['jwt_key'] ?? null;

if (!$jwt_secret_key) {
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error: Secret keys missing.']);
    exit;
}

// Set CORS and Content-Type headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Restrict to DELETE method
if ($_SERVER['REQUEST_METHOD'] != 'DELETE') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed. Only DELETE is allowed."
    ]);
    exit;
}

// 3. AUTHENTICATION LOGIC
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authorization token is required.']);
    exit;
}

// Extract JWT token
$authHeader = $headers['Authorization'];
list($jwt) = sscanf($authHeader, 'Bearer %s');

if (empty($jwt)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token format.']);
    exit;
}

try {
    // Decode JWT token
    $decoded = JWT::decode($jwt, new Key($jwt_secret_key, 'HS256'));
    $userId = $decoded->user_id;
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired token: ' . $e->getMessage()]);
    exit;
}

// 4. DELETE LOGIC
// Delete user from the `users` table
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$userId]);

if ($stmt->rowCount() > 0) {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'User profile deleted successfully.']);
} else {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'User not found or already deleted.']);
}
