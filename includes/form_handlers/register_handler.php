<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include PHPMailer
require 'vendor/autoload.php'; // Adjust the path if necessary
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include your database config
require_once(__DIR__ . '/../../config/config.php'); // Make sure this path is correct

// Declaring variable to prevent errors
$fname = ""; // First name
$lname = ""; // Last name
$em = ""; // email
$em2 = ""; // email 2
$password = ""; // password
$password2 = ""; // password 2
$date = ""; // Sign up date
$error_array = array(); // Holds error messages

if (isset($_POST['register_button'])) {
    // Registration form values
    $fname = strip_tags($_POST['reg_fname']);
    $fname = str_replace(' ', '', $fname);
    $fname = ucfirst(strtolower($fname));
    $_SESSION['reg_fname'] = $fname;

    $lname = strip_tags($_POST['reg_lname']);
    $lname = str_replace(' ', '', $lname);
    $lname = ucfirst(strtolower($lname));
    $_SESSION['reg_lname'] = $lname;

    $em = strip_tags($_POST['reg_email']);
    $em = str_replace(' ', '', $em);
    $em = ucfirst(strtolower($em));
    $_SESSION['reg_email'] = $em;

    $em2 = strip_tags($_POST['reg_email2']);
    $em2 = str_replace(' ', '', $em2);
    $em2 = ucfirst(strtolower($em2));
    $_SESSION['reg_email2'] = $em2;

    $password = strip_tags($_POST['reg_password']);
    $password2 = strip_tags($_POST['reg_password2']);
    $date = date("Y-m-d");

    if ($em == $em2) {
        // Validate email format
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $em = filter_var($em, FILTER_VALIDATE_EMAIL);

            // Check if email already exists
            $e_check = mysqli_query($con, "SELECT email FROM users WHERE email='$em'");
            $num_rows = mysqli_num_rows($e_check);

            if ($num_rows > 0) {
                array_push($error_array, "Email already in use.<br>");
            }
        } else {
            array_push($error_array, "Invalid email format.<br>");
        }
    } else {
        array_push($error_array, "Emails don't match.<br>");
    }

    if (strlen($fname) > 25 || strlen($fname) < 2) {
        array_push($error_array, "Your first name must be between 2 and 25 characters.<br>");
    }

    if (strlen($lname) > 25 || strlen($lname) < 2) {
        array_push($error_array, "Your last name must be between 2 and 25 characters.<br>");
    }

    if ($password != $password2) {
        array_push($error_array, "Your passwords do not match.<br>");
    } else {
        if (preg_match('/[^A-Za-z0-9]/', $password)) {
            array_push($error_array, "Your password can only contain English characters or numbers.<br>");
        }
    }

    if (strlen($password) > 30 || strlen($password) < 5 || strlen($password2) > 30 || strlen($password2) < 5) {
        array_push($error_array, "Your password must be between 5 and 30 characters.<br>");
    }

    if (empty($error_array)) {
        $password = password_hash($password, PASSWORD_BCRYPT); // Encrypt the password

        // Generate username
        $username = strtolower($fname . "_" . $lname);
        $check_username_query = mysqli_query($con, "SELECT username FROM users WHERE username='$username'");

        $i = 0;
        while (mysqli_num_rows($check_username_query) != 0) {
            $i++;
            $username = $username . "_" . $i;
            $check_username_query = mysqli_query($con, "SELECT username FROM users WHERE username='$username'");
        }

        // Default profile picture
        $profile_pic = "assets/images/profile_pics/defaults/head_deep_blue.png";

        // Generate a confirmation token
        $confirmationToken = bin2hex(random_bytes(16)); // Token for email confirmation

        // Insert user into the database
        $query = mysqli_query($con, "INSERT INTO users VALUES (default,'$fname', '$lname', '$username', '$em', '$password', '$date', '$profile_pic', '0', '0', 'no', ',', '0', '0', '$confirmationToken', 'null', 'null')");

        // Get the user's ID
        $userId = mysqli_insert_id($con);

        // Generate a secure random API key
        $apiKey = bin2hex(random_bytes(32));

        // Store the API key in the database
        $stmt = $pdo->prepare("INSERT INTO api_keys (api_key, user_id) VALUES (?, ?)");
        $stmt->execute([$apiKey, $userId]);

        // Prepare and send confirmation email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'mail.hapifyme.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'contact@hapifyme.com'; // Your SMTP username
            $mail->Password = '.VavQ@y0x75V3X'; // Your SMTP password
            $mail->SMTPSecure = 'ssl'; // Enable TLS encryption
            $mail->Port = 465; // TCP port

            // Recipients
            $mail->setFrom('contact@hapifyme.com', 'hapifyMe');
            $mail->addAddress($em, $fname . ' ' . $lname); // Add a recipient

            // Content
            $mail->isHTML(true); // Set email format to HTML
            $mail->Subject = 'Confirmation Email';
            $mail->Body = 'Thank you for registering, ' . $fname . '! Please confirm your account using the following token: ' . $confirmationToken;

            // Send email
            $mail->send();
            array_push($error_array, "<span style='color: #14C800'>Confirmation email sent!</span><br>");
        } catch (Exception $e) {
            array_push($error_array, "Message could not be sent. Mailer Error: {$mail->ErrorInfo}<br>");
        }

        // Success message
        array_push($error_array, "<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>");
        // Avoid sending sensitive info
        // array_push($error_array, "Your API Key: " . $apiKey);
    }
}
?>
