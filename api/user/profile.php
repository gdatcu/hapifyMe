<?php
session_start();
include_once '../config/config.php'; // Database connection

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        http_response_code(401);
        exit();
    }

    $userId = $_SESSION['user_id']; // Assuming the user ID is stored in session

    // Prepare the SQL statement to fetch user data
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, username, email, profile_pic FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user) {
        echo json_encode(['status' => 'success', 'user' => $user]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        http_response_code(404);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    http_response_code(405);
}
?>
