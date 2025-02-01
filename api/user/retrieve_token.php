<?php
// Include your database configuration
require_once '../config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// // Set CORS headers
// header("Access-Control-Allow-Origin: *");
// header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
// header("Access-Control-Allow-Headers: Authorization, Content-Type");


// Allow requests from specific origin (in your case, hapifyme.com)
header("Access-Control-Allow-Origin: *");

// Allow methods you want to support, e.g., GET, POST, OPTIONS
header("Access-Control-Allow-Methods: GET, OPTIONS");

// Allow headers (including Authorization and other necessary headers)
header("Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With");
header("Content-Type: application/json");  // Set the Content-Type header to JSON

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);  // Respond OK for the OPTIONS request
    exit;
}

// API key validation
$provided_api_key = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

// Ensure the API key is provided
if (empty($provided_api_key)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "API key is required."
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

// Fetch the stored API key for the user based on their username or email
try {
    $stmt = $pdo->prepare("
        SELECT ak.api_key 
        FROM users u
        JOIN api_keys ak ON u.id = ak.user_id
        WHERE u.username = ? OR u.email = ? AND ak.is_active = 1
    ");
    $stmt->execute([$username_or_email, $username_or_email]);
    
    // Check if the user exists and has an active API key
    if ($stmt->rowCount() > 0) {
        $stored_api_key = $stmt->fetchColumn();

        // Validate the provided API key
        if ($provided_api_key !== $stored_api_key) {
            http_response_code(403);
            echo json_encode([
                "status" => "error",
                "message" => "Invalid API key."
            ]);
            exit;
        }
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "No active API key found for the provided username or email."
        ]);
        exit;
    }
} catch (PDOException $e) {
    // Handle any SQL errors
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Internal Server Error: " . $e->getMessage()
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

// Prepare and execute the SQL query to get the confirmation token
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
