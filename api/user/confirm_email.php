<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../config.php');

header("Content-Type: application/json");

// Check if token is provided
if (!isset($_GET['token'])) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'status' => 'error',
        'message' => 'Confirmation token is required.'
    ]);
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
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired confirmation token.'
    ]);
    exit;
}

// Update the user to mark them as confirmed
$stmt = $pdo->prepare("UPDATE users SET confirmed = 1, is_activated = 1 WHERE confirmation_token = ?");
$stmt->execute([$token]);

// Clear the token to prevent reuse
$stmt = $pdo->prepare("UPDATE users SET confirmation_token = NULL WHERE confirmation_token = ?");
$stmt->execute([$token]);

// Return success response
http_response_code(200); // OK
echo json_encode([
    'status' => 'success',
    'message' => 'Email confirmed successfully. You can now log in.'
]);
?>
