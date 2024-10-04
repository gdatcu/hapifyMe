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
        <script>
            $(document).ready(function() {
                // Handle form submission via AJAX
                $("#confirmation_form").submit(function(event) {
                    event.preventDefault(); // Prevent normal form submission

                    var confirmationToken = $("input[name='confirmation_token']").val(); // Get token

                    if (confirmationToken === "") {
                        $(".message_box").html("<p class='error_message'>Please enter the confirmation token.</p>");
                        return;
                    }

                    // Make the AJAX request to confirm the email
                    $.ajax({
                        url: 'https://test.hapifyme.com/api/user/confirm_email.php',
                        method: 'GET',
                        data: {
                            token: confirmationToken
                        },
                        success: function(response) {
                            // Display the message based on the response
                            if (response.status === 'success') {
                                $(".message_box").html("<p class='success_message'>" + response.message + " <a href='/login'>Go to Login</a></p>");
                            } else {
                                $(".message_box").html("<p class='error_message'>" + response.message + "</p>");
                            }
                        },
                        error: function() {
                            $(".message_box").html("<p class='error_message'>An unexpected error occurred. Please try again later.</p>");
                        }
                    });
                });
            });
        </script>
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
                    <form method="POST">
                        <input type="text" name="confirmation_token" placeholder="Enter Confirmation Token" required>
                        <br>
                        <input type="submit" name="confirm_button" value="Confirm">
                        <br>
                    </form>

                    <!-- Message Box to display errors or success -->
                    <div class="message_box"></div>
                </div>
            </div>
        </div>
    </body>
</html>
