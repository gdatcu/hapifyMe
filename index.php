<?php 
include("includes/header.php");

if(isset($_POST['post'])){

	$uploadOk = 1;
	$imageName = $_FILES['fileToUpload']['name'];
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
		$post->submitPost($_POST['post_text'], 'none', $imageName);
	}
	else {
		echo "<div style='text-align:center;' class='alert alert-danger'>
				$errorMessage
			</div>";
	}

}

 ?>
	<div class="feed_container">
		<div class="sidebar_column">
			<div class="user_details column">
				<a href="<?php echo $userLoggedIn; ?>" class="user_profile_avatar_link">
					<img src="<?php echo (!empty($user['profile_pic']) && file_exists($user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" alt="Profile picture">
				</a>

				<div class="user_details_info">
					<a href="<?php echo $userLoggedIn; ?>" class="user_name_link">
						<?php echo htmlspecialchars($user["first_name"] . " " . $user["last_name"]); ?>
					</a>
					<div class="user_stats_badges">
						<span class="user_stat_badge"><i class="fa fa-pencil"></i> Posts: <?php echo $user["num_posts"]; ?></span>
						<span class="user_stat_badge"><i class="fa fa-heart"></i> Likes: <?php echo $user["num_likes"]; ?></span>
					</div>
				</div>
			</div>

			<div class="trends_details column">
				<h4><i class="fa fa-line-chart"></i> Trending Words</h4>
				<div class="trends">
					<?php 
					$query = mysqli_query($con, "SELECT * FROM trends ORDER BY hits DESC LIMIT 9");
					foreach ($query as $row) {
						$word = $row['title'];
						$word_dot = strlen($word) >= 14 ? "..." : "";
						$trimmed_word = str_split($word, 14)[0];
						echo "<span class='trend_tag'>#" . htmlspecialchars($trimmed_word . $word_dot) . "</span>";
					}
					?>
				</div>
			</div>
		</div>

		<div class="main_column column">
			<div class="composer_card">
				<form class="post_form modern_post_form" action="index.php" method="POST" enctype="multipart/form-data">
					<div class="composer_top">
						<img class="composer_avatar" src="<?php echo (!empty($user['profile_pic']) && file_exists($user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" alt="<?php echo htmlspecialchars($user['first_name']); ?>">
						<div class="composer_input_box">
							<textarea name="post_text" id="post_text" placeholder="Got something to say, <?php echo htmlspecialchars($user['first_name']); ?>?" rows="2"></textarea>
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

					<div class="composer_bottom">
						<div class="composer_actions">
							<input type="file" name="fileToUpload" id="fileToUpload" accept="image/jpeg,image/png,image/jpg" style="display:none;">
							<label for="fileToUpload" class="composer_action_btn" title="Add a Photo">
								<i class="fa fa-picture-o"></i> <span>Photo</span>
							</label>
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

			<div class="posts_area"></div>
			<img id="loading" src="assets/images/icons/loading.gif">
		</div>
	</div><!-- .feed_container -->

	<script>
	var userLoggedIn = '<?php echo $userLoggedIn; ?>';

	$(document).ready(function() {

		$('#loading').show();

		//Original ajax request for loading first posts 
		$.ajax({
			url: "includes/handlers/ajax_load_posts.php",
			type: "POST",
			data: "page=1&userLoggedIn=" + userLoggedIn,
			cache:false,

			success: function(data) {
				$('#loading').hide();
				$('.posts_area').html(data);
			}
		});

		$(window).scroll(function() {
			var height = $('.posts_area').height(); //Div containing posts
			var scroll_top = $(this).scrollTop();
			var page = $('.posts_area').find('.nextPage').val();
			var noMorePosts = $('.posts_area').find('.noMorePosts').val();

			if ((document.body.scrollHeight == document.body.scrollTop + window.innerHeight) && noMorePosts == 'false') {
				$('#loading').show();

				var ajaxReq = $.ajax({
					url: "includes/handlers/ajax_load_posts.php",
					type: "POST",
					data: "page=" + page + "&userLoggedIn=" + userLoggedIn,
					cache:false,

					success: function(response) {
						$('.posts_area').find('.nextPage').remove(); //Removes current .nextpage 
						$('.posts_area').find('.noMorePosts').remove(); //Removes current .nextpage 

						$('#loading').hide();
						$('.posts_area').append(response);
					}
				});

			} //End if 

			return false;

		}); //End (window).scroll(function())


	});

	</script>




	</div>
</body>
</html>