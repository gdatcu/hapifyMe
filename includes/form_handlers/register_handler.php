$mail->Body = "
    <html>
    <head>
        <style>
            body {
                font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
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
                background-color: #007bff;
                color: #ffffff;
                padding: 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 28px;
                font-weight: 700;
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
            .button {
                display: inline-block;
                padding: 14px 24px;
                background: linear-gradient(135deg, #28a745 0%, #218838 100%);
                color: #ffffff;
                text-decoration: none;
                border-radius: 30px;
                font-size: 18px;
                font-weight: bold;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
                transition: all 0.3s ease;
                margin: 20px 0;
                text-align: center;
            }
            .button:hover {
                background: linear-gradient(135deg, #218838 0%, #28a745 100%);
                box-shadow: 0 6px 12px rgba(0, 0, 0, 0.25);
            }
            .content a {
                color: #007bff;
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
            <!-- Email Header -->
            <div class='header'>
                <h1>Welcome to hapifyMe!</h1>
            </div>

            <!-- Email Content -->
            <div class='content'>
                <h2>Hello, <strong>$fname</strong>!</h2>
                <p>We are excited to have you on board. You're just one step away from activating your account.</p>
                <p>Confirm your email by clicking the button below:</p>

                <!-- Improved Action Button -->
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
