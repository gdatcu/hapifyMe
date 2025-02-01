<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration and the Composer autoload file
require_once '../config.php';
require_once('/home/ggehgokt/test.hapifyme.com/vendor/autoload.php');

// Use the Firebase JWT namespace
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Load the JWT secret key from an external file
$keys = include('/home/ggehgokt/random/keys.php');
$jwt_secret_key = $keys['jwt_secret_key'];

// // Allow CORS and required headers
// header("Access-Control-Allow-Origin: *");  // Allow all origins
// header("Access-Control-Allow-Methods: GET, OPTIONS"); // Only GET and OPTIONS allowed
// header("Access-Control-Allow-Headers: Content-Type, Authorization");
// header("Content-Type: application/json");  // Set the Content-Type header to JSON

// // Handle OPTIONS request (CORS preflight)
// if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
//     header("Access-Control-Allow-Origin: *"); // Allow all origins
//     header("Access-Control-Allow-Methods: GET, OPTIONS");
//     header("Access-Control-Allow-Headers: Content-Type, Authorization");
//     header("Access-Control-Allow-Credentials: true");
//     header("Access-Control-Max-Age: 86400");
//     http_response_code(200);
//     exit;
// }

// Allow all origins, methods, and headers
header("Access-Control-Allow-Origin: *"); // Allow all origins (you can restrict this if needed)
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); // Allow all necessary methods
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); // Allow these headers

// For preflight requests (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);  // Send 200 OK for OPTIONS request
    exit();  // Exit to stop further execution
}

// Set Content-Type as JSON
header("Content-Type: application/json");

// Restrict other methods (GET, PUT, DELETE)
if ($_SERVER['REQUEST_METHOD'] != 'GET' && $_SERVER['REQUEST_METHOD'] != 'OPTIONS') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed. Only GET and OPTIONS are allowed."
    ]);
    exit;
}

// Check for the Authorization header
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authorization token required']);
    exit;
}

// Extract the JWT from the Authorization header
$authHeader = $headers['Authorization'];
list($jwt) = sscanf($authHeader, 'Bearer %s');

if (empty($jwt)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token']);
    exit;
}

try {
    // Decode the JWT token
    $decoded = JWT::decode($jwt, new Key($jwt_secret_key, 'HS256'));
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token: ' . $e->getMessage()]);
    exit;
}

// Use the user ID from the decoded token
$user_id = $decoded->user_id;

// Fetch user information to get friends list
$stmt = $pdo->prepare("SELECT username, friend_array FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

// Get the list of friends
$friends_array = json_decode($user['friend_array'], true);
$friends_ids = [];

if ($friends_array) {
    $friends_ids = array_map('trim', $friends_array); // Clean up any whitespace
}

// Prepare the SQL query to fetch posts
$query = "SELECT p.*, u.first_name, u.last_name, u.profile_pic 
          FROM posts p 
          JOIN users u ON p.added_by = u.username 
          WHERE p.added_by = ?";

// If there are friends, add them to the query
if (!empty($friends_ids)) {
    $friends_ids_list = implode(",", array_fill(0, count($friends_ids), '?'));
    $query .= " OR p.added_by IN ($friends_ids_list)";
}

// Complete the query
$query .= " ORDER BY p.date_added DESC";

// Prepare the statement
$stmt = $pdo->prepare($query);

// Bind parameters dynamically
$params = [$user['username']]; // Always bind the user's username first
if (!empty($friends_ids)) {
    $params = array_merge($params, $friends_ids); // Add friends' usernames to parameters
}

// Execute the statement with parameters
$stmt->execute($params);

// Fetch the results
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return the posts in JSON format
echo json_encode([
    'status' => 'success',
    'posts' => $posts
]);

?>