<?php
require 'config/config.php'; // Ensure the new config is included

if (isset($_POST['login_button'])) {
    $email = filter_var($_POST['log_email'], FILTER_SANITIZE_EMAIL); // Sanitize email
    $_SESSION['log_email'] = $email; // Store email into session variable
    $password = $_POST['log_password']; // Get Password (plain-text for verification)

    // Query to check if user exists by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // If a user is found
    if ($user) {
        $hashedPassword = $user['password'];

        // Verify the password with the hashed password stored in the database
        if (password_verify($password, $hashedPassword)) {
            $username = $user['username'];

            // Check if the account is closed and reopen it if necessary
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND user_closed = 'yes'");
            $stmt->execute([$email]);

            if ($stmt->rowCount() == 1) {
                $reopen_account = $pdo->prepare("UPDATE users SET user_closed = 'no' WHERE email = ?");
                $reopen_account->execute([$email]);
            }

            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit();
        } else {
            // Password does not match
            array_push($error_array, "Email or password was incorrect<br>");
        }
    } else {
        // No user found with that email
        array_push($error_array, "Email or password was incorrect<br>");
    }
}
?>
