<?php  
require_once __DIR__ . '/../config/config.php';
include("includes/classes/User.php");
include("includes/classes/Post.php");
include("includes/classes/Message.php");
include("includes/classes/Notification.php");


if (isset($_SESSION['username'])) {
	$userLoggedIn = $_SESSION['username'];
	$user_details_query = mysqli_query($con, "SELECT * FROM users WHERE username='$userLoggedIn'");
	$user = mysqli_fetch_array($user_details_query);
}
else {
	header("Location: login_register.php");
}

?>

<html>
<head>
	<title>Welcome to hapifyMe!</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-128x128.png">
	<!-- Fonts & Icons -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" />

	<script>
	(function() {
		try {
			var saved = localStorage.getItem('hapify_theme');
			if (saved === 'dark') {
				document.documentElement.setAttribute('data-theme', 'dark');
			} else {
				document.documentElement.setAttribute('data-theme', 'light');
			}
		} catch(e){}
	})();

	function toggleTheme() {
		var doc = document.documentElement;
		var current = doc.getAttribute('data-theme') || 'light';
		var next = (current === 'dark') ? 'light' : 'dark';
		doc.setAttribute('data-theme', next);
		try { localStorage.setItem('hapify_theme', next); } catch(e){}
		syncThemeUi(next);
	}

	function syncThemeUi(theme) {
		var icon = document.querySelector('.theme_icon');
		if (icon) {
			if (theme === 'dark') {
				icon.className = 'fa fa-sun-o theme_icon';
			} else {
				icon.className = 'fa fa-moon-o theme_icon';
			}
		}
	}

	document.addEventListener('DOMContentLoaded', function() {
		var current = document.documentElement.getAttribute('data-theme') || 'light';
		syncThemeUi(current);
	});

	document.addEventListener('keydown', function(e) {
		if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
			e.preventDefault();
			var searchInput = document.getElementById('search_text_input');
			if (searchInput) {
				searchInput.focus();
				searchInput.select();
			}
		}
	});
	</script>

	<!-- Javascript -->
	 <!-- Add GA4 Tracking Code -->
	  <!-- Google tag (gtag.js) -->
		<script async src="https://www.googletagmanager.com/gtag/js?id=G-EH579D76V5"></script>
		<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());

		gtag('config', 'G-EH579D76V5');
		</script>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
	<script src="assets/js/bootstrap.js"></script>
	<script src="assets/js/bootbox.min.js"></script>
	<script src="assets/js/demo.js"></script>
		<?php if(basename($_SERVER['PHP_SELF']) == 'upload.php'): ?>
	<script src="assets/js/jquery.Jcrop.js"></script>
	<script src="assets/js/jcrop_bits.js"></script>
	<?php endif; ?>

	<!-- CSS -->
	<link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" />
	<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.css"/>
	<link rel="stylesheet" href="assets/css/jquery.Jcrop.css" type="text/css"/>
	<link rel="stylesheet" type="text/css" href="assets/css/style.css"/>
</head>
<body>

	<div class="top_bar"> 

		<div class="logo">
			<a href="index.php" class="brand_logo">
				<img src="assets/images/logo_1.png" alt="hapifyMe Logo" class="logo-img">
				<span class="logo_text">hapify<span class="logo_accent">Me</span><span class="logo_dot">.</span></span>
				<span class="tech_version_badge"><span class="pulse_dot"></span>v2.0</span>
			</a>
		</div>

		<div class="search">
			<form action="search.php" method="GET" name="search_form" class="tech_search_form">
				<i class="fa fa-terminal search_terminal_icon"></i>
				<input type="text" onkeyup="getLiveSearchUsers(this.value, '<?php echo $userLoggedIn; ?>')" name="q" placeholder="Search..." autocomplete="off" id="search_text_input">
				<span class="search_kbd_hint" onclick="document.getElementById('search_text_input').focus();"><kbd>Ctrl</kbd><kbd>K</kbd></span>
				<div class="button_holder">
					<img src="assets/images/icons/magnifying_glass.png" alt="Search">
				</div>
			</form>

			<div class="search_results"></div>
			<div class="search_results_footer_empty"></div>
		</div>

		<nav class="top_nav_tech">
			<?php
				//Unread messages 
				$messages = new Message($con, $userLoggedIn);
				$num_messages = $messages->getUnreadNumber();

				//Unread notifications 
				$notifications = new Notification($con, $userLoggedIn);
				$num_notifications = $notifications->getUnreadNumber();

				//Unread friend requests' notifications 
				$user_obj = new User($con, $userLoggedIn);
				$num_requests = $user_obj->getNumberOfFriendRequest();
			?>

			<!-- Quick Notification Dropdown Trigger -->
			<a href="javascript:void(0);" onclick="getDropdownData('<?php echo $userLoggedIn; ?>', 'notification')" class="nav_icon_btn" title="Notifications">
				<i class="fa fa-bell-o"></i>
				<?php
				if($num_notifications > 0)
				 echo '<span class="tech_counter_pill" id="unread_notification">' . $num_notifications . '</span>';
				?>
			</a>

			<!-- Quick Message Dropdown Trigger -->
			<a href="javascript:void(0);" onclick="getDropdownData('<?php echo $userLoggedIn; ?>', 'message')" class="nav_icon_btn" title="Messages">
				<i class="fa fa-envelope-o"></i>
				<?php
				if($num_messages > 0)
				 echo '<span class="tech_counter_pill" id="unread_message">' . $num_messages . '</span>';
				?>
			</a>

			<!-- Friends List Link -->
			<a href="friends.php" class="nav_icon_btn" title="My Friends">
				<i class="fa fa-users"></i>
			</a>

			<!-- Friend Requests Link -->
			<a href="requests.php" class="nav_icon_btn" title="Friend Requests">
				<i class="fa fa-user-plus"></i>
				<?php
				if($num_requests > 0)
				 echo '<span class="tech_counter_pill" id="unread_requests">' . $num_requests . '</span>';
				?>
			</a>

			<!-- Theme Toggle Button -->
			<button type="button" id="theme_toggle_btn" class="nav_icon_btn theme_toggle_btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
				<i class="fa fa-moon-o theme_icon"></i>
			</button>

			<!-- User Profile Pill with Online Dot and Logout -->
			<div class="user_tech_pill_wrap">
				<a href="<?php echo $userLoggedIn; ?>" class="user_nav_pill user_tech_pill" title="My Profile">
					<div class="avatar_badge_container">
						<img src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/../' . $user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="nav_avatar" alt="Profile">
						<span class="online_indicator_dot"></span>
					</div>
					<span class="user_nav_name"><?php echo htmlspecialchars($user['first_name']); ?></span>
				</a>
				<a id="logout_button" href="includes/handlers/logout.php" class="logout_tech_btn" title="Sign Out">
					<i class="fa fa-sign-out"></i>
				</a>
			</div>

		</nav>

		<div class="dropdown_data_window" style="height:0px; border:none;"></div>
		<input type="hidden" id="dropdown_data_type" value="">
	</div>


	<script>
	var userLoggedIn = '<?php echo $userLoggedIn; ?>';

	$(document).ready(function() {

		$('.dropdown_data_window').scroll(function() {
			var inner_height = $('.dropdown_data_window').innerHeight(); //Div containing data
			var scroll_top = $('.dropdown_data_window').scrollTop();
			var page = $('.dropdown_data_window').find('.nextPageDropdownData').val();
			var noMoreData = $('.dropdown_data_window').find('.noMoreDropdownData').val();

			if ((scroll_top + inner_height >= $('.dropdown_data_window')[0].scrollHeight) && noMoreData == 'false') {

				var pageName; //Holds name of page to send ajax request to
				var type = $('#dropdown_data_type').val();


				if(type == 'notification')
					pageName = "ajax_load_notifications.php";
				else if(type == 'message')
					pageName = "ajax_load_messages.php"


				var ajaxReq = $.ajax({
					url: "includes/handlers/" + pageName,
					type: "POST",
					data: "page=" + page + "&userLoggedIn=" + userLoggedIn,
					cache:false,

					success: function(response) {
						$('.dropdown_data_window').find('.nextPageDropdownData').remove(); //Removes current .nextpage 
						$('.dropdown_data_window').find('.noMoreDropdownData').remove(); //Removes current .nextpage 


						$('.dropdown_data_window').append(response);
					}
				});

			} //End if 

			return false;

		}); //End (window).scroll(function())


	});

	</script>


	<div class="wrapper">
	<button type="button" id="back_to_top" class="back_to_top_btn" title="Back to top" aria-label="Back to top">
		<i class="fa fa-chevron-up"></i>
	</button>

	<!-- Fullscreen Image Lightbox Modal -->
	<div id="hapify_lightbox" class="hapify_lightbox" style="display:none;" role="dialog" aria-modal="true" aria-label="Image Preview">
		<div class="lightbox_backdrop"></div>
		<div class="lightbox_topbar">
			<div class="lightbox_actions">
				<button type="button" id="lightbox_zoom_in" class="lightbox_btn" title="Zoom In"><i class="fa fa-search-plus"></i></button>
				<button type="button" id="lightbox_zoom_out" class="lightbox_btn" title="Zoom Out"><i class="fa fa-search-minus"></i></button>
				<button type="button" id="lightbox_zoom_reset" class="lightbox_btn" title="Reset Zoom"><i class="fa fa-refresh"></i></button>
				<a id="lightbox_download" href="#" target="_blank" download class="lightbox_btn" title="Download High-Res Image"><i class="fa fa-download"></i></a>
			</div>
			<button type="button" id="lightbox_close" class="lightbox_btn lightbox_close_btn" title="Close (Esc)"><i class="fa fa-times"></i></button>
		</div>
		<div class="lightbox_stage">
			<div class="lightbox_img_wrap">
				<img id="lightbox_img" src="" alt="Full view preview">
			</div>
		</div>
	</div>