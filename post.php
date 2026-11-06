<?php  
include("includes/header.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>

<div class="feed_container">
	<aside class="feed_left_column">
		<div class="user_profile_card modern_card user_details column">
			<div class="profile_card_banner tech_banner">
				<div class="banner_grid_overlay"></div>
				<span class="banner_status_pill"><span class="pulse_green_dot"></span>ACTIVE</span>
			</div>
			<div class="profile_card_avatar_wrap">
				<a href="<?php echo $userLoggedIn; ?>">
					<img src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/' . $user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="profile_card_avatar" alt="User avatar">
				</a>
			</div>
			<div class="profile_card_meta user_details_left_right">
				<a href="<?php echo $userLoggedIn; ?>" class="profile_card_name">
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
			<a href="index.php" class="nav_pill"><i class="fa fa-arrow-left"></i> <span>Back to Feed</span></a>
			<a href="saved.php" class="nav_pill"><i class="fa fa-bookmark-o"></i> <span>Saved Posts</span></a>
		</nav>
	</aside>

	<main class="feed_center_column">
		<div class="single_post_wrap">
			<?php 
				$post = new Post($con, $userLoggedIn);
				$post->getSinglePost($id);
			?>
		</div>
	</main>
</div>

</div><!-- .wrapper -->
</body>
</html>
