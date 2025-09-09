<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// Important: Set output Content-Type to json
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once('../config.php');

// MODIFICARE 1: Citeste raw input si decodeaza JSON
// =======================================================
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true); // 'true' pentru a obtine un array asociativ

// Verificam daca JSON-ul este valid
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid JSON format provided.'
    ]);
    exit;
}
// =======================================================


function isValidPassword($password) {
    if (strlen($password) < 8) return false; // Minimum length
    if (!preg_match('/[A-Z]/', $password)) return false; // At least one uppercase letter
    if (!preg_match('/[a-z]/', $password)) return false; // At least one lowercase letter
    if (!preg_match('/[0-9]/', $password)) return false; // At least one number
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) return false; // At least one special character
    return true;
}

// MODIFICARE 2: Inlocuieste $_POST cu $data
// Check if required fields are provided
if (!isset($data['password']) || !isset($data['email']) || !isset($data['first_name']) || !isset($data['last_name'])) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'status' => 'error',
        'message' => 'Password, email, first name, and last name are required.'
    ]);
    exit;
}

// Validate password
if (!isValidPassword($data['password'])) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.'
    ]);
    exit;
}

// MODIFICARE 3: Colecteaza datele din $data
// Collect input data
$password = password_hash($data['password'], PASSWORD_BCRYPT);
$email = $data['email'];
$firstName = $data['first_name'];
$lastName = $data['last_name'];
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
    http_response_code(409); // Conflict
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
