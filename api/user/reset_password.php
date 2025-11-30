<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Important: Set output Content-Type to json
header("Content-Type: application/json");

// Set CORS headers
header("Access-Control-Allow-Origin: *"); // Replace with your actual domain
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// Handle preflight request for OPTIONS method
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit; // Stop processing for preflight requests
}

require_once('../config.php');

header("Content-Type: application/json");

// Check for API key in headers
$apiKey = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!$apiKey) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

// Validate the API key
$stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
$stmt->execute([$apiKey]);
$client = $stmt->fetch();

if (!$client) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
    exit;
}

// Validate input
if (!isset($_POST['token']) || !isset($_POST['new_password'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['status' => 'error', 'message' => 'Token and new password are required.']);
    exit;
}

$token = $_POST['token'];
$newPassword = $_POST['new_password'];

// Function to validate the password
function isValidPassword($password) {
    if (strlen($password) < 8) return false; // Minimum length
    if (!preg_match('/[A-Z]/', $password)) return false; // At least one uppercase letter
    if (!preg_match('/[a-z]/', $password)) return false; // At least one lowercase letter
    if (!preg_match('/[0-9]/', $password)) return false; // At least one number
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) return false; // At least one special character
    return true;
}

// Validate the new password
if (!isValidPassword($newPassword)) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.'
    ]);
    exit;
}

// Hash the new password using bcrypt
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

// Check if token is valid and not expired
$stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired reset token.']);
    exit;
}

// Update the password and clear the reset token and expiry
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
$stmt->execute([$hashedPassword, $user['id']]);

echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
?>
