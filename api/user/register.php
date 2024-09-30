<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../config.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';  // Assuming you have PHPMailer installed via Composer

// Check if required fields are provided
if (!isset($_POST['username']) || !isset($_POST['password']) || !isset($_POST['email']) || !isset($_POST['first_name']) || !isset($_POST['last_name'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Username, password, email, first name, and last name are required.'
    ]);
    exit;
}

// Collect input data
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$email = $_POST['email'];
$firstName = $_POST['first_name'];
$lastName = $_POST['last_name'];
$profilePic = isset($_POST['profile_pic']) ? $_POST['profile_pic'] : 'default_profile_pic.png'; // Default value

// Check if username or email already exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Username or email already exists.'
    ]);
    exit;
}

// Generate a confirmation token (UUID or a secure random string)
$token = bin2hex(random_bytes(32));  // Secure token for email confirmation
$confirmationLink = "https://yourdomain.com/api/user/confirm_email.php?token=" . $token;

// Register the user in the database (user not yet confirmed)
$stmt = $pdo->prepare("INSERT INTO users (username, password, email, first_name, last_name, profile_pic, signup_date, confirmed, token) 
                       VALUES (?, ?, ?, ?, ?, ?, NOW(), 0, ?)");
$stmt->execute([$username, $password, $email, $firstName, $lastName, $profilePic, $token]);

// Get the newly created user's ID
$userId = $pdo->lastInsertId();

// Generate a secure random API key (32 bytes = 64 characters in hex)
$apiKey = bin2hex(random_bytes(32));

// Store the API key in the database
$stmt = $pdo->prepare("INSERT INTO api_keys (api_key, user_id) VALUES (?, ?)");
$stmt->execute([$apiKey, $userId]);

// Function to send confirmation email using PHPMailer
function sendConfirmationEmail($email, $confirmationLink) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();                                            // Send using SMTP
        $mail->Host       = 'smtp.yourdomain.com';                  // Set the SMTP server
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'your_email@yourdomain.com';            // SMTP username
        $mail->Password   = 'your_password';                        // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Enable TLS encryption
        $mail->Port       = 587;                                    // TCP port to connect to

        // Recipients
        $mail->setFrom('no-reply@yourdomain.com', 'Your Website Name');
        $mail->addAddress($email);                                  // Add recipient's email

        // Content
        $mail->isHTML(true);                                        // Set email format to HTML
        $mail->Subject = 'Confirm your email address';
        $mail->Body    = "Please click the link below to confirm your email address: <a href='$confirmationLink'>$confirmationLink</a>";
        $mail->AltBody = "Please confirm your email by clicking this link: $confirmationLink"; // Plain text version

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;  // If email sending fails
    }
}

// Send the confirmation email
if (sendConfirmationEmail($email, $confirmationLink)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'User registered successfully. Please check your email to confirm your account.',
        'api_key' => $apiKey
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to send confirmation email. Please try again later.'
    ]);
}
?>
