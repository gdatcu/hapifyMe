<?php
// api/auth/reset_password.php

error_reporting(E_ALL);
ini_set('display_errors', 0); // Turn off display errors in production to avoid invalid JSON output

// 1. Set Headers
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// 2. Handle Preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once('../config.php');

// 3. Authorization Check
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
// Clean "Bearer " if present, otherwise take the whole string
$apiKey = str_replace('Bearer ', '', $authHeader);

if (!$apiKey) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

// 4. Validate API Key
try {
    $stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
    $stmt->execute([$apiKey]);
    $client = $stmt->fetch();

    if (!$client) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
        exit;
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error during auth check.']);
    exit;
}

// ---------------------------------------------------------
// 5. NEW: Handle JSON Request Body
// ---------------------------------------------------------

// Read the raw body
$jsonContent = file_get_contents('php://input');

// Decode JSON into an associative array
$input = json_decode($jsonContent, true);

// Check if JSON is valid
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON format.']);
    exit;
}

// Check for required fields in the JSON array (NOT $_POST)
if (!isset($input['token']) || !isset($input['new_password'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Token and new password are required.']);
    exit;
}

// Assign variables from the decoded JSON
$token = $input['token'];
$newPassword = $input['new_password'];

// ---------------------------------------------------------
// End JSON Handling
// ---------------------------------------------------------

// 6. Password Complexity Validation
function isValidPassword($password) {
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) return false;
    return true;
}

if (!isValidPassword($newPassword)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Password must be at least 8 characters long and include uppercase, lowercase, numbers, and special characters.'
    ]);
    exit;
}

// 7. Process Password Reset
try {
    // Hash the new password
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

    // Verify Token Validity
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(400); // Changed to 400 (Bad Request) instead of 200 OK with error
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired reset token.']);
        exit;
    }

    // Update User
    $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
    $stmt->execute([$hashedPassword, $user['id']]);

    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database update failed.']);
    error_log($e->getMessage()); // Log actual error to server logs, not user
}
?>
