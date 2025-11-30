<?php
// api/auth/forgot_password.php (or similar)

error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display_errors to prevent breaking JSON output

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

// Check for required 'email' field
if (!isset($input['email']) || empty($input['email'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Email is required.']);
    exit;
}

$email = $input['email'];

// ---------------------------------------------------------
// End JSON Handling
// ---------------------------------------------------------

try {
    // Check if user exists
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
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'message' => 'Password reset token generated successfully.',
        'reset_token' => $resetToken,
        'reset_token_expiry' => $resetExpiry,
        'user_affected' => $user['username']
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
    error_log($e->getMessage());
}
?>
