<?php
require 'config/config.php';
require 'includes/form_handlers/confirm_handler.php';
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
                        // Display error or success messages based on the $error_array
                        if (!empty($error_array)) {
                            foreach ($error_array as $error) {
                                echo "<p class='error_message'>$error</p>";
                            }
                        }
                        ?>
                    </form>
                </div>

                <!-- Success Message -->
                <div id="success_message" style="display:none;">
                    <h3>Success!</h3>
                    <p>Your account has been successfully confirmed. <a href="login_register.php">Click here</a> to login.</p>
                </div>
            </div>
        </div>

        <?php
        // Handle form submissions
        if (isset($_POST['confirm_button'])) {
            echo '
            <script>
            $(document).ready(function(){
                $("#confirmation_form").hide();
                $("#success_message").show();
            });
            </script>
            ';
        }
        ?>
    </body>
</html>
