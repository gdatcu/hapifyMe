<?php
include("includes/header.php");
?>

<div class="requests_page_container">
	<div class="requests_header_card modern_card">
		<h2 class="requests_title"><i class="fa fa-user-plus" style="color:var(--primary);"></i> Friend Requests</h2>
		<p class="requests_subtitle">Review and respond to connection requests from members.</p>
	</div>

	<div class="requests_list_wrap">
	<?php  
	$query = mysqli_query($con, "SELECT * FROM friend_requests WHERE user_to='$userLoggedIn'");
	if(mysqli_num_rows($query) == 0) {
		echo "<div class='no_requests_card modern_card'>
				<i class='fa fa-user-circle-o fa-3x' style='color:var(--text-light); margin-bottom:12px;'></i>
				<h4>No pending requests</h4>
				<p>You have no friend requests at this time. You're all caught up!</p>
				<a href='search.php' class='requests_explore_btn'><i class='fa fa-search'></i> Find People</a>
			  </div>";
	} else {
		while($row = mysqli_fetch_array($query)) {
			$user_from = $row['user_from'];
			$user_from_obj = new User($con, $user_from);

			if(isset($_POST['accept_request' . $user_from ])) {
				$add_friend_query = mysqli_query($con, "UPDATE users SET friend_array=CONCAT(friend_array, '$user_from,') WHERE username='$userLoggedIn'");
				$add_friend_query = mysqli_query($con, "UPDATE users SET friend_array=CONCAT(friend_array, '$userLoggedIn,') WHERE username='$user_from'");

				$delete_query = mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$userLoggedIn' AND user_from='$user_from'");
				header("Location: requests.php");
				exit();
			}

			if(isset($_POST['ignore_request' . $user_from ])) {
				$delete_query = mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$userLoggedIn' AND user_from='$user_from'");
				header("Location: requests.php");
				exit();
			}

			$pic = (!empty($user_from_obj->getProfilePic()) && file_exists(__DIR__ . '/' . $user_from_obj->getProfilePic())) ? $user_from_obj->getProfilePic() : 'assets/images/profile_pics/defaults/head_deep_blue.png';
			$mutual = $user_from_obj->getMutualFriends($userLoggedIn);
			?>
			<div class="request_card modern_card">
				<div class="request_user_info">
					<a href="<?php echo htmlspecialchars($user_from); ?>">
						<img src="<?php echo htmlspecialchars($pic); ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="request_avatar" alt="<?php echo htmlspecialchars($user_from_obj->getFirstAndLastName()); ?>">
					</a>
					<div class="request_user_meta">
						<a href="<?php echo htmlspecialchars($user_from); ?>" class="request_name"><?php echo htmlspecialchars($user_from_obj->getFirstAndLastName()); ?></a>
						<span class="request_handle">@<?php echo htmlspecialchars($user_from); ?></span>
						<?php if($mutual > 0): ?>
							<span class="request_mutual"><i class="fa fa-users"></i> <?php echo $mutual; ?> mutual friends</span>
						<?php endif; ?>
					</div>
				</div>
				<form action="requests.php" method="POST" class="request_actions_form">
					<input type="submit" name="accept_request<?php echo $user_from; ?>" id="accept_button" class="request_btn btn_accept" value="Accept">
					<input type="submit" name="ignore_request<?php echo $user_from; ?>" id="ignore_button" class="request_btn btn_ignore" value="Ignore">
				</form>
			</div>
			<?php
		}
	}
	?>
	</div>
</div>

</div><!-- .wrapper -->
</body>
</html>
