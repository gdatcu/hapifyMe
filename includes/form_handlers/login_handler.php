<?php

if(isset($_POST['login_button'])) {

    $email = filter_var($_POST['log_email'], FILTER_SANITIZE_EMAIL); // Sanitize email

    $_SESSION['log_email'] = $email; // Store email into session variable
    $password = $_POST['log_password']; // Get Password (plain-text for verification)

    // Query to check if user exists by email
    $check_database_query = mysqli_query($con, "SELECT * FROM users WHERE email='$email'");
    
    // If a user is found
    if(mysqli_num_rows($check_database_query) == 1) {
        $row = mysqli_fetch_array($check_database_query);
        $hashedPassword = $row['password'];

        // Verify the password with the hashed password stored in the database
        if (password_verify($password, $hashedPassword)) {
            $username = $row['username'];

            // Check if the account is closed and reopen it if necessary
            $user_closed_query = mysqli_query($con, "SELECT * FROM users WHERE email = '$email' AND user_closed='yes'");
            if(mysqli_num_rows($user_closed_query) == 1) {
                $reopen_account = mysqli_query($con, "UPDATE users SET user_closed='no' WHERE email='$email'");
            }

            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit();
        }
        else {
            // Password does not match
            array_push($error_array, "Email or password was incorrect<br>");
        }
    } 
    else {
        // No user found with that email
        array_push($error_array, "Email or password was incorrect<br>");
    }
}
?>
