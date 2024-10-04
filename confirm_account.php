<?php
session_start(); // Start session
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
                function getUrlParameter(name) {
                    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                    var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                    var results = regex.exec(location.search);
                    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
                }

                var confirmationToken = getUrlParameter('token');

                if (confirmationToken === "") {
                    $(".message_box").html("<p class='error_message'>No confirmation token found. Please check your email for the correct link.</p>");
                    return;
                }

                $.ajax({
                    url: 'https://test.hapifyme.com/api/user/confirm_email.php',
                    method: 'GET',
                    data: { token: confirmationToken },
                    success: function(response) {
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
                    <img src="https://test.hapifyme.com/media/logo_3.png" alt="hapifyMe logo" class="logo">
                    <h1>hapifyMe.</h1>
                </div>
                <p class="confirm_text">Confirm your account below!</p>
                
                <!-- Message Box to display errors or success -->
                <div class="message_box">
    <p class="success_message">
        Email confirmed successfully. You can now log in. 
        <a href="/login">Go to Login</a>
    </p>
</div>
            </div>
        </div>
    </body>
</html>
