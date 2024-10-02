<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include PHPMailer
require 'vendor/autoload.php'; // Adjust the path if necessary
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include your database config
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php'; // Absolute path

// Debugging line to check if the $mysqli connection is set
if (!$mysqli) {
    die("MySQLi connection is not set. Please check the config.php file.");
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
    $fname = ucfirst(strtolower(str_replace(' ', '', strip_tags($_POST['reg_fname'])))); // First name
    $lname = ucfirst(strtolower(str_replace(' ', '', strip_tags($_POST['reg_lname'])))); // Last name
    $em = strtolower(str_replace(' ', '', strip_tags($_POST['reg_email']))); // Email
    $em2 = strtolower(str_replace(' ', '', strip_tags($_POST['reg_email2']))); // Email2
    $password = strip_tags($_POST['reg_password']); // Password
    $password2 = strip_tags($_POST['reg_password2']); // Password2
    $date = date("Y-m-d"); // Current date

    // Store form data in session
    $_SESSION['reg_fname'] = $fname;
    $_SESSION['reg_lname'] = $lname;
    $_SESSION['reg_email'] = $em;
    $_SESSION['reg_email2'] = $em2;

    // Validate emails
    if ($em == $em2) {
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) {
            // Check if email already exists
            $e_check = $mysqli->prepare("SELECT email FROM users WHERE email = ?");
            $e_check->bind_param("s", $em);
            $e_check->execute();
            $e_check->store_result();
            if ($e_check->num_rows > 0) {
                array_push($error_array, "Email already in use.<br>");
            }
            $e_check->close();
        } else {
            array_push($error_array, "Invalid email format.<br>");
        }
    } else {
        array_push($error_array, "Emails don't match.<br>");
    }

    // Validate first and last name length
    if (strlen($fname) > 25 || strlen($fname) < 2) array_push($error_array, "Your first name must be between 2 and 25 characters.<br>");
    if (strlen($lname) > 25 || strlen($lname) < 2) array_push($error_array, "Your last name must be between 2 and 25 characters.<br>");

    // Validate passwords
    if ($password != $password2) {
        array_push($error_array, "Your passwords do not match.<br>");
    } elseif (preg_match('/[^A-Za-z0-9]/', $password)) {
        array_push($error_array, "Your password can only contain English characters or numbers.<br>");
    } elseif (strlen($password) > 30 || strlen($password) < 5) {
        array_push($error_array, "Your password must be between 5 and 30 characters.<br>");
    }

    // No errors - proceed with registration
    if (empty($error_array)) {
        $password = password_hash($password, PASSWORD_BCRYPT); // Hash password
        $username = strtolower($fname . "_" . $lname); // Generate username

        // Check if username already exists, append a number if it does
        $check_username_query = $mysqli->prepare("SELECT username FROM users WHERE username = ?");
        $i = 0;
        do {
            $check_username_query->bind_param("s", $username);
            $check_username_query->execute();
            $check_username_query->store_result();
            if ($check_username_query->num_rows != 0) {
                $i++;
                $username = strtolower($fname . "_" . $lname) . "_" . $i;
            }
        } while ($check_username_query->num_rows != 0);
        $check_username_query->close();

        // Profile picture assignment
        $profile_pic = "assets/images/profile_pics/defaults/head_deep_blue.png";

        // Generate confirmation token
        $confirmationToken = bin2hex(random_bytes(16));

        // Insert user into database
        $stmt = $mysqli->prepare("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, confirmed, confirmation_token) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->bind_param("ssssssss", $fname, $lname, $username, $em, $password, $date, $profile_pic, $confirmationToken);
        $stmt->execute();
        $stmt->close();

        // Send confirmation email
        $mail = new PHPMailer(true);
        try {
            // Email server settings
            $mail->isSMTP();
            $mail->Host = 'mail.hapifyme.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'contact@hapifyme.com';
            $mail->Password = 'qazXSW@1393'; 
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Email content
            $mail->setFrom('contact@hapifyme.com', 'hapifyMe');
            $mail->addAddress($em, $fname . ' ' . $lname);
            $mail->isHTML(true);
            $mail->Subject = 'Confirm your account';
            $confirmation_link = "https://test.hapifyme.com/confirm_account.php?token=$confirmationToken";
            $mail->Body = "Thank you for registering, $fname!<br><br>
                           Please confirm your account using the following link:<br>
                           <a href='$confirmation_link'>$confirmation_link</a><br><br>
                           Alternatively, you can use this confirmation token: $confirmationToken";

            $mail->send();
            array_push($error_array, "<span style='color: #14C800'>A confirmation email has been sent!</span><br>");
        } catch (Exception $e) {
            array_push($error_array, "Message could not be sent. Mailer Error: {$mail->ErrorInfo}<br>");
        }

        // Success message
        array_push($error_array, "<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>");
        array_push($error_array, "<span style='color: #14C800'>Please check your email to activate your account.</span><br>");
    }
}
?>
