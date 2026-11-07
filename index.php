<?php 
include("includes/header.php");

if(isset($_POST['post'])){

	$uploadOk = 1;
	$imageName = isset($_FILES['fileToUpload']['name']) ? $_FILES['fileToUpload']['name'] : '';
	$errorMessage = "";

	if($imageName != "") {
		$targetDir = "assets/images/posts/";
		$imageName = $targetDir . uniqid() . basename($imageName);
		$imageFileType = pathinfo($imageName, PATHINFO_EXTENSION);

		if($_FILES['fileToUpload']['size'] > 10000000) {
			$errorMessage = "Sorry your file is too large";
			$uploadOk = 0;
		}

		if(strtolower($imageFileType) != "jpeg" && strtolower($imageFileType) != "png" && strtolower($imageFileType) != "jpg") {
			$errorMessage = "Sorry, only jpeg, jpg and png files are allowed";
			$uploadOk = 0;
		}

		if($uploadOk) {
			
			if(move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $imageName)) {
				//image uploaded okay
			}
			else {
				//image did not upload
				$uploadOk = 0;
			}
		}

	}

	if($uploadOk) {
		$post = new Post($con, $userLoggedIn);
		$pollData = null;
		if (!empty($_POST['poll_question']) && !empty($_POST['poll_options']) && is_array($_POST['poll_options'])) {
			$clean_options = array_filter(array_map('trim', $_POST['poll_options']));
			if (count($clean_options) >= 2) {
				$pollData = [
					'question' => trim($_POST['poll_question']),
					'options' => array_values($clean_options)
				];
			}
		}
		$post->submitPost($_POST['post_text'], 'none', $imageName, $pollData);
	}
	else {
		echo "<div style='text-align:center;' class='alert alert-danger'>
				$errorMessage
			</div>";
	}

}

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
					<a href="<?php echo $userLoggedIn; ?>" class="avatar_pulse_wrap">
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
						<a href="friends.php" class="stat_chip tech_stat_chip" style="text-decoration:none;" title="View My Friends">
							<span class="stat_label">FRIENDS</span>
							<span class="stat_num mono_num"><?php 
								$logged_user_obj = new User($con, $userLoggedIn);
								echo count($logged_user_obj->getFriendsList()); 
							?></span>
						</a>
					</div>
				</div>
			</div>

			<nav class="quick_nav_card modern_card">
				<div class="nav_section_label">NAVIGATION</div>
				<a href="index.php" class="nav_pill active"><i class="fa fa-terminal"></i> <span>Feed</span></a>
				<a href="saved.php" class="nav_pill"><i class="fa fa-bookmark-o"></i> <span>Saved Posts</span></a>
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
				<a href="<?php echo $userLoggedIn; ?>" class="nav_pill"><i class="fa fa-id-badge"></i> <span>My Profile</span></a>
			</nav>
		</aside>

		<!-- Center Column: Post Composer & Feed Stream -->
		<main class="feed_center_column">
			<div class="composer_card modern_card">
				<form class="post_form modern_post_form" action="index.php" method="POST" enctype="multipart/form-data">
					<div class="composer_top">
						<img class="composer_avatar" src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/' . $user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" alt="<?php echo htmlspecialchars($user['first_name']); ?>">
						<div class="composer_input_box">
							<textarea name="post_text" id="post_text" placeholder="What's happening, <?php echo htmlspecialchars($user['first_name']); ?>?" rows="2"></textarea>
						</div>
					</div>

					<!-- Live Image Preview Container -->
					<div id="image_preview_wrapper" class="image_preview_wrapper" style="display: none;">
						<div class="image_preview_inner">
							<img id="image_preview" src="" alt="Selected attachment preview">
							<button type="button" id="remove_image_btn" class="remove_image_btn" title="Remove image">&times;</button>
						</div>
						<div id="preview_filename" class="preview_filename"></div>
					</div>

					
					<!-- Poll Creator Box -->
					<div class="composer_poll_box" id="composer_poll_box" style="display:none;">
						<div class="poll_box_header">
							<span><i class="fa fa-bar-chart"></i> Create a Poll</span>
							<button type="button" id="close_poll_btn" class="poll_close_btn" title="Remove poll"><i class="fa fa-times"></i></button>
						</div>
						<div class="poll_input_wrap">
							<input type="text" name="poll_question" id="poll_question" class="poll_field" placeholder="Ask a question..." maxlength="255">
						</div>
						<div class="poll_options_list" id="poll_options_list">
							<div class="poll_opt_item">
								<input type="text" name="poll_options[]" class="poll_field poll_opt_input" placeholder="Option 1" maxlength="200">
							</div>
							<div class="poll_opt_item">
								<input type="text" name="poll_options[]" class="poll_field poll_opt_input" placeholder="Option 2" maxlength="200">
							</div>
						</div>
						<div class="poll_box_footer">
							<button type="button" id="add_poll_option_btn" class="btn_add_poll_opt"><i class="fa fa-plus"></i> Add option (max 4)</button>
							<span class="poll_length_badge"><i class="fa fa-clock-o"></i> 7 days</span>
						</div>
					</div>
					<div class="composer_bottom">
						<div class="composer_actions">
							<input type="file" name="fileToUpload" id="fileToUpload" accept="image/jpeg,image/png,image/jpg" style="display:none;">
							<label for="fileToUpload" class="composer_action_btn" title="Add a Photo">
								<i class="fa fa-picture-o"></i> <span>Photo</span>
							</label>
							<div class="emoji_picker_wrapper">
								<button type="button" id="emoji_picker_btn" class="composer_action_btn" title="Insert Emoji">
									<i class="fa fa-smile-o"></i> <span>Emoji</span>
								</button>
								<div id="emoji_picker_popover" class="emoji_picker_popover" style="display:none;">
									<div class="emoji_picker_header">
										<input type="text" id="emoji_search_input" placeholder="Search emojis..." autocomplete="off">
									</div>
									<div class="emoji_category_tabs">
										<button type="button" class="emoji_tab active" data-cat="smileys" title="Smiley faces">😀</button>
										<button type="button" class="emoji_tab" data-cat="gestures" title="Gestures & People">👍</button>
										<button type="button" class="emoji_tab" data-cat="hearts" title="Hearts & Love">❤️</button>
										<button type="button" class="emoji_tab" data-cat="celebration" title="Celebration & Fun">🎉</button>
										<button type="button" class="emoji_tab" data-cat="nature" title="Animals & Nature">🐶</button>
										<button type="button" class="emoji_tab" data-cat="food" title="Food & Drink">🍕</button>
									</div>
									<div class="emoji_picker_grid" id="emoji_picker_grid"></div>
								</div>
							</div>
							<button type="button" id="poll_toggle_btn" class="composer_action_btn" title="Create a Poll">
								<i class="fa fa-bar-chart"></i> <span>Poll</span>
							</button>
						</div>
						<div class="composer_submit_area">
							<span id="char_counter" class="char_counter">0 / 280</span>
							<button type="submit" name="post" id="post_button" class="post_submit_btn">
								<i class="fa fa-paper-plane"></i> <span>Post</span>
							</button>
						</div>
					</div>
				</form>
			</div>

			<div class="posts_area">
				<?php 
				$post_obj = new Post($con, $userLoggedIn);
				$post_obj->loadPostsFriends(['page' => 1], 10);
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
						$clean_tag = ltrim($word, '#');
						$word_dot = strlen($word) >= 14 ? "..." : "";
						$trimmed_word = str_split($word, 14)[0];
						echo "<a href='hashtag.php?tag=" . urlencode($clean_tag) . "' class='trend_item' title='View #" . htmlspecialchars($clean_tag) . " posts'>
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
					url: "includes/handlers/ajax_load_posts.php",
					type: "POST",
					data: "page=" + page + "&userLoggedIn=" + userLoggedIn,
					cache: false,
					success: function(response) {
						$('.posts_area').find('.nextPage').remove();
						$('.posts_area').find('.noMorePosts').remove();
						$('#loading').hide();
						$('.posts_area').append(response);
						inProgress = false;
					},
					error: function() {
						inProgress = false;
						$('#loading').hide();
					}
				});
			}
		});
	});

	</script>




	</div>
</body>
</html>