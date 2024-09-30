<?php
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

// Deactivate (revoke) the API key
$stmt = $pdo->prepare("UPDATE api_keys SET is_active = 0 WHERE api_key = ?");
if ($stmt->execute([$apiKey])) {
    echo json_encode(['status' => 'success', 'message' => 'API key has been successfully revoked.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to revoke API key.']);
}
?>
