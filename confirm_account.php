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
                        if (in_array("Invalid or expired confirmation token.<br>", $error_array)) {
                            echo "<h3 class='confirm_err'><p id='token_invalid'>Invalid or expired confirmation token.</p></h3><br>";
                        } else if (in_array("<span style='color: #14C800'>Your account has been confirmed! You can now log in!</span><br>", $error_array)) {
                            echo "<span style='color: #14C800'>Your account has been confirmed! You can now log in!</span><br>";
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
    </body>
</html>
