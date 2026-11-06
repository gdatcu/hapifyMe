<?php
class User {
	private static $cache = [];
	private $user;
	private $con;
	private $userFound;

	public function __construct($con, $user){
		$this->con = $con;
		if (isset(self::$cache[$user])) {
			$this->user = self::$cache[$user];
		} else {
			$escaped = mysqli_real_escape_string($con, (string)$user);
			$user_details_query = mysqli_query($con, "SELECT * FROM users WHERE username='$escaped'");
			$this->user = mysqli_fetch_array($user_details_query);
			self::$cache[$user] = $this->user;
		}
		$this->userFound = ($this->user !== null && is_array($this->user));
	}

	public static function clearCache() {
		self::$cache = [];
	}

	public function userExists() {
		return $this->userFound;
	}

	public function getUsername() {
		return $this->user['username'] ?? null;
	}

	public function getNumberOfFriendRequests() {
		return $this->getNumberOfFriendRequest();
	}

	public function getNumberOfFriendRequest() {
		if (!$this->userFound) return 0;
		$username = $this->user['username'];
		$query = mysqli_query($this->con, "SELECT id FROM friend_requests WHERE user_to='$username'");
		return mysqli_num_rows($query);
	}

	public function getNumPosts() {
		if (!$this->userFound) return 0;
		return (int)($this->user['num_posts'] ?? 0);
	}

	public function getFirstAndLastName() {
		if (!$this->userFound) return "Unknown User";
		return trim(($this->user['first_name'] ?? '') . " " . ($this->user['last_name'] ?? ''));
	}

	public function getProfilePic() {
		if (!$this->userFound) return "assets/images/profile_pics/defaults/head_deep_blue.png";
		$pic = $this->user['profile_pic'] ?? '';
		if ($pic == '' || !file_exists(__DIR__ . '/../../' . $pic)) {
			return "assets/images/profile_pics/defaults/head_deep_blue.png";
		}
		return $pic;
	}

	public function getFriendArray() {
		if (!$this->userFound) return "";
		return $this->user['friend_array'] ?? "";
	}

	public function isClosed() {
		if (!$this->userFound) return false;
		return ($this->user['user_closed'] ?? '') === 'yes';
	}

	public function isFriend($username_to_check) {
		if (!$this->userFound) return false;
		$usernameComma = "," . $username_to_check . ",";
		return (strstr($this->user['friend_array'] ?? '', $usernameComma) || $username_to_check == $this->user['username']);
	}

	public function didReceiveRequest($user_from) {
		if (!$this->userFound) return false;
		$user_to = $this->user['username'];
		$check_request_query = mysqli_query($this->con, "SELECT * FROM friend_requests WHERE user_to='$user_to' AND user_from='$user_from'");
		return mysqli_num_rows($check_request_query) > 0;
	}

	public function didSendRequest($user_to) {
		if (!$this->userFound) return false;
		$user_from = $this->user['username'];
		$check_request_query = mysqli_query($this->con, "SELECT * FROM friend_requests WHERE user_to='$user_to' AND user_from='$user_from'");
		return mysqli_num_rows($check_request_query) > 0;
	}

	public function cancelRequest($user_to) {
		if (!$this->userFound) return false;
		$user_from = $this->user['username'];
		mysqli_query($this->con, "DELETE FROM friend_requests WHERE user_to='$user_to' AND user_from='$user_from'");
	}

	public function removeFriend($user_to_remove) {
		if (!$this->userFound) return false;
		$logged_in_user = $this->user['username'];

		$query = mysqli_query($this->con, "SELECT friend_array FROM users WHERE username='$user_to_remove'");
		$row = mysqli_fetch_array($query);
		$friend_array_username = $row['friend_array'] ?? '';

		$new_friend_array = str_replace($user_to_remove . ",", "", $this->user['friend_array'] ?? '');
		mysqli_query($this->con, "UPDATE users SET friend_array='$new_friend_array' WHERE username='$logged_in_user'");

		$new_friend_array = str_replace($this->user['username'] . ",", "", $friend_array_username);
		mysqli_query($this->con, "UPDATE users SET friend_array='$new_friend_array' WHERE username='$user_to_remove'");
	}

	public function sendRequest($user_to) {
		if (!$this->userFound) return false;
		$user_from = $this->user['username'];
		mysqli_query($this->con, "INSERT INTO friend_requests VALUES(default, '$user_to', '$user_from')");
	}

	public function getMutualFriends($user_to_check) {
		if (!$this->userFound) return 0;
		$mutualFriends = 0;
		$user_array = $this->user['friend_array'] ?? '';
		$user_array_explode = explode(",", $user_array);

		$query = mysqli_query($this->con, "SELECT friend_array FROM users WHERE username='$user_to_check'");
		$row = mysqli_fetch_array($query);
		$user_to_check_array = $row['friend_array'] ?? '';
		$user_to_check_array_explode = explode(",", $user_to_check_array);

		foreach($user_array_explode as $i) {
			foreach($user_to_check_array_explode as $j) {
				if($i == $j && $i != "") {
					$mutualFriends++;
				}
			}
		}
		return $mutualFriends;
	}

	public function getFriendsList() {
		if (!$this->userFound) return [];
		$friend_array_string = $this->user['friend_array'] ?? '';
		$friend_array_string = trim($friend_array_string, ",");
		if ($friend_array_string === '') return [];
		return array_values(array_filter(explode(",", $friend_array_string)));
	}
}
?>
