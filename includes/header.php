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
	exit();
}

if (!headers_sent()) {
	$dur = round((microtime(true) - ($hapify_start_time ?? microtime(true))) * 1000, 1);
	header("Server-Timing: app;desc=\"PHP Server Time\";dur=$dur");
}
?>

<html>
<head>
	<!-- Early Theme Initialization (Prevents FOUC) -->
	<script>
		(function() {
			var savedTheme = localStorage.getItem('hapify_theme');
			if (savedTheme === 'dark' || (!savedTheme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
				document.documentElement.setAttribute('data-theme', 'dark');
			} else {
				document.documentElement.setAttribute('data-theme', 'light');
			}
		})();
	</script>
	<title>Welcome to hapifyMe!</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon_io/favicon-128x128.png">
	<!-- Fonts & Icons -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" integrity="sha512-SfTiTlX6kk+qitfevl/7LibUOeJWlt9rbyDn92a1DqWOw9vWG2MFoays0sgObmWazO5BQPiFucnnEAjpAB+/Sw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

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
	<script src="assets/js/demo.js?v=2.2"></script>
		<?php if(basename($_SERVER['PHP_SELF']) == 'upload.php'): ?>
	<script src="assets/js/jquery.Jcrop.js"></script>
	<script src="assets/js/jcrop_bits.js"></script>
	<?php endif; ?>

	<!-- CSS -->
	<link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" />
	<link rel="stylesheet" type="text/css" href="assets/css/bootstrap.css"/>
	<link rel="stylesheet" href="assets/css/jquery.Jcrop.css" type="text/css"/>
	<link rel="stylesheet" type="text/css" href="assets/css/style.css?v=2.4"/>
</head>
<body>

	<div class="top_bar">
		<div class="top_bar_inner">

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
		</div><!-- .top_bar_inner -->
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
	<button type="button" id="back_to_top" class="back_to_top_btn" title="Back to top" aria-label="Back to top" onclick="window.scrollTo({top: 0, behavior: 'smooth'});">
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

	<!-- Share / Repost Modal -->
	<div id="hapify_share_modal" class="share_modal_overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="share_modal_title">
		<div class="share_modal_backdrop" onclick="closeShareModal()"></div>
		<div class="share_modal_dialog modern_card">
			<div class="share_modal_header">
				<h4 id="share_modal_title" class="share_modal_title"><i class="fa fa-retweet" style="color:var(--primary);"></i> Share Post</h4>
				<button type="button" class="share_modal_close" onclick="closeShareModal()" title="Close">&times;</button>
			</div>
			<div class="share_modal_body">
				<div class="share_user_bar">
					<img src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/../' . $user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" class="share_user_avatar" alt="Avatar">
					<div class="share_user_meta">
						<span class="share_user_name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
						<span class="share_user_scope"><i class="fa fa-globe"></i> Sharing to your feed</span>
					</div>
				</div>
				<textarea id="share_commentary_input" class="share_commentary_input" placeholder="Add your thoughts... (optional)" rows="3"></textarea>
				
				<!-- Live Embedded Snippet of Original Post -->
				<div id="share_post_preview" class="share_post_preview">
					<div class="share_preview_header">
						<img id="share_preview_avatar" src="" class="share_preview_avatar">
						<div>
							<strong id="share_preview_name"></strong>
							<span id="share_preview_handle" class="share_preview_handle"></span>
						</div>
					</div>
					<div id="share_preview_body" class="share_preview_body"></div>
					<div id="share_preview_media" class="share_preview_media" style="display:none;">
						<img id="share_preview_img" src="">
					</div>
				</div>
			</div>
			<div class="share_modal_footer">
				<button type="button" class="btn_share_copy_link" id="btn_share_copy_link" onclick="copyCurrentShareLink()" title="Copy link to clipboard">
					<i class="fa fa-link"></i> <span>Copy Link</span>
				</button>
				<div class="share_modal_submit_group">
					<button type="button" class="btn_share_cancel" onclick="closeShareModal()">Cancel</button>
					<button type="button" id="btn_submit_share" class="btn_share_submit" onclick="submitSharePost()">
						<i class="fa fa-retweet"></i> <span>Repost</span>
					</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Post Engagement Analytics Modal -->
	<div id="hapify_analytics_modal" class="share_modal_overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="analytics_modal_title">
		<div class="share_modal_backdrop" onclick="closeAnalyticsModal()"></div>
		<div class="share_modal_dialog modern_card" style="max-width:440px;">
			<div class="share_modal_header">
				<h4 id="analytics_modal_title" class="share_modal_title"><i class="fa fa-line-chart" style="color:var(--primary);"></i> Post Performance</h4>
				<button type="button" class="share_modal_close" onclick="closeAnalyticsModal()" title="Close">&times;</button>
			</div>
			<div class="share_modal_body" style="padding:22px;">
				<div class="analytics_grid">
					<div class="analytics_stat_card">
						<span class="analytics_stat_icon" style="color:#6366f1;"><i class="fa fa-eye"></i></span>
						<span class="analytics_stat_val" id="analytics_val_views">0</span>
						<span class="analytics_stat_lbl">Total Views</span>
					</div>
					<div class="analytics_stat_card">
						<span class="analytics_stat_icon" style="color:#10b981;"><i class="fa fa-thumbs-up"></i></span>
						<span class="analytics_stat_val" id="analytics_val_likes">0</span>
						<span class="analytics_stat_lbl">Reactions</span>
					</div>
					<div class="analytics_stat_card">
						<span class="analytics_stat_icon" style="color:#06b6d4;"><i class="fa fa-comments"></i></span>
						<span class="analytics_stat_val" id="analytics_val_comments">0</span>
						<span class="analytics_stat_lbl">Comments</span>
					</div>
					<div class="analytics_stat_card">
						<span class="analytics_stat_icon" style="color:#8b5cf6;"><i class="fa fa-retweet"></i></span>
						<span class="analytics_stat_val" id="analytics_val_shares">0</span>
						<span class="analytics_stat_lbl">Reposts</span>
					</div>
				</div>

				<div class="analytics_rate_banner">
					<div>
						<div class="analytics_rate_title">Engagement Rate</div>
						<div class="analytics_rate_sub">Engagements relative to unique views</div>
					</div>
					<div class="analytics_rate_pct" id="analytics_val_rate">0.0%</div>
				</div>
			</div>
			<div class="share_modal_footer" style="justify-content: flex-end;">
				<button type="button" class="btn_share_cancel" onclick="closeAnalyticsModal()">Done</button>
			</div>
		</div>
	</div>

