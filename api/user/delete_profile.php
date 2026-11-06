<?php
// api/user/delete_profile.php

error_reporting(E_ALL);
ini_set('display_errors', 0);

// 1. Load database configuration
require_once __DIR__ . '/../config.php';

// 2. Load JWT configuration and autoloader
$jwt_config = require_once __DIR__ . '/../jwt.php';
$jwt_secret_key = $jwt_secret_key ?? $jwt_config['jwt_key'] ?? ($config['jwt_key'] ?? null);

// Use the Firebase JWT namespace
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

if (!$jwt_secret_key) {
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error: Secret keys missing.']);
    exit;
}

// Set CORS and Content-Type headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Restrict to DELETE method
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed. Only DELETE is allowed."
    ]);
    exit;
}

// 3. AUTHENTICATION LOGIC (supports both apache getallheaders and FastCGI/Nginx $_SERVER)
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
if (!$authHeader && function_exists('getallheaders')) {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
}

if (!$authHeader) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authorization token is required.']);
    exit;
}

// Extract JWT token
$jwt = null;
if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
    $jwt = $matches[1];
}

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
