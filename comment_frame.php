<?php  
require 'config/config.php';
include("includes/classes/User.php");
include("includes/classes/Post.php");
include("includes/classes/Notification.php");

if (isset($_SESSION['username'])) {
	$userLoggedIn = $_SESSION['username'];
	$user_details_query = mysqli_query($con, "SELECT * FROM users WHERE username='$userLoggedIn'");
	$user = mysqli_fetch_array($user_details_query);
} else {
	header("Location: login_register.php");
	exit();
}

// Get id of post
$post_id = 0;
if(isset($_GET['post_id'])) {
	$post_id = (int)$_GET['post_id'];
}

$user_query = mysqli_query($con, "SELECT added_by, user_to FROM posts WHERE id='$post_id'");
$row = mysqli_fetch_array($user_query);

$posted_to = $row['added_by'] ?? '';
$user_to = $row['user_to'] ?? '';

// 1. Handle Deleting a Comment (Decrease counter)
if(isset($_POST['delete_comment_id'])) {
	$delete_id = (int)$_POST['delete_comment_id'];
	$check_owner = mysqli_query($con, "SELECT posted_by, posted_to FROM comments WHERE id='$delete_id' AND post_id='$post_id'");
	if($row_del = mysqli_fetch_array($check_owner)) {
		if($row_del['posted_by'] == $userLoggedIn || $row_del['posted_to'] == $userLoggedIn) {
			mysqli_query($con, "UPDATE comments SET removed='yes' WHERE id='$delete_id'");
		}
	}
}

// 2. Handle Posting a Comment (Increase counter)
if(isset($_POST['postComment' . $post_id])) {
	$post_body = trim($_POST['post_body'] ?? '');
	if(!empty($post_body)) {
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

		$get_commenters = mysqli_query($con, "SELECT * FROM comments WHERE post_id='$post_id' AND removed='no'");
		$notified_users = array();
		while($c_row = mysqli_fetch_array($get_commenters)) {
			if($c_row['posted_by'] != $posted_to && $c_row['posted_by'] != $user_to 
				&& $c_row['posted_by'] != $userLoggedIn && !in_array($c_row['posted_by'], $notified_users)) {
				$notification = new Notification($con, $userLoggedIn);
				$notification->insertNotification($post_id, $c_row['posted_by'], "comment_non_owner");
				array_push($notified_users, $c_row['posted_by']);
			}
		}

		// Dispatch mention notification for tagged users in comments
		preg_match_all('/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u', $post_body, $comment_mentions);
		if(!empty($comment_mentions[1])) {
			$unique_c_mentions = array_unique($comment_mentions[1]);
			$c_notif = new Notification($con, $userLoggedIn);
			foreach($unique_c_mentions as $c_user) {
				if($c_user != $userLoggedIn && !in_array($c_user, $notified_users) && $c_user != $posted_to) {
					$user_check = mysqli_query($con, "SELECT username FROM users WHERE username='$c_user' AND user_closed='no'");
					if(mysqli_num_rows($user_check) > 0) {
						$c_notif->insertNotification($post_id, $c_user, "comment_mention");
						$notified_users[] = $c_user;
					}
				}
			}
		}
	}
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<title>Comments</title>
	<link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" />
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
	<style type="text/css">
	* {
		box-sizing: border-box;
		font-family: var(--font-main, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
	}
	body {
		background-color: transparent !important;
		color: var(--text-main, #0f172a);
		margin: 0;
		padding: 8px 12px;
		overflow-x: hidden;
	}
	body::-webkit-scrollbar {
		width: 5px;
	}
	body::-webkit-scrollbar-thumb {
		background: rgba(99, 102, 241, 0.25);
		border-radius: 9999px;
	}
	#comment_form {
		display: flex;
		gap: 10px;
		margin-bottom: 14px;
		align-items: center;
		background: var(--bg-card, #ffffff);
		padding: 6px 6px 6px 14px;
		border-radius: var(--radius-xl, 20px);
		border: 1px solid var(--border-subtle, #e2e8f0);
		box-shadow: 0 1px 3px rgba(0,0,0,0.03);
		transition: border-color 0.15s ease, box-shadow 0.15s ease;
	}
	#comment_form:focus-within {
		border-color: var(--primary, #6366f1);
		box-shadow: 0 0 0 3px var(--primary-glow, rgba(99, 102, 241, 0.15));
	}
	#comment_form textarea {
		flex: 1;
		border: none;
		background: transparent;
		padding: 6px 0;
		font-size: 13.5px;
		color: var(--text-main, #0f172a);
		resize: none;
		min-height: 28px;
		max-height: 100px;
		outline: none;
		line-height: 1.4;
	}
	#comment_form textarea::placeholder {
		color: var(--text-light, #94a3b8);
	}
	.comment_submit_btn {
		background: var(--primary-gradient, linear-gradient(135deg, #6366f1 0%, #4f46e5 100%));
		color: #ffffff;
		border: none;
		border-radius: var(--radius-pill, 9999px);
		padding: 7px 16px;
		font-weight: 700;
		font-size: 12.5px;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		gap: 5px;
		transition: all 0.15s ease;
		box-shadow: 0 2px 6px var(--primary-glow, rgba(99, 102, 241, 0.3));
		flex-shrink: 0;
	}
	.comment_submit_btn:hover {
		transform: translateY(-1px);
		box-shadow: 0 4px 10px var(--primary-glow, rgba(99, 102, 241, 0.4));
	}
	.comments_list {
		display: flex;
		flex-direction: column;
		gap: 8px;
	}
	.comment_section {
		display: flex;
		align-items: flex-start;
		gap: 10px;
		padding: 8px 12px;
		background: var(--bg-card, #ffffff);
		border-radius: var(--radius-lg, 12px);
		border: 1px solid var(--border-subtle, #f1f5f9);
		position: relative;
		transition: background-color 0.15s ease;
	}
	.comment_section:hover {
		background: var(--bg-card-subtle, #f8fafc);
	}
	.comment_avatar {
		width: 32px;
		height: 32px;
		border-radius: 50%;
		object-fit: cover;
		flex-shrink: 0;
		border: 1px solid var(--border-subtle, #e2e8f0);
	}
	.comment_content {
		flex: 1;
		min-width: 0;
	}
	.comment_header {
		display: flex;
		align-items: center;
		gap: 8px;
		margin-bottom: 2px;
	}
	.comment_author {
		font-weight: 700;
		font-size: 13px;
		color: var(--text-main, #0f172a);
		text-decoration: none;
	}
	.comment_author:hover {
		color: var(--primary, #6366f1);
	}
	.comment_time {
		font-size: 11px;
		color: var(--text-light, #94a3b8);
		font-family: var(--font-mono, monospace);
	}
	.comment_body {
		font-size: 13px;
		line-height: 1.45;
		color: var(--text-main, #0f172a);
		word-break: break-word;
	}
	.comment_delete_form {
		margin-left: auto;
		display: flex;
		align-items: center;
	}
	.comment_delete_btn {
		background: transparent;
		border: none;
		color: var(--text-light, #94a3b8);
		font-size: 12px;
		cursor: pointer;
		padding: 2px 6px;
		border-radius: 4px;
		opacity: 0;
		transition: all 0.15s ease;
	}
	.comment_section:hover .comment_delete_btn {
		opacity: 0.8;
	}
	.comment_delete_btn:hover {
		opacity: 1;
		color: #ef4444;
		background: rgba(239, 68, 68, 0.12);
	}
	.no_comments {
		text-align: center;
		padding: 18px 0;
		color: var(--text-light, #94a3b8);
		font-size: 13px;
	}

	[data-theme="dark"] body {
		color: #f1f5f9;
	}
	[data-theme="dark"] #comment_form {
		background: #111827;
		border-color: #1e293b;
	}
	[data-theme="dark"] #comment_form textarea {
		color: #f1f5f9;
	}
	[data-theme="dark"] .comment_section {
		background: #111827;
		border-color: #1e293b;
	}
	[data-theme="dark"] .comment_section:hover {
		background: #172033;
	}
	[data-theme="dark"] .comment_author {
		color: #f1f5f9;
	}
	[data-theme="dark"] .comment_body {
		color: #cbd5e1;
	}
	</style>
</head>
<body>

	<form action="comment_frame.php?post_id=<?php echo $post_id; ?>" id="comment_form" name="postComment<?php echo $post_id; ?>" method="POST">
		<textarea name="post_body" placeholder="Write a comment..." rows="1" required></textarea>
		<button type="submit" name="postComment<?php echo $post_id; ?>" class="comment_submit_btn">
			<i class="fa fa-paper-plane"></i> <span>Post</span>
		</button>
	</form>

	<!-- Load comments -->
	<div class="comments_list">
	<?php  
	$get_comments = mysqli_query($con, "SELECT * FROM comments WHERE post_id='$post_id' AND removed='no' ORDER BY id ASC");
	$count = mysqli_num_rows($get_comments);

	if($count != 0) {
		while($comment = mysqli_fetch_array($get_comments)) {
			$comment_id = $comment['id'];
			$comment_body = Post::formatPostBody(nl2br(htmlspecialchars($comment['post_body'])));
			$c_posted_to = $comment['posted_to'];
			$c_posted_by = $comment['posted_by'];
			$date_added = $comment['date_added'];

			// Timeframe
			$date_time_now = date("Y-m-d H:i:s");
			$start_date = new DateTime($date_added);
			$end_date = new DateTime($date_time_now);
			$interval = $start_date->diff($end_date);
			if($interval->y >= 1) {
				$time_message = ($interval->y == 1) ? "1 year ago" : $interval->y . " years ago";
			} else if ($interval->m >= 1) {
				$time_message = ($interval->m == 1) ? "1 month ago" : $interval->m . " months ago";
			} else if($interval->d >= 1) {
				$time_message = ($interval->d == 1) ? "Yesterday" : $interval->d . " days ago";
			} else if($interval->h >= 1) {
				$time_message = ($interval->h == 1) ? "1 hour ago" : $interval->h . " hours ago";
			} else if($interval->i >= 1) {
				$time_message = ($interval->i == 1) ? "1 minute ago" : $interval->i . " minutes ago";
			} else {
				$time_message = ($interval->s < 30) ? "Just now" : $interval->s . " seconds ago";
			}

			$user_obj = new User($con, $c_posted_by);
			?>
			<div class="comment_section">
				<a href="<?php echo htmlspecialchars($c_posted_by); ?>" target="_parent">
					<img src="<?php echo htmlspecialchars($user_obj->getProfilePic()); ?>" title="<?php echo htmlspecialchars($c_posted_by); ?>" class="comment_avatar" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'">
				</a>
				<div class="comment_content">
					<div class="comment_header">
						<a href="<?php echo htmlspecialchars($c_posted_by); ?>" target="_parent" class="comment_author">
							<?php echo htmlspecialchars($user_obj->getFirstAndLastName()); ?>
						</a>
						<span class="comment_time"><?php echo $time_message; ?></span>

						<?php if($c_posted_by == $userLoggedIn || $posted_to == $userLoggedIn): ?>
							<form method="POST" action="comment_frame.php?post_id=<?php echo $post_id; ?>" class="comment_delete_form" onsubmit="return confirm('Are you sure you want to delete this comment?');">
								<input type="hidden" name="delete_comment_id" value="<?php echo $comment_id; ?>">
								<button type="submit" class="comment_delete_btn" title="Delete comment">
									<i class="fa fa-trash-o"></i>
								</button>
							</form>
						<?php endif; ?>
					</div>
					<div class="comment_body"><?php echo $comment_body; ?></div>
				</div>
			</div>
			<?php
		}
	} else {
		echo '<div class="no_comments">No comments yet. Be the first to comment!</div>';
	}
	?>
	</div>

	<!-- Reactive Parent Counter Sync & Dynamic Height Resizer -->
	<script>
	(function() {
		try {
			if (window.parent && window.parent.document) {
				var counter = window.parent.document.getElementById("comments_count_<?php echo $post_id; ?>");
				if (counter) {
					counter.textContent = "Comments(<?php echo $count; ?>)";
				}
			}
		} catch(e) {}

		function syncFrameHeight() {
			try {
				var frame = window.frameElement;
				if (frame) {
					var h = Math.max(140, document.body.scrollHeight || document.documentElement.scrollHeight);
					frame.style.height = (h + 16) + "px";
				}
			} catch(e) {}
		}
		window.addEventListener('load', syncFrameHeight);
		setTimeout(syncFrameHeight, 80);
	})();
	</script>
</body>
</html>
