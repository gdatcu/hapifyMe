<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include PHPMailer
require 'vendor/autoload.php'; // Adjust the path if necessary
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include your database config
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php'; // Absolute path

// Debugging line to check if $pdo is set
if (!isset($pdo)) {
    die("PDO is not set. Please check the config.php file.");
}

// Declaring variables to prevent errors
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

    // First Name
    $fname = strip_tags($_POST['reg_fname']); // Remove HTML tags
    $fname = str_replace(' ', '', $fname); // Remove spaces
    $fname = ucfirst(strtolower($fname)); // Uppercase first letter
    $_SESSION['reg_fname'] = $fname; // Stores first name into session variable

    // Last Name
    $lname = strip_tags($_POST['reg_lname']); // Remove HTML tags
    $lname = str_replace(' ', '', $lname); // Remove spaces
    $lname = ucfirst(strtolower($lname)); // Uppercase first letter
    $_SESSION['reg_lname'] = $lname; // Stores last name into session variable

    // Email
    $em = strip_tags($_POST['reg_email']); // Remove HTML tags
    $em = str_replace(' ', '', $em); // Remove spaces
    $em = ucfirst(strtolower($em)); // Uppercase first letter
    $_SESSION['reg_email'] = $em; // Stores email into session variable

    // Email2
    $em2 = strip_tags($_POST['reg_email2']); // Remove HTML tags
    $em2 = str_replace(' ', '', $em2); // Remove spaces
    $em2 = ucfirst(strtolower($em2)); // Uppercase first letter
    $_SESSION['reg_email2'] = $em2; // Stores email2 into session variable

    // Password
    $password = strip_tags($_POST['reg_password']); // Remove HTML tags
    $password2 = strip_tags($_POST['reg_password2']); // Remove HTML tags
    $date = date("Y-m-d"); // Current date

    if ($em == $em2) {
        // Check if email is in valid format
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $em = filter_var($em, FILTER_VALIDATE_EMAIL);

            // Check if email already exists
            $e_check = $pdo->prepare("SELECT email FROM users WHERE email = ?");
            $e_check->execute([$em]);
            $num_rows = $e_check->rowCount();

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

        // Generate username by concatenating first name and last name
        $username = strtolower($fname . "_" . $lname);
        $check_username_query = $pdo->prepare("SELECT username FROM users WHERE username = ?");
        $check_username_query->execute([$username]);

        $i = 0;
        // If username exists, add number to username
        while ($check_username_query->rowCount() != 0) {
            $i++; // Add 1 to i
            $username = $username . "_" . $i;
            $check_username_query->execute([$username]);
        }

        // Profile picture assignment
        $profile_pic = "assets/images/profile_pics/defaults/head_deep_blue.png"; // Default profile picture

        // Generate a confirmation token
        $confirmationToken = bin2hex(random_bytes(16));  // Token for email confirmation

        // Insert user into the database
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, confirmed, confirmation_token) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->execute([$fname, $lname, $username, $em, $password, $date, $profile_pic, $confirmationToken]);

        // Get the newly created user's ID
        $userId = $pdo->lastInsertId();

        // Generate a secure random API key (32 bytes = 64 characters in hex)
        $apiKey = bin2hex(random_bytes(32));

        // Store the API key in the database
        $stmt = $pdo->prepare("INSERT INTO api_keys (api_key, user_id) VALUES (?, ?)");
        $stmt->execute([$apiKey, $userId]);

        // Prepare and send confirmation email
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'sandbox.smtp.mailtrap.io'; // Mailtrap SMTP server or use 'mail.hapifyme.com'
            $mail->SMTPAuth = true;
            $mail->Username = 'c8f27ab19237d4'; // Your Mailtrap username or SMTP username
            $mail->Password = '459e0895b4eb37'; // Your Mailtrap password or SMTP password
            $mail->SMTPSecure = 'tls'; // Enable TLS encryption
            $mail->Port = 587; // TCP port to connect to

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
            echo "Mailer Error: " . $mail->ErrorInfo; // Print the error message for debugging
        }

        // Success message
        array_push($error_array, "<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>");
    }
}
?>
