<?php
include("includes/header.php");

// Calculate total saved posts count for user
$saved_count_query = mysqli_query($con, "SELECT COUNT(*) as total FROM saved_posts sp JOIN posts p ON sp.post_id = p.id WHERE sp.username='$userLoggedIn' AND p.deleted='no'");
$saved_count_row = mysqli_fetch_assoc($saved_count_query);
$total_saved = (int)($saved_count_row['total'] ?? 0);

// Get counts for sidebar navigation
$messages_check = mysqli_query($con, "SELECT COUNT(*) as total FROM messages WHERE user_to='$userLoggedIn' AND opened='no' AND deleted='no'");
$num_messages = mysqli_fetch_assoc($messages_check)['total'] ?? 0;

$notifications_check = mysqli_query($con, "SELECT COUNT(*) as total FROM notifications WHERE user_to='$userLoggedIn' AND opened='no'");
$num_notifications = mysqli_fetch_assoc($notifications_check)['total'] ?? 0;

$requests_check = mysqli_query($con, "SELECT COUNT(*) as total FROM friend_requests WHERE user_to='$userLoggedIn'");
$num_requests = mysqli_fetch_assoc($requests_check)['total'] ?? 0;
?>

<div class="feed_container">
	<!-- Left Column: User Profile & Quick Nav -->
	<aside class="feed_left_column">
		<div class="user_profile_card modern_card user_details column">
			<div class="profile_card_banner tech_banner">
				<div class="banner_grid_overlay"></div>
				<span class="banner_status_pill"><span class="pulse_green_dot"></span>ACTIVE</span>
			</div>
			<div class="profile_card_avatar_wrap">
				<a href="<?php echo htmlspecialchars($userLoggedIn); ?>">
					<img src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/' . $user['profile_pic'])) ? htmlspecialchars($user['profile_pic']) : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="profile_card_avatar" alt="User avatar">
				</a>
			</div>
			<div class="profile_card_meta user_details_left_right">
				<a href="<?php echo htmlspecialchars($userLoggedIn); ?>" class="profile_card_name">
					<?php echo htmlspecialchars($user["first_name"] . " " . $user["last_name"]); ?>
				</a>
				<span class="profile_card_handle">@<?php echo htmlspecialchars($userLoggedIn); ?></span>
				<div class="profile_card_stats">
					<div class="stat_chip tech_stat_chip">
						<span class="stat_label">POSTS</span>
						<span class="stat_num mono_num"><?php echo $user["num_posts"]; ?></span>
					</div>
					<div class="stat_chip tech_stat_chip">
						<span class="stat_label">LIKES</span>
						<span class="stat_num mono_num"><?php echo $user["num_likes"]; ?></span>
					</div>
				</div>
			</div>
		</div>

		<nav class="quick_nav_card modern_card">
			<div class="nav_section_label">NAVIGATION</div>
			<a href="index.php" class="nav_pill"><i class="fa fa-terminal"></i> <span>Feed</span></a>
			<a href="saved.php" class="nav_pill active"><i class="fa fa-bookmark"></i> <span>Saved Posts</span></a>
			<a href="messages.php" class="nav_pill">
				<i class="fa fa-commenting-o"></i> <span>Messages</span>
				<?php if($num_messages > 0) echo '<span class="nav_badge mono_num">' . $num_messages . '</span>'; ?>
			</a>
			<a href="javascript:void(0);" onclick="getDropdownData('<?php echo $userLoggedIn; ?>', 'notification')" class="nav_pill">
				<i class="fa fa-bell-o"></i> <span>Notifications</span>
				<?php if($num_notifications > 0) echo '<span class="nav_badge mono_num">' . $num_notifications . '</span>'; ?>
			</a>
			<a href="friends.php" class="nav_pill">
				<i class="fa fa-users"></i> <span>Friends</span>
			</a>
			<a href="requests.php" class="nav_pill">
				<i class="fa fa-user-plus"></i> <span>Friend Requests</span>
				<?php if($num_requests > 0) echo '<span class="nav_badge mono_num">' . $num_requests . '</span>'; ?>
			</a>
			<a href="settings.php" class="nav_pill"><i class="fa fa-sliders"></i> <span>Settings</span></a>
			<a href="<?php echo htmlspecialchars($userLoggedIn); ?>" class="nav_pill"><i class="fa fa-id-badge"></i> <span>My Profile</span></a>
		</nav>
	</aside>

	<!-- Center Column: Saved Posts Header & Stream -->
	<main class="feed_center_column">
		<div class="saved_hero_card modern_card">
			<div class="saved_hero_top">
				<div class="saved_icon_wrap">
					<i class="fa fa-bookmark"></i>
				</div>
				<div class="saved_hero_text">
					<h2 class="saved_hero_title">Saved Posts</h2>
					<p class="saved_hero_sub">Your personal collection of bookmarked posts</p>
				</div>
			</div>
			<div class="saved_meta_chips">
				<span class="saved_chip"><i class="fa fa-bookmark"></i> <span id="saved_posts_counter"><?php echo $total_saved; ?></span> saved posts</span>
				<a href="index.php" class="saved_back_btn"><i class="fa fa-arrow-left"></i> Back to Main Feed</a>
			</div>
		</div>

		<div class="posts_area">
			<?php 
			$post_obj = new Post($con, $userLoggedIn);
			$post_obj->loadSavedPosts(['page' => 1], 10);
			?>
		</div>
		<img id="loading" src="assets/images/icons/loading.gif" alt="Loading posts..." style="display:none;">
	</main>

	<!-- Right Column: Trending & Community Widgets -->
	<aside class="feed_right_column">
		<div class="trends_card modern_card trends_details column">
			<h4 class="card_header_title"><i class="fa fa-bolt" style="color:var(--primary);"></i> Trending Topics</h4>
			<div class="trends_list trends">
				<?php 
				$query = mysqli_query($con, "SELECT * FROM trends ORDER BY hits DESC LIMIT 9");
				foreach ($query as $row) {
					$word = $row['title'];
					$c_tag = ltrim($word, '#');
					$word_dot = strlen($word) >= 14 ? "..." : "";
					$trimmed_word = str_split($word, 14)[0];
					echo "<a href='hashtag.php?tag=" . urlencode($c_tag) . "' class='trend_item' title='View #" . htmlspecialchars($c_tag) . " posts'>
							<span class='trend_tag'>#" . htmlspecialchars($trimmed_word . $word_dot) . "</span>
							<span class='trend_hits mono_num'>" . $row['hits'] . " posts</span>
						  </a>";
				}
				?>
			</div>
		</div>

		<div class="community_card modern_card">
			<h4 class="card_header_title"><i class="fa fa-compass" style="color:var(--accent-cyan);"></i> Explore</h4>
			<p class="community_desc">Connect with friends, share stories, and explore what is happening around you.</p>
			<a href="search.php" class="explore_btn"><i class="fa fa-search"></i> Find People</a>
			<div class="footer_links">
				<span>Privacy</span> &middot; <span>Terms</span> &middot; <span>Cookies</span> &middot; <span>hapifyMe &copy; 2026</span>
			</div>
		</div>
	</aside>
</div><!-- .feed_container -->

<script>
var userLoggedIn = '<?php echo $userLoggedIn; ?>';

$(document).ready(function() {
	var inProgress = false;

	$(window).scroll(function() {
		var page = $('.posts_area').find('.nextPage').val();
		var noMorePosts = $('.posts_area').find('.noMorePosts').val();

		if (!inProgress && window.pageYOffset > 50 && (window.innerHeight + window.pageYOffset >= document.body.offsetHeight - 300) && noMorePosts === 'false') {
			inProgress = true;
			$('#loading').show();

			$.ajax({
				url: "includes/handlers/ajax_load_saved_posts.php",
				type: "POST",
				data: "page=" + page + "&userLoggedIn=" + encodeURIComponent(userLoggedIn),
				cache: false,
				success: function(response) {
					$('.posts_area').find('.nextPage').remove();
					$('.posts_area').find('.noMorePosts').remove();
					$('#loading').hide();
					$('.posts_area').append(response);
					inProgress = false;
				}
			});
		}
		return false;
	});
});
</script>

</div><!-- .wrapper -->
</body>
</html>
