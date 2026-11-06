<?php
session_start(); // Start session
require_once __DIR__ . '/config/config.php'; // Adjust this if your config path differs
require_once __DIR__ . '/includes/form_handlers/confirm_handler.php'; // Include handler
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Confirmation - hapifyMe!</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-32x32.png">
    <link rel="stylesheet" type="text/css" href="assets/css/confirm_style.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // Function to get URL parameters (like the token)
            function getUrlParameter(name) {
                name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                var results = regex.exec(location.search);
                return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
            }

            // Get the token from the URL
            var confirmationToken = getUrlParameter('token');

            if (confirmationToken === "") {
                $(".message_box").html("<p class='error_message'>No confirmation token found. Please check your email for the correct link.</p>");
                return;
            }

            // Make the AJAX request to confirm the email
            $.ajax({
                url: 'https://apps.qualiadept.eu/hapifyme/api/user/confirm_email.php',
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
    </script>
</head>
<body>
    <div class="wrapper">
        <div class="confirm_box">
            <div class="confirm_header">
                <img src="https://apps.qualiadept.eu/hapifyme/assets/images/logo_3.png" alt="hapifyMe logo" class="logo">
                <h1>hapifyMe.</h1>
            </div>
            <p class="confirm_text">Confirm your account below!</p>
            
            <!-- Message Box to display errors or success -->
            <div class="message_box">
                <p class="error_message">Invalid or expired confirmation token.</p>
            </div>
        </div>
    </div>
</body>
</html>
