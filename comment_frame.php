<html>
<head>
	<title></title>
	<link rel="stylesheet" type="text/css" href="assets/css/style.css">
	<script>
	(function() {
		var savedTheme = localStorage.getItem('hapify_theme');
		if (savedTheme === 'dark') {
			document.documentElement.setAttribute('data-theme', 'dark');
		} else {
			document.documentElement.setAttribute('data-theme', 'light');
		}
	})();
	</script>
</head>
<body>

	<style type="text/css">
	* {
		box-sizing: border-box;
		font-family: var(--font-main, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
	}
	body {
		background-color: transparent !important;
		color: var(--text-main, #0f172a);
		margin: 0;
		padding: 10px 14px;
	}
	#comment_form {
		display: flex;
		gap: 8px;
		margin-bottom: 14px;
		align-items: flex-start;
	}
	#comment_form textarea {
		flex: 1;
		border: 1px solid var(--border-color, #e2e8f0);
		border-radius: 10px;
		padding: 8px 12px;
		font-size: 13px;
		color: var(--text-main, #0f172a);
		background: #ffffff;
		resize: vertical;
		min-height: 38px;
		max-height: 120px;
		outline: none;
		transition: border-color 0.15s ease, box-shadow 0.15s ease;
	}
	#comment_form textarea:focus {
		border-color: var(--primary, #6366f1);
		box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
	}
	#comment_form input[type="submit"] {
		background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
		color: #ffffff;
		border: none;
		border-radius: 10px;
		padding: 8px 16px;
		font-weight: 600;
		font-size: 13px;
		cursor: pointer;
		height: 38px;
		transition: transform 0.15s ease, box-shadow 0.15s ease;
		box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3);
	}
	#comment_form input[type="submit"]:hover {
		transform: translateY(-1px);
		box-shadow: 0 4px 10px rgba(99, 102, 241, 0.4);
	}
	.comment_section {
		display: flex;
		align-items: flex-start;
		gap: 10px;
		padding: 10px 0;
		border-bottom: 1px solid var(--border-color, #f1f5f9);
	}
	.comment_section:last-child {
		border-bottom: none;
	}
	.comment_avatar {
		width: 32px;
		height: 32px;
		border-radius: 50%;
		object-fit: cover;
		flex-shrink: 0;
		border: 1px solid var(--border-color, #e2e8f0);
	}
	.comment_content {
		flex: 1;
		min-width: 0;
	}
	.comment_header {
		display: flex;
		align-items: baseline;
		gap: 8px;
		margin-bottom: 3px;
	}
	.comment_author {
		font-weight: 700;
		font-size: 13px;
		color: var(--text-main, #0f172a);
		text-decoration: none;
	}
	.comment_author:hover {
		color: var(--primary, #6366f1);
		text-decoration: underline;
	}
	.comment_time {
		font-size: 11px;
		color: var(--text-muted, #64748b);
	}
	.comment_body {
		font-size: 13px;
		line-height: 1.4;
		color: var(--text-main, #0f172a);
		word-break: break-word;
	}
	.no_comments {
		text-align: center;
		padding: 16px 0;
		color: var(--text-muted, #64748b);
		font-size: 13px;
	}
	</style>

	<?php  
	require 'config/config.php';
	include("includes/classes/User.php");
	include("includes/classes/Post.php");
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
	<script>
		function toggle() {
			var element = document.getElementById("comment_section");

			if(element.style.display == "block") 
				element.style.display = "none";
			else 
				element.style.display = "block";
		}
	</script>

	<?php  
	//Get id of post
	if(isset($_GET['post_id'])) {
		$post_id = $_GET['post_id'];
	}

	$user_query = mysqli_query($con, "SELECT added_by, user_to FROM posts WHERE id='$post_id'");
	$row = mysqli_fetch_array($user_query);

	$posted_to = $row['added_by'];
	$user_to = $row['user_to'];

	if(isset($_POST['postComment' . $post_id])) {
		$post_body = $_POST['post_body'];
		$post_body = mysqli_escape_string($con, $post_body);
		$date_time_now = date("Y-m-d H:i:s");
		$insert_post = mysqli_query($con, "INSERT INTO comments VALUES (default, '$post_body', '$userLoggedIn', '$posted_to', '$date_time_now', 'no', '$post_id')");

		if($posted_to != $userLoggedIn) {
			$notification = new Notification($con, $userLoggedIn);
			$notification->insertNotification($post_id, $posted_to, "comment");
		}
		
		if($user_to != 'none' && $user_to != $userLoggedIn) {
			$notification = new Notification($con, $userLoggedIn);
			$notification->insertNotification($post_id, $user_to, "profile_comment");
		}


		$get_commenters = mysqli_query($con, "SELECT * FROM comments WHERE post_id='$post_id'");
		$notified_users = array();
		while($row = mysqli_fetch_array($get_commenters)) {

			if($row['posted_by'] != $posted_to && $row['posted_by'] != $user_to 
				&& $row['posted_by'] != $userLoggedIn && !in_array($row['posted_by'], $notified_users)) {

				$notification = new Notification($con, $userLoggedIn);
				$notification->insertNotification($post_id, $row['posted_by'], "comment_non_owner");

				array_push($notified_users, $row['posted_by']);
			}

		}


		echo "<p>Comment Posted! </p>";
	}
	?>
	<form action="comment_frame.php?post_id=<?php echo $post_id; ?>" id="comment_form" name="postComment<?php echo $post_id; ?>" method="POST">
		<textarea name="post_body"></textarea>
		<input type="submit" name="postComment<?php echo $post_id; ?>" value="Post">
	</form>

	<!-- Load comments -->
	<?php  
	$get_comments = mysqli_query($con, "SELECT * FROM comments WHERE post_id='$post_id' ORDER BY id ASC");
	$count = mysqli_num_rows($get_comments);

	if($count != 0) {

		while($comment = mysqli_fetch_array($get_comments)) {

			$comment_body = $comment['post_body'];
			$posted_to = $comment['posted_to'];
			$posted_by = $comment['posted_by'];
			$date_added = $comment['date_added'];
			$removed = $comment['removed'];

			//Timeframe
			$date_time_now = date("Y-m-d H:i:s");
			$start_date = new DateTime($date_added); //Time of post
			$end_date = new DateTime($date_time_now); //Current time
			$interval = $start_date->diff($end_date); //Difference between dates 
			if($interval->y >= 1) {
				if($interval->y == 1)
					$time_message = $interval->y . " year ago"; //1 year ago
				else 
					$time_message = $interval->y . " years ago"; //1+ year ago
			}
			else if ($interval->m >= 1) {
				if($interval->d == 0) {
					$days = " ago";
				}
				else if($interval->d == 1) {
					$days = $interval->d . " day ago";
				}
				else {
					$days = $interval->d . " days ago";
				}


				if($interval->m == 1) {
					$time_message = $interval->m . " month". $days;
				}
				else {
					$time_message = $interval->m . " months". $days;
				}

			}
			else if($interval->d >= 1) {
				if($interval->d == 1) {
					$time_message = "Yesterday";
				}
				else {
					$time_message = $interval->d . " days ago";
				}
			}
			else if($interval->h >= 1) {
				if($interval->h == 1) {
					$time_message = $interval->h . " hour ago";
				}
				else {
					$time_message = $interval->h . " hours ago";
				}
			}
			else if($interval->i >= 1) {
				if($interval->i == 1) {
					$time_message = $interval->i . " minute ago";
				}
				else {
					$time_message = $interval->i . " minutes ago";
				}
			}
			else {
				if($interval->s < 30) {
					$time_message = "Just now";
				}
				else {
					$time_message = $interval->s . " seconds ago";
				}
			}

			$user_obj = new User($con, $posted_by);


			?>
			<div class="comment_section">
				<a href="<?php echo $posted_by?>" target="_parent">
					<img src="<?php echo $user_obj->getProfilePic();?>" title="<?php echo $posted_by; ?>" class="comment_avatar" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'">
				</a>
				<div class="comment_content">
					<div class="comment_header">
						<a href="<?php echo $posted_by?>" target="_parent" class="comment_author">
							<?php echo $user_obj->getFirstAndLastName(); ?>
						</a>
						<span class="comment_time"><?php echo $time_message; ?></span>
					</div>
					<div class="comment_body"><?php echo $comment_body; ?></div>
				</div>
			</div>

			<?php

		}
	}
	else {
		echo '<div class="no_comments">No comments yet.</div>';
	}

	?>






</body>
</html>