<?php
require 'config/config.php';
require 'includes/form_handlers/register_handler.php';
require 'includes/form_handlers/login_handler.php';
?>
<html>
    <head>
        <title>Welcome to hapifyMe!</title>
        <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-32x32.png">
        <link rel="stylesheet" type="text/css" href="assets/css/register_style.css">
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
        <script src="assets/js/register.js"></script>

    </head>
    <body>
        <?php 
        
        if(isset($_POST['register_button'])) {
            echo '
            <script>

            $(document).ready(function(){
                $("#first").hide();
                $("#second").show();
            });

            </script>
            ';

        }



        ?>


    <div class = "wrapper">
        
        <div class="login_box">
        <div class="login_header">
<h1>hapifyMe.</h1>
Login or sign up below!
        </div>
            <div id="first">

            <form action="login_register.php" method="POST">
                <input type="email" name="log_email" placeholder="Email Address" id="emailId" value="<?php 
                    if(isset($_SESSION['log_email']))
                    {
                        echo $_SESSION['log_email'];
                    }
                    ?>" required>
                <br>
                <input type="password" name="log_password" placeholder="Password" id="passwordId">
                <br>
                <input type="submit" name="login_button" value="Login">
                <br>
                <?php 
                if(in_array("Email or password was incorrect<br>", $error_array)) echo "<h3 class='log_err'><p id='log_inv'>Email or password was incorrect</p></h3><br>";
                ?>
                <a href="#" id="signup" class="signup">Need an account? Register here!</a>
            </form>

            </div>

            <div id="second">

                <form action="login_register.php" method="POST">
                    <input type="text" name="reg_fname" placeholder="First Name" value="<?php 
                    if(isset($_SESSION['reg_fname']))
                    {
                        echo $_SESSION['reg_fname'];
                    }
                    ?>" required>
                    <br>
                    <?php if(in_array("Your first name must be between 2 and 25 characters.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='fn_len'>Your first name must be between 2 and 25 characters.</p></h3><br>"; ?>
                    <input type="text" name="reg_lname" placeholder="Last Name" value="<?php 
                    if(isset($_SESSION['reg_lname']))
                    {
                        echo $_SESSION['reg_lname'];
                    }
                    ?>" required>
                    <br>
                    <?php if(in_array("Your last name must be between 2 and 25 characters.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='ln_len'>Your last name must be between 2 and 25 characters.</p></h3><br>"; ?>      
                    <input type="email" name="reg_email" placeholder="Email" value="<?php 
                    if(isset($_SESSION['reg_email']))
                    {
                        echo $_SESSION['reg_email'];
                    }
                    ?>" required>
                    <br>
                    <input type="email" name="reg_email2" placeholder="Confirm Email" value="<?php 
                    if(isset($_SESSION['reg_email2']))
                    {
                        echo $_SESSION['reg_email2'];
                    }
                    ?>" required>
                    <br>
                    <?php if(in_array("Email already in use.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='em_in_use'>Email already in use.</p></h3><br>"; //<h3 class='log_err'><p id='log_inv'>Email or password was incorrect</p></h3><br>
                    else if(in_array("Invalid email format.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='inv_em'>Invalid email format.</p></h3><br>";
                    else if(in_array("Emails don't match.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='em_match'>Emails don't match.</p></h3><br>"; ?>

                    <input type="password" name="reg_password" placeholder="Password" required>
                    <br>
                    <input type="password" name="reg_password2" placeholder="Confirm Password" required>
                    <br>
                    <?php if(in_array("Your passwords do not match.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='pass_match'>Your passwords do not match.</p><h3><br>";
                    else if(in_array("Your password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='pass_char_check'>Your password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.</p><h3><br/>";

                        array_push($error_array, "Your password must be at least 8 characters long and include uppercase letters, lowercase letters, numbers, and special characters.<br>");
                        
                    else if(in_array("Your password must be between 5 and 30 characters.<br>", $error_array)) 
                                echo "<h3 class='log_err'><p id='pass_len'>Your password must be between 5 and 30 characters.</p></h3><br>"; ?>


                    <input type="submit" name="register_button" value="Register">
                    <br>
                
                    <?php if(in_array("<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>", $error_array)) 
                                echo "<span style='color: #14C800'>You're all set! Go ahead and login!</span><br>"; ?>
                    <?php if(in_array("<span style='color: #14C800'>Please check your email to activate your account.</span><br>", $error_array)) 
                                echo "<span style='color: #14C800'>Please check your email to activate your account.</span><br>"; ?>      
                    <a href="#" id="signin" class="signin">Already have an account? Sign in here!</a>
                </form>

            </div>
            </div>
        </div>
    </body>
</html>
