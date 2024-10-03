<?php
session_start(); // Start a session to track confirmation status
require 'config/config.php'; // Adjust this if your config path differs
require 'includes/form_handlers/confirm_handler.php'; // Include handler
?>
<html>
    <head>
        <title>Account Confirmation - hapifyMe!</title>
        <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-32x32.png">
        <link rel="stylesheet" type="text/css" href="assets/css/confirm_style.css">
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
    </head>
    <body>
        <div class="wrapper">
            <div class="confirm_box">
                <div class="confirm_header">
                    <h1>hapifyMe.</h1>
                    <p>Confirm your account below!</p>
                </div>

                <!-- Confirmation Form -->
                <div id="confirmation_form">
                    <form action="confirm_account.php" method="POST">
                        <input type="text" name="confirmation_token" placeholder="Enter Confirmation Token" required>
                        <br>
                        <input type="submit" name="confirm_button" value="Confirm">
                        <br>

                        <?php
                        // Display error or success messages
                        if (!empty($error_array)) {
                            foreach ($error_array as $error) {
                                echo "<p class='error_message'>$error</p>";
                            }
                        }

                        // Display success message if set in session
                        if (isset($_SESSION['confirmation_success'])) {
                            echo "<p class='success_message'>Your account has been confirmed successfully! <a href='/login'>Go to Login</a></p>";
                            // Clear session flag to avoid message re-display on page reload
                            unset($_SESSION['confirmation_success']);
                        }
                        ?>
                    </form>
                </div>
            </div>
        </div>
    </body>
</html>
