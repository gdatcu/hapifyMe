<?php
include("includes/header.php");

$username = isset($_GET['username']) ? $_GET['username'] : $userLoggedIn;
$user_obj = new User($con, $username);
$friends = $user_obj->getFriendsList();
?>

<div class="friends_page_container">
	<div class="friends_header_card modern_card">
		<h2 class="friends_title"><i class="fa fa-users" style="color:var(--primary);"></i> Friends of <?php echo htmlspecialchars($user_obj->getFirstAndLastName()); ?></h2>
		<span class="friends_count_badge mono_num"><?php echo count($friends); ?> friends</span>
	</div>

	<div class="friends_cards_grid">
		<?php
		if (count($friends) == 0) {
			echo "<div class='no_friends_card modern_card'><h4>No friends to display yet</h4></div>";
		} else {
			foreach($friends as $friend) {
				$friend_obj = new User($con, $friend);
				$pic = (!empty($friend_obj->getProfilePic()) && file_exists(__DIR__ . '/' . $friend_obj->getProfilePic())) ? $friend_obj->getProfilePic() : 'assets/images/profile_pics/defaults/head_deep_blue.png';
				?>
				<div class="person_card modern_card">
					<div class="person_card_top">
						<a href="<?php echo htmlspecialchars($friend); ?>">
							<img src="<?php echo htmlspecialchars($pic); ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="person_card_avatar" alt="<?php echo htmlspecialchars($friend_obj->getFirstAndLastName()); ?>">
						</a>
						<div class="person_card_info">
							<a href="<?php echo htmlspecialchars($friend); ?>" class="person_card_name">
								<?php echo htmlspecialchars($friend_obj->getFirstAndLastName()); ?>
							</a>
							<span class="person_card_handle">@<?php echo htmlspecialchars($friend); ?></span>
						</div>
					</div>
					<div class="person_card_action">
						<a href="<?php echo htmlspecialchars($friend); ?>" class="person_btn btn_primary"><i class="fa fa-user"></i> View Profile</a>
					</div>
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
