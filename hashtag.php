<?php
include("includes/header.php");

$raw_tag = trim($_GET['tag'] ?? '');
$clean_tag = ltrim($raw_tag, '#');
$clean_tag_sql = mysqli_real_escape_string($con, $clean_tag);

// Calculate total posts count for this hashtag
$count_query = mysqli_query($con, "SELECT COUNT(*) as total FROM posts WHERE deleted='no' AND (body LIKE '%#$clean_tag_sql %' OR body LIKE '%#$clean_tag_sql<%' OR body LIKE '%#$clean_tag_sql' OR body LIKE '%#$clean_tag_sql\r\n%' OR body LIKE '%#$clean_tag_sql\n%')");
$count_row = mysqli_fetch_assoc($count_query);
$total_posts = (int)($count_row['total'] ?? 0);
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
			<a href="index.php" class="nav_pill"><i class="fa fa-arrow-left"></i> <span>Main Feed</span></a>
			<a href="saved.php" class="nav_pill"><i class="fa fa-bookmark-o"></i> <span>Saved Posts</span></a>
			<a href="search.php" class="nav_pill"><i class="fa fa-compass"></i> <span>Explore People</span></a>
			<a href="friends.php" class="nav_pill"><i class="fa fa-users"></i> <span>Friends</span></a>
			<a href="<?php echo htmlspecialchars($userLoggedIn); ?>" class="nav_pill"><i class="fa fa-id-badge"></i> <span>My Profile</span></a>
		</nav>
	</aside>

	<!-- Center Column: Hashtag Header & Post Stream -->
	<main class="feed_center_column">
		<div class="hashtag_hero_card modern_card">
			<div class="hashtag_hero_top">
				<div class="hashtag_icon_wrap">
					<i class="fa fa-hashtag"></i>
				</div>
				<div class="hashtag_hero_text">
					<h2 class="hashtag_hero_title">#<?php echo htmlspecialchars($clean_tag); ?></h2>
					<p class="hashtag_hero_sub">Exploring posts tagged with <strong>#<?php echo htmlspecialchars($clean_tag); ?></strong></p>
				</div>
			</div>
			<div class="hashtag_meta_chips">
				<span class="hashtag_chip"><i class="fa fa-clone"></i> <?php echo $total_posts; ?> posts</span>
				<a href="index.php" class="hashtag_back_btn"><i class="fa fa-arrow-left"></i> Back to Main Feed</a>
			</div>
		</div>

		<div class="posts_area">
			<?php 
			$post_obj = new Post($con, $userLoggedIn);
			$post_obj->loadHashtagPosts($clean_tag, ['page' => 1], 10);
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
					$active_cls = (strtolower($c_tag) === strtolower($clean_tag)) ? "active_trend" : "";
					echo "<a href='hashtag.php?tag=" . urlencode($c_tag) . "' class='trend_item $active_cls' title='View #" . htmlspecialchars($c_tag) . " posts'>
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
var hashtag = '<?php echo htmlspecialchars($clean_tag, ENT_QUOTES); ?>';

$(document).ready(function() {
	var inProgress = false;

	$(window).scroll(function() {
		var page = $('.posts_area').find('.nextPage').val();
		var noMorePosts = $('.posts_area').find('.noMorePosts').val();

		if (!inProgress && window.pageYOffset > 50 && (window.innerHeight + window.pageYOffset >= document.body.offsetHeight - 300) && noMorePosts === 'false') {
			inProgress = true;
			$('#loading').show();

			$.ajax({
				url: "includes/handlers/ajax_load_hashtag_posts.php",
				type: "POST",
				data: "page=" + page + "&userLoggedIn=" + userLoggedIn + "&tag=" + encodeURIComponent(hashtag),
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
