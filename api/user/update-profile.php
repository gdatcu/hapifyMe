<?php
session_start();
include_once '../config.php'; // Database connection

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        http_response_code(401);
        exit();
    }

    // Get the user ID from the session
    $userId = $_SESSION['user_id'];

    // Parse the incoming JSON request
    $inputData = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (!isset($inputData['first_name']) || !isset($inputData['last_name']) || !isset($inputData['email']) || !isset($inputData['username'])) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        http_response_code(400);
        exit();
    }

    // Prepare SQL statement to update user data
    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, username = ? WHERE id = ?");
    $updated = $stmt->execute([
        $inputData['first_name'], 
        $inputData['last_name'], 
        $inputData['email'], 
        $inputData['username'], 
        $userId
    ]);

    if ($updated) {
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update profile']);
        http_response_code(500);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    http_response_code(405);
}
?>
