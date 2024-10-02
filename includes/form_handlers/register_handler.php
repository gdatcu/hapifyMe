<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include PHPMailer
require 'vendor/autoload.php'; // Adjust the path if necessary
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include your database config
require $_SERVER['DOCUMENT_ROOT'] . '/config/config.php'; // Absolute path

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

    // Validate emails
    if ($em == $em2) {
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) {
            // Check if email already exists
            $stmt = $con->prepare("SELECT email FROM users WHERE email = ?");
            $stmt->bind_param("s", $em);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                array_push($error_array, "Email already in use.<br>");
            }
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
        $stmt = $con->prepare("SELECT username FROM users WHERE username = ?");
        $i = 0;
        do {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows != 0) {
                $i++;
                $username = strtolower($fname . "_" . $lname) . "_" . $i;
            }
        } while ($result->num_rows != 0);

        // Profile picture assignment
        $profile_pic = "assets/images/profile_pics/defaults/head_deep_blue.png";

        // Generate confirmation token
        $confirmationToken = bin2hex(random_bytes(16));

        // Insert user into database
        $stmt = $con->prepare("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, confirmed, confirmation_token) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->bind_param("ssssssss", $fname, $lname, $username, $em, $password, $date, $profile_pic, $confirmationToken);
        $stmt->execute();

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
            $confirmation_link = "https://test.hapifyme.com/api/user/confirm_email.php?token=$confirmationToken";
            $confirmation_page = "https://test.hapifyme.com/confirm_account.php";
            // $mail->Body = "Thank you for registering, $fname!<br><br>
            //                Please confirm your account using the following link:<br>
            //                <a href='$confirmation_link'>Account confirmation link</a><br><br>
            //                Alternatively, you can visit this page <a href=' $confirmation_page'>Account confirmation page</a> and confirm the email address by using this confirmation token: $confirmationToken";

          $mail->Body = "
    <html>
    <head>
        <style>
            body {
                font-family: 'Bellota-LightItalic', 'Helvetica Neue', Helvetica, Arial, sans-serif;
                background-color: #f5f8fa;
                margin: 0;
                padding: 0;
                color: #333;
            }
            .container {
                width: 100%;
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                border-radius: 8px;
                box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                overflow: hidden;
            }
            .header {
                background-color: #3498db;
                color: #ffffff;
                padding: 30px;
                text-align: center;
            }
            .header img {
                width: 120px;
                height: auto;
                margin-bottom: 10px;
            }
            .header h1 {
                margin: 0;
                font-size: 28px;
                font-family: 'Bellota-BoldItalic', sans-serif;
            }
            .content {
                padding: 30px;
                line-height: 1.8;
                font-size: 16px;
                color: #555555;
            }
            .content h2 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            .content p {
                margin-bottom: 20px;
            }
            /* Adjusted Action Button */
            .button {
                display: inline-block;
                padding: 14px 24px;
                background-color: #3498db;
                color: #ffffff; /* White text for visibility */
                text-decoration: none;
                border-radius: 5px;
                font-family: 'Bellota-BoldItalic', sans-serif;
                font-size: 18px;
                text-align: center;
                border: none;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                margin: 20px 0;
                cursor: pointer;
                transition: background-color 0.3s ease;
            }
            .button:hover {
                background-color: #2c6c96;
            }
            .content a {
                color: #3498db;
                text-decoration: none;
            }
            .content a:hover {
                text-decoration: underline;
            }
            .footer {
                background-color: #f1f1f1;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #888888;
            }
            .footer p {
                margin: 0;
            }
            .footer a {
                color: #555555;
                text-decoration: none;
            }
            .footer a:hover {
                text-decoration: underline;
            }
            @media only screen and (max-width: 600px) {
                .container {
                    width: 100%;
                }
                .header h1 {
                    font-size: 24px;
                }
                .content h2 {
                    font-size: 20px;
                }
                .button {
                    font-size: 16px;
                    padding: 12px 20px;
                }
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <!-- Email Header with Logo -->
            <div class='header'>
                <img src='assets/images/logo_3.png' alt='hapifyMe Logo'>
                <h1>Welcome to hapifyMe!</h1>
            </div>

            <!-- Email Content -->
            <div class='content'>
                <h2>Hello, <strong>$fname</strong>!</h2>
                <p>We are excited to have you on board. You're just one step away from activating your account.</p>
                <p>Confirm your email by clicking the button below:</p>

                <!-- Action Button -->
                <a href='$confirmation_link' class='button'>Confirm My Account</a>

                <p>If the button doesn't work, copy and paste this link into your browser:</p>
                <p><a href='$confirmation_link'>$confirmation_link</a></p>

                <p>Or visit the <a href='$confirmation_page'>Account Confirmation Page</a> and use this confirmation token: <strong>$confirmationToken</strong></p>

                <p>If you didn't sign up, feel free to ignore this email.</p>
            </div>

            <!-- Footer -->
            <div class='footer'>
                <p>Need assistance? <a href='mailto:support@hapifyme.com'>Contact Support</a></p>
                <p>&copy; " . date('Y') . " hapifyMe. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
";


            $mail->send();
            array_push($error_array, "<span style='color: #14C800'>A confirmation email has been sent!</span><br>");
        } catch (Exception $e) {
            array_push($error_array, "Message could not be sent. Mailer Error: {$mail->ErrorInfo}<br>");
        }

        // Success message
        array_push($error_array, "<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>");
        array_push($error_array, "<span style='color: #14C800'>Please check your email to activate your account.</span><br>");

        // Clear form fields after successful registration
        $fname = "";
        $lname = "";
        $em = "";
        $em2 = "";
        $password = "";
        $password2 = "";

        // Unset session variables
        unset($_SESSION['reg_fname']);
        unset($_SESSION['reg_lname']);
        unset($_SESSION['reg_email']);
        unset($_SESSION['reg_email2']);
    }
}
?>
