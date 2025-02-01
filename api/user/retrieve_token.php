<?php
// Include your database configuration
require_once '../config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://test.hapifyme.com");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// API key validation
$provided_api_key = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$valid_api_key = '16751b74d1e933e2b403d6273c88ce97550724ae542ffa53e8ea629e23dc0dce'; // Replace with your actual API key

if ($provided_api_key !== $valid_api_key) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid API key."
    ]);
    exit;
}

// Ensure that the request method is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed."
    ]);
    exit;
}

// Retrieve the username or email from the query parameters
$username_or_email = $_GET['username_or_email'] ?? '';

if (empty($username_or_email)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Username or Email is required."
    ]);
    exit;
}

// Prepare and execute the SQL query
try {
    $stmt = $pdo->prepare("SELECT confirmation_token FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username_or_email, $username_or_email]);
    
    // Check if a token was found
    if ($stmt->rowCount() > 0) {
        $token = $stmt->fetchColumn();
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "confirmation_token" => $token
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "No confirmation token found for the provided username or email."
        ]);
    }
} catch (PDOException $e) {
    // Handle any SQL errors
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Internal Server Error: " . $e->getMessage()
    ]);
}


?>
