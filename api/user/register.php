<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
// header("Access-Control-Allow-Origin: https://hapifyme.com");
header("Access-Control-Allow-Origin: *"); // or specify "http://localhost:60124" for more security
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Add this line!
header("Content-Type: application/json");

require_once('../config.php');

function isValidPassword($password) {
    if (strlen($password) < 8) return false; // Minimum length
    if (!preg_match('/[A-Z]/', $password)) return false; // At least one uppercase letter
    if (!preg_match('/[a-z]/', $password)) return false; // At least one lowercase letter
    if (!preg_match('/[0-9]/', $password)) return false; // At least one number
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) return false; // At least one special character
    return true;
}

// Check if required fields are provided
if (!isset($_POST['password']) || !isset($_POST['email']) || !isset($_POST['first_name']) || !isset($_POST['last_name'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Password, email, first name, and last name are required.'
    ]);
    exit;
}

// Validate password
if (!isValidPassword($_POST['password'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.'
    ]);
    exit;
}

// Collect input data
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$email = $_POST['email'];
$firstName = $_POST['first_name'];
$lastName = $_POST['last_name'];
$profilePic = 'default_profile_pic.png'; // Default value

// Generate initial username (based on first and last name)
$username = strtolower($firstName . "_" . $lastName);

// Check if username already exists, append a number if it does
$stmt = $pdo->prepare("SELECT username FROM users WHERE username = ?");
$i = 0;
do {
    $stmt->execute([$username]);
    $result = $stmt->fetch();
    if ($result) {
        $i++;
        $username = strtolower($firstName . "_" . $lastName) . "_" . $i;
    }
} while ($result);

// Check if email already exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    header('HTTP/1.1 409 Conflict');
    echo json_encode([
        'status' => 'error',
        'message' => 'Email already exists.'
    ]);
    exit;
}

// Generate a confirmation token
$confirmationToken = bin2hex(random_bytes(16));

// Register the user
$stmt = $pdo->prepare("INSERT INTO users (username, password, email, first_name, last_name, profile_pic, signup_date, confirmed, confirmation_token) 
                       VALUES (?, ?, ?, ?, ?, ?, NOW(), 0, ?)");
$stmt->execute([$username, $password, $email, $firstName, $lastName, $profilePic, $confirmationToken]);

// Get the newly created user's ID
$userId = $pdo->lastInsertId();

// Generate a secure random API key (32 bytes = 64 characters in hex)
$apiKey = bin2hex(random_bytes(32));

// Store the API key in the database
$stmt = $pdo->prepare("INSERT INTO api_keys (api_key, user_id) VALUES (?, ?)");
$stmt->execute([$apiKey, $userId]);

// Output the success message
http_response_code(201); // Set response code to 201 for successful creation
echo json_encode([
    'status' => 'success',
    'message' => 'User registered successfully. Use the token to confirm your account.',
    'api_key' => $apiKey,
    'confirmation_token' => $confirmationToken,
    'username' => $username,
    'user_id' => $userId
]);
?>
