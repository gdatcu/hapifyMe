<?php
include("includes/header.php");

$user_obj = new User($con, $userLoggedIn);

// Handle friend actions
if (isset($_POST['target_user'])) {
	$target = mysqli_real_escape_string($con, $_POST['target_user']);
	if (isset($_POST['add_friend'])) {
		$user_obj->sendRequest($target);
	} else if (isset($_POST['remove_friend'])) {
		$user_obj->removeFriend($target);
	} else if (isset($_POST['respond_request'])) {
		header("Location: requests.php");
		exit();
	}
}

$query = isset($_GET['q']) ? trim($_GET['q']) : "";
$type = (isset($_GET['type']) && $_GET['type'] == 'username') ? 'username' : 'name';
?>

<div class="search_page_container">
	<!-- Search Header Card -->
	<div class="search_header_card modern_card">
		<h2 class="search_page_title"><i class="fa fa-users" style="color:var(--primary);"></i> Find People</h2>
		<p class="search_page_subtitle">Discover friends, colleagues, and creators across hapifyMe.</p>

		<form action="search.php" method="GET" class="search_page_form">
			<div class="search_input_wrap">
				<i class="fa fa-search search_icon_inside"></i>
				<input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Search by name or @username..." autocomplete="off" class="search_page_input">
				<input type="hidden" name="type" id="search_type_input" value="<?php echo htmlspecialchars($type); ?>">
				<button type="submit" class="search_page_submit_btn">Search</button>
			</div>

			<div class="search_type_tabs">
				<a href="search.php?q=<?php echo urlencode($query); ?>&type=name" class="search_tab_pill <?php echo ($type == 'name') ? 'active' : ''; ?>">
					<i class="fa fa-user"></i> Full Name
				</a>
				<a href="search.php?q=<?php echo urlencode($query); ?>&type=username" class="search_tab_pill <?php echo ($type == 'username') ? 'active' : ''; ?>">
					<i class="fa fa-at"></i> Username
				</a>
			</div>
		</form>
	</div>

	<!-- Results / Discovery Grid -->
	<div class="search_results_section">
		<?php
		if ($query == "") {
			echo "<div class='section_heading_wrap'>
					<h3 class='section_title'><i class='fa fa-compass' style='color:var(--accent-cyan);'></i> Suggested People to Connect With</h3>
				  </div>";
			$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE username != '$userLoggedIn' AND user_closed='no' ORDER BY num_posts DESC LIMIT 16");
		} else {
			if ($type == "username") {
				$cleanQuery = mysqli_real_escape_string($con, $query);
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE username LIKE '$cleanQuery%' AND user_closed='no' LIMIT 20");
			} else {
				$names = explode(" ", $query);
				$cleanQuery0 = mysqli_real_escape_string($con, $names[0] ?? '');
				if (count($names) >= 2) {
					$cleanQuery1 = mysqli_real_escape_string($con, $names[1] ?? '');
					$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$cleanQuery0%' AND last_name LIKE '$cleanQuery1%') AND user_closed='no'");
				} else {
					$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$cleanQuery0%' OR last_name LIKE '$cleanQuery0%') AND user_closed='no'");
				}
			}

			$count = mysqli_num_rows($usersReturnedQuery);
			echo "<div class='section_heading_wrap'>
					<h3 class='section_title'>Results for <span class='search_query_highlight'>\"" . htmlspecialchars($query) . "\"</span></h3>
					<span class='results_count_badge mono_num'>" . $count . " found</span>
				  </div>";

			if ($count == 0) {
				echo "<div class='no_results_card modern_card'>
						<i class='fa fa-search fa-3x' style='color:var(--text-light); margin-bottom:12px;'></i>
						<h4>No users found</h4>
						<p>We couldn't find anyone matching \"" . htmlspecialchars($query) . "\". Try searching with another name or switch to username search.</p>
					  </div>";
			}
		}
		?>

		<div class="people_cards_grid">
			<?php
			while ($row = mysqli_fetch_array($usersReturnedQuery)) {
				$targetUser = $row['username'];
				if ($targetUser == $userLoggedIn) continue;

				$mutual_friends = $user_obj->getMutualFriends($targetUser);
				$is_friend = $user_obj->isFriend($targetUser);
				$did_receive = $user_obj->didReceiveRequest($targetUser);
				$did_send = $user_obj->didSendRequest($targetUser);

				$pic = (!empty($row['profile_pic']) && file_exists(__DIR__ . '/' . $row['profile_pic'])) ? $row['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png';
			?>
				<div class="person_card modern_card">
					<div class="person_card_top">
						<a href="<?php echo htmlspecialchars($targetUser); ?>">
							<img src="<?php echo htmlspecialchars($pic); ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="person_card_avatar" alt="<?php echo htmlspecialchars($row['first_name']); ?>">
						</a>
						<div class="person_card_info">
							<a href="<?php echo htmlspecialchars($targetUser); ?>" class="person_card_name">
								<?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?>
							</a>
							<span class="person_card_handle">@<?php echo htmlspecialchars($targetUser); ?></span>
							<div class="person_card_stats">
								<span class="person_stat_badge"><i class="fa fa-pencil"></i> <?php echo $row['num_posts']; ?></span>
								<span class="person_stat_badge"><i class="fa fa-heart"></i> <?php echo $row['num_likes']; ?></span>
								<?php if ($mutual_friends > 0): ?>
									<span class="person_stat_badge mutual_badge"><i class="fa fa-users"></i> <?php echo $mutual_friends; ?> mutual</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="person_card_action">
						<form action="" method="POST" class="person_action_form">
							<input type="hidden" name="target_user" value="<?php echo htmlspecialchars($targetUser); ?>">
							<?php
							if ($is_friend) {
								echo '<button type="submit" name="remove_friend" class="person_btn btn_danger"><i class="fa fa-user-times"></i> Remove Friend</button>';
							} else if ($did_receive) {
								echo '<button type="submit" name="respond_request" class="person_btn btn_warning"><i class="fa fa-clock-o"></i> Respond</button>';
							} else if ($did_send) {
								echo '<button type="button" class="person_btn btn_disabled" disabled><i class="fa fa-paper-plane-o"></i> Request Sent</button>';
							} else {
								echo '<button type="submit" name="add_friend" class="person_btn btn_primary"><i class="fa fa-user-plus"></i> Add Friend</button>';
							}
							?>
						</form>
					</div>
				</div>
			<?php } ?>
		</div>
	</div>
</div>

</div></body></html>
