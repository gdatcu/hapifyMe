<?php 
// 1. Include config to connect to DB, but DO NOT include the header that forces login
require 'config/config.php';
?>

<html>
<head>
    <title>HapifyMe Docs</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-128x128.png">
    
    <link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.css"/>
    <link rel="stylesheet" type="text/css" href="assets/css/style.css"/>
    
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
    <script src="assets/js/bootstrap.js"></script>

    <style>
        /* Optional: Custom adjustments for the public page since user nav is missing */
        .top_bar { padding: 0 20px; }
        .public_nav { float: right; font-size: 17px; margin-top: 10px; }
        .public_nav a { color: #fff; text-decoration: none; margin-left: 20px; }
        .public_nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="top_bar"> 
        <div class="logo">
            <a href="index.php">
                <img src="assets/images/logo_1.png" alt="hapifyMe Logo" class="logo-img">
                hapifyMe.
            </a>
        </div>

        <div class="public_nav">
            <?php if(isset($_SESSION['username'])) { ?>
                <a href="index.php">Home</a>
                <a href="includes/handlers/logout.php">Logout</a>
            <?php } else { ?>
                <a href="login_register.php">Login / Register</a>
            <?php } ?>
        </div>
    </div>

    <div class="wrapper">
        
        <div class="main_column column" id="main_column">
            
            <h4>Document Library</h4>
            <hr>
            <p>Below you can find a list of downloadable documents:</p>

            <div class="docs_list">
                <ul style="list-style-type: none; padding-left: 0;">
            
            <li style="margin-bottom: 10px;">
                <a href="assets/docs/hapifyMe-RequirementsUser-Manuals.pdf" target="_blank" style="font-size: 16px; display: flex; align-items: center;">
                    <i class="fa fa-file-pdf-o fa-lg" style="color: #d9534f; margin-right: 10px;"></i>
                    hapifyMe Requirements & User-Manuals
                </a>
            </li>

            <li style="margin-bottom: 10px;">
                <a href="assets/docs/hapifyMe-Documentatie-experienta-utilizator.pdf" target="_blank" style="font-size: 16px; display: flex; align-items: center;">
                    <i class="fa fa-file-pdf-o fa-lg" style="color: #d9534f; margin-right: 10px;"></i>
                    hapifyMe UX Documentation
                </a>
            </li>
			
			<li style="margin-bottom: 10px;">
                <a href="assets/docs/hapifyMe-Prezentare-Proces-Testare-Test-Plan.pdf" target="_blank" style="font-size: 16px; display: flex; align-items: center;">
                    <i class="fa fa-file-pdf-o fa-lg" style="color: #d9534f; margin-right: 10px;"></i>
                    hapifyMe Testing Process intro
                </a>
            </li>
			
			<li style="margin-bottom: 10px;">
                <a href="assets/docs/hapifyMe-TestPlan-sugestie.pdf" target="_blank" style="font-size: 16px; display: flex; align-items: center;">
                    <i class="fa fa-file-pdf-o fa-lg" style="color: #d9534f; margin-right: 10px;"></i>
                    hapifyMe TestPlan - suggestion
                </a>
            </li>
			
			<li style="margin-bottom: 10px;">
                <a href="assets/docs/hapifyMe-TestPlan-Chirps-Comments-Logout.pdf" target="_blank" style="font-size: 16px; display: flex; align-items: center;">
                    <i class="fa fa-file-pdf-o fa-lg" style="color: #d9534f; margin-right: 10px;"></i>
                    hapifyMe TestPlan - full example
                </a>
            </li>

            </ul>
            </div>

        </div>

    </div> 

</body>
</html>