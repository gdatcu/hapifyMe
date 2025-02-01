<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://test.hapifyme.com"); // Replace with your actual domain
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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

// Proceed with the password reset logic
if (isset($_POST['email'])) {
    $email = $_POST['email'];
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User with this email does not exist.']);
        exit;
    }

    // Generate a reset token and expiry time (valid for 1 hour)
    $resetToken = bin2hex(random_bytes(32));
    $resetExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Update the user with the reset token and expiry
    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
    $stmt->execute([$resetToken, $resetExpiry, $user['id']]);

    // Return the reset token (for manual distribution)
    echo json_encode([
        'status' => 'success',
        'message' => 'Password reset token generated successfully.',
        'reset_token' => $resetToken,
        'reset_token_expiry' => $resetExpiry,
        'user_affected' => $user['username']
    ]);
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Email is required.']);
}
?>
