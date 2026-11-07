<?php
class Message {
	private $user_obj;
	private $con;

	public function __construct($con, $user){
		$this->con = $con;
		$this->user_obj = new User($con, $user);
	}

	public function getMostRecentUser() {
		$userLoggedIn = $this->user_obj->getUsername();

		$query = mysqli_query($this->con, "SELECT user_to, user_from FROM messages WHERE user_to='$userLoggedIn' OR user_from='$userLoggedIn' ORDER BY id DESC LIMIT 1");

		if(mysqli_num_rows($query) == 0)
			return false;

		$row = mysqli_fetch_array($query);
		$user_to = $row['user_to'];
		$user_from = $row['user_from'];

		if($user_to != $userLoggedIn)
			return $user_to;
		else 
			return $user_from;

	}

	public function sendMessage($user_to, $body, $date) {

		if($body != "") {
			$userLoggedIn = $this->user_obj->getUsername();
			$query = mysqli_query($this->con, "INSERT INTO messages VALUES(default, '$user_to', '$userLoggedIn', '$body', '$date', 'no', 'no', 'no')");
		}
	}

	public function getMessages($otherUser) {
		$userLoggedIn = $this->user_obj->getUsername();
		$data = "";

		$query = mysqli_query($this->con, "UPDATE messages SET opened='yes' WHERE user_to='$userLoggedIn' AND user_from='$otherUser'");

		$get_messages_query = mysqli_query($this->con, "SELECT * FROM messages WHERE (user_to='$userLoggedIn' AND user_from='$otherUser') OR (user_from='$userLoggedIn' AND user_to='$otherUser') ORDER BY id ASC");

		$last_date = null;
		$today = date("Y-m-d");
		$yesterday = date("Y-m-d", strtotime("-1 day"));

		while($row = mysqli_fetch_array($get_messages_query)) {
			$user_to = $row['user_to'];
			$user_from = $row['user_from'];
			$body = $row['body'];
			$id = $row['id'];
			$date = $row['date'] ?? null;

			// Date separator grouping
			if(!empty($date)) {
				$msg_date = date("Y-m-d", strtotime($date));
				if($msg_date !== $last_date) {
					if($msg_date === $today) {
						$date_label = "Today";
					} elseif($msg_date === $yesterday) {
						$date_label = "Yesterday";
					} else {
						$date_label = date("M j, Y", strtotime($date));
					}
					$data .= "<div class='chat_date_divider'><span>" . htmlspecialchars($date_label) . "</span></div>";
					$last_date = $msg_date;
				}
				$time_formatted = date("g:i A", strtotime($date));
			} else {
				$time_formatted = "";
			}

			$is_incoming = ($user_to == $userLoggedIn);
			$direction_class = $is_incoming ? "incoming" : "outgoing";
			$bubble_id = $is_incoming ? "green" : "blue";

			// Sanitize body and auto-link URLs
			$clean_body = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
			$url_pattern = '/(https?:\/\/[^\s<]+)/i';
			$formatted_body = preg_replace($url_pattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="chat_link">$1</a>', $clean_body);

			$button = "<span class='deleteButton' onclick='deleteMessage($id, this)' title='Delete message'><i class='fa fa-times'></i></span>";
			$status_html = "";
			if(!$is_incoming) {
				$is_seen = (isset($row['opened']) && $row['opened'] == 'yes');
				$status_html = $is_seen 
					? "<span class='message_status_icon seen' title='Seen'><i class='fa fa-check-circle'></i></span>"
					: "<span class='message_status_icon delivered' title='Delivered'><i class='fa fa-check'></i></span>";
			}

			$data .= "<div class='message_row message_row_{$direction_class}' data-msg-id='{$id}'>
						<div class='message {$direction_class}' id='{$bubble_id}'>
							$button
							<div class='message_text'>$formatted_body</div>
							<div class='message_meta'>" . (!empty($time_formatted) ? "<span class='message_time'>$time_formatted</span>" : "") . "$status_html</div>
						</div>
					  </div>";
		}

		if(empty($data)) {
			$other_user_obj = new User($this->con, $otherUser);
			$name = htmlspecialchars($other_user_obj->getFirstAndLastName());
			$data = "<div class='chat_empty_state'>
						<div class='chat_empty_icon'><i class='fa fa-comments-o'></i></div>
						<h4 class='chat_empty_title'>No messages yet</h4>
						<p class='chat_empty_text'>Send a message below to start your conversation with $name!</p>
					 </div>";
		}

		return $data;
	}

	public function getLatestMessage($userLoggedIn, $user2) {
		$details_array = array();

		$query = mysqli_query($this->con, "SELECT body, user_to, date FROM messages WHERE (user_to='$userLoggedIn' AND user_from='$user2') OR (user_to='$user2' AND user_from='$userLoggedIn') ORDER BY id DESC LIMIT 1");

		$row = mysqli_fetch_array($query);
		$sent_by = ($row['user_to'] == $userLoggedIn) ? "They said: " : "You said: ";

		//Timeframe
		$date_time_now = date("Y-m-d H:i:s");
		$start_date = new DateTime($row['date']); //Time of post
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

		array_push($details_array, $sent_by);
		array_push($details_array, $row['body']);
		array_push($details_array, $time_message);

		return $details_array;
	}

	public function getConvos($active_user = "") {
		$userLoggedIn = $this->user_obj->getUsername();
		$return_string = "";
		$convos = array();

		$query = mysqli_query($this->con, "SELECT user_to, user_from FROM messages WHERE user_to='$userLoggedIn' OR user_from='$userLoggedIn' ORDER BY id DESC");

		while($row = mysqli_fetch_array($query)) {
			$user_to_push = ($row['user_to'] != $userLoggedIn) ? $row['user_to'] : $row['user_from'];

			if(!in_array($user_to_push, $convos)) {
				array_push($convos, $user_to_push);
			}
		}

		if(empty($convos)) {
			return "<div class='no_convos_msg' style='padding:30px 20px; text-align:center; color:var(--text-muted);'>
						<i class='fa fa-comments-o' style='font-size:32px; color:var(--text-light); margin-bottom:10px; display:block;'></i>
						<p style='margin:0; font-size:13px;'>No conversations yet.</p>
					</div>";
		}

		foreach($convos as $username) {
			$user_found_obj = new User($this->con, $username);
			$latest_message_details = $this->getLatestMessage($userLoggedIn, $username);

			$dots = (strlen($latest_message_details[1]) >= 30) ? "..." : "";
			$split = substr($latest_message_details[1], 0, 30) . $dots; 

			$is_active = ($active_user !== "" && $username === $active_user) ? "active_convo" : "";
			$name_attr = htmlspecialchars(strtolower($user_found_obj->getFirstAndLastName()), ENT_QUOTES, 'UTF-8');
			$uname_attr = htmlspecialchars(strtolower($username), ENT_QUOTES, 'UTF-8');

			$return_string .= "<a href='messages.php?u=$username' class='dropdown_msg_link $is_active' data-name='$name_attr' data-username='$uname_attr'> 
								<div class='user_found_messages'>
									<div class='convo_avatar_wrap'>
										<img src='" . $user_found_obj->getProfilePic() . "' class='dropdown_msg_avatar' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
									</div>
									<div class='dropdown_msg_content'>
										<div class='dropdown_msg_top'>
											<span class='dropdown_msg_author'>" . htmlspecialchars($user_found_obj->getFirstAndLastName()) . "</span>
											<span class='dropdown_msg_time'>" . htmlspecialchars($latest_message_details[2]) . "</span>
										</div>
										<p class='dropdown_msg_text'><span class='dropdown_msg_prefix'>" . htmlspecialchars($latest_message_details[0]) . "</span>" . htmlspecialchars($split) . "</p>
									</div>
								</div>
								</a>";
		}

		return $return_string;
	}

	public function getConvosDropdown($data, $limit) {

		$page = $data['page'];
		$userLoggedIn = $this->user_obj->getUsername();
		$return_string = "";
		$convos = array();

		if($page == 1)
			$start = 0;
		else 
			$start = ($page - 1) * $limit;

		$set_viewed_query = mysqli_query($this->con, "UPDATE messages SET viewed='yes' WHERE user_to='$userLoggedIn'");

		$query = mysqli_query($this->con, "SELECT user_to, user_from FROM messages WHERE user_to='$userLoggedIn' OR user_from='$userLoggedIn' ORDER BY id DESC");

		while($row = mysqli_fetch_array($query)) {
			$user_to_push = ($row['user_to'] != $userLoggedIn) ? $row['user_to'] : $row['user_from'];

			if(!in_array($user_to_push, $convos)) {
				array_push($convos, $user_to_push);
			}
		}

		$num_iterations = 0; //Number of messages checked 
		$count = 1; //Number of messages posted

		foreach($convos as $username) {

			if($num_iterations++ < $start)
				continue;

			if($count > $limit)
				break;
			else 
				$count++;


			$is_unread_query = mysqli_query($this->con, "SELECT opened FROM messages WHERE user_to='$userLoggedIn' AND user_from='$username' ORDER BY id DESC");
			$row = mysqli_fetch_array($is_unread_query);
			$style = (isset($row['opened']) && $row['opened'] == 'no') ? "background-color: #DDEDFF;" : "";


			$user_found_obj = new User($this->con, $username);
			$latest_message_details = $this->getLatestMessage($userLoggedIn, $username);

			$dots = (strlen($latest_message_details[1]) >= 12) ? "..." : "";
			$split = str_split($latest_message_details[1], 12);
			$split = $split[0] . $dots; 

			$is_unread = (isset($row['opened']) && $row['opened'] == 'no');
			$unread_class = $is_unread ? "unread_msg_item" : "";

			$return_string .= "<a href='messages.php?u=$username' class='dropdown_msg_link $unread_class'> 
								<div class='user_found_messages'>
									<img src='" . $user_found_obj->getProfilePic() . "' class='dropdown_msg_avatar' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
									<div class='dropdown_msg_content'>
										<div class='dropdown_msg_top'>
											<span class='dropdown_msg_author'>" . htmlspecialchars($user_found_obj->getFirstAndLastName()) . "</span>
											<span class='dropdown_msg_time'>" . htmlspecialchars($latest_message_details[2]) . "</span>
										</div>
										<p class='dropdown_msg_text'><span class='dropdown_msg_prefix'>" . htmlspecialchars($latest_message_details[0]) . "</span>" . htmlspecialchars($split) . "</p>
									</div>
								</div>
								</a>";
		}


		//If posts were loaded
		if($count > $limit)
			$return_string .= "<input type='hidden' class='nextPageDropdownData' value='" . ($page + 1) . "'><input type='hidden' class='noMoreDropdownData' value='false'>";
		else 
			$return_string .= "<input type='hidden' class='noMoreDropdownData' value='true'> <p style='text-align: center;'>No more messages to load!</p>";

		return $return_string;
	}

	public function getUnreadNumber() {
		$userLoggedIn = $this->user_obj->getUsername();
		$query = mysqli_query($this->con, "SELECT * FROM messages WHERE viewed='no' AND user_to='$userLoggedIn'");
		return mysqli_num_rows($query);
	}

}

?>