<?php
include("../../config/config.php");
include("../../includes/classes/User.php");

$rawQuery = trim($_POST['query'] ?? '');
$userLoggedIn = $_SESSION['username'] ?? ($_POST['userLoggedIn'] ?? '');

if (empty($rawQuery) || empty($userLoggedIn)) {
	exit();
}

$query = mysqli_real_escape_string($con, $rawQuery);
$userLoggedIn = mysqli_real_escape_string($con, $userLoggedIn);
$user_obj = new User($con, $userLoggedIn);

$names = preg_split('/\s+/', $query);

// If query contains an underscore or '@', treat as username search
if (strpos($query, '_') !== false || strpos($query, '@') !== false) {
	$cleanUsername = str_replace('@', '', $query);
	$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE username LIKE '$cleanUsername%' AND user_closed='no' LIMIT 8");
} else if (count($names) >= 2) {
	$firstName = mysqli_real_escape_string($con, $names[0]);
	$lastName  = mysqli_real_escape_string($con, $names[1]);
	$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$firstName%' AND last_name LIKE '$lastName%') AND user_closed='no' LIMIT 8");
} else {
	$name = mysqli_real_escape_string($con, $names[0]);
	$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$name%' OR last_name LIKE '$name%' OR username LIKE '$name%') AND user_closed='no' LIMIT 8");
}

$num_results = mysqli_num_rows($usersReturnedQuery);

if ($num_results === 0) {
	echo "<div class='live_search_empty'>
			<i class='fa fa-search-minus'></i>
			<span>No users found for \"<strong>" . htmlspecialchars($rawQuery) . "</strong>\"</span>
		  </div>";
	exit();
}

while ($row = mysqli_fetch_assoc($usersReturnedQuery)) {
	$username   = htmlspecialchars($row['username']);
	$first_name = htmlspecialchars($row['first_name']);
	$last_name  = htmlspecialchars($row['last_name']);
	$pic = (!empty($row['profile_pic']) && file_exists(__DIR__ . '/../../' . $row['profile_pic'])) 
	       ? htmlspecialchars($row['profile_pic']) 
	       : 'assets/images/profile_pics/defaults/head_deep_blue.png';

	$mutual_badge = "";
	if ($row['username'] !== $userLoggedIn) {
		$mutual_count = $user_obj->getMutualFriends($row['username']);
		if ($mutual_count > 0) {
			$mutual_badge = "<span class='live_search_mutual'><i class='fa fa-users'></i> " . $mutual_count . " mutual</span>";
		}
	} else {
		$mutual_badge = "<span class='live_search_you_badge'>You</span>";
	}

	echo "<a href='{$username}' class='live_search_link'>
			<div class='live_search_row'>
				<div class='live_search_avatar_wrap'>
					<img src='{$pic}' class='live_search_avatar' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\" alt='{$first_name}'>
				</div>
				<div class='live_search_meta'>
					<div class='live_search_name'>{$first_name} {$last_name}</div>
					<div class='live_search_sub'>
						<span class='live_search_handle'>@{$username}</span>
						{$mutual_badge}
					</div>
				</div>
				<i class='fa fa-chevron-right live_search_arrow'></i>
			</div>
		  </a>";
}
?>
