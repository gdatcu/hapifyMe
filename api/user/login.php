<?php
// Include the config file
require '../config.php';

// Set the header to return JSON
header('Content-Type: application/json');

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the JSON input from the request
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate input
    if (!isset($input['username']) || !isset($input['password'])) {
        echo json_encode([
            "status" => "error",
            "message" => "All fields are required."
        ]);
        http_response_code(400); // Bad Request
        exit;
    }

    $username = $input['username'];
    $password = $input['password'];

    // Prepare and execute the query
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    // Check if user exists and verify password
    if ($user && password_verify($password, $user['password'])) {
        echo json_encode([
            "status" => "success",
            "message" => "Login successful.",
            "user" => [
                "id" => $user['id'],
                "first_name" => $user['first_name'],
                "last_name" => $user['last_name'],
                "username" => $user['username'],
                "email" => $user['email'],
                "signup_date" => $user['signup_date'],
                "profile_pic" => $user['profile_pic']
            ]
        ]);
        http_response_code(200); // OK
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid username or password."
        ]);
        http_response_code(401); // Unauthorized
    }
} else {
    // Handle method not allowed
    echo json_encode([
        "status" => "error",
        "message" => "Method not allowed."
    ]);
    http_response_code(405); // Method Not Allowed
}
?>
