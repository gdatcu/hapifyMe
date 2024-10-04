<?php
session_start(); // Start session
require 'config/config.php'; // Adjust this if your config path differs
require 'includes/form_handlers/confirm_handler.php'; // Include handler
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
                function getUrlParameter(name) {
                    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                    var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                    var results = regex.exec(location.search);
                    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
                }

                var confirmationToken = getUrlParameter('token');

                if (confirmationToken === "") {
                    $(".message_box").html(`
                        <div class='alert error'>
                            <i class="fas fa-exclamation-circle"></i>
                            No confirmation token found. Please check your email for the correct link.
                        </div>`);
                    return;
                }

                $.ajax({
                    url: 'https://test.hapifyme.com/api/user/confirm_email.php',
                    method: 'GET',
                    data: { token: confirmationToken },
                    success: function(response) {
                        if (response.status === 'success') {
                            $(".message_box").html(`
                                <div class='alert success'>
                                    <i class="fas fa-check-circle"></i>
                                    ${response.message}
                                    <a href='/login' class='btn'>Go to Login</a>
                                </div>`);
                        } else {
                            $(".message_box").html(`
                                <div class='alert error'>
                                    <i class="fas fa-exclamation-circle"></i>
                                    ${response.message}
                                </div>`);
                        }
                    },
                    error: function() {
                        $(".message_box").html(`
                            <div class='alert error'>
                                <i class="fas fa-exclamation-circle"></i>
                                An unexpected error occurred. Please try again later.
                            </div>`);
                    }
                });
            });
        </script>

        <!-- Font Awesome for icons -->
        <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    </head>
    <body>
        <div class="wrapper">
            <div class="confirm_box">
                <div class="confirm_header">
                    <h1>hapifyMe.</h1>
                    <p>Confirm your account below!</p>
                </div>

                <!-- Message Box to display errors or success -->
                <div class="message_box"></div>
            </div>
        </div>
    </body>
</html>
