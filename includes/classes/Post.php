<?php
class Post {
	private $user_obj;
	private $con;

	public function __construct($con, $user){
		$this->con = $con;
		$this->user_obj = new User($con, $user);
	}

	public static function formatPostBody($body) {
		// Auto-link #hashtags
		$pattern = '/#([a-zA-Z0-9_]{2,50})/u';
		$body = preg_replace($pattern, '<a href="hashtag.php?tag=$1" class="post_hashtag" onclick="event.stopPropagation();">#$1</a>', $body);

		// Auto-link @mentions (avoiding emails like name@domain.com)
		$mention_pattern = '/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u';
		$body = preg_replace($mention_pattern, '<a href="$1" class="user_mention" target="_parent" onclick="event.stopPropagation();" title="View @$1 profile"><i class="fa fa-at"></i>$1</a>', $body);

		return $body;
	}

	private function getReactionsHtml($id, $userLoggedIn, $likesCount) {
		$chk_liked = mysqli_query($this->con, "SELECT type FROM likes WHERE username='$userLoggedIn' AND post_id='$id'");
		$has_liked = (mysqli_num_rows($chk_liked) > 0);
		$user_react_row = $has_liked ? mysqli_fetch_array($chk_liked) : null;
		$user_react_type = $user_react_row ? ($user_react_row['type'] ?? 'like') : '';

		$react_meta = [
			'like'  => ['emoji' => '👍', 'label' => 'Like',  'color' => '#3b82f6'],
			'love'  => ['emoji' => '❤️', 'label' => 'Love',  'color' => '#ef4444'],
			'haha'  => ['emoji' => '😂', 'label' => 'Haha',  'color' => '#f59e0b'],
			'wow'   => ['emoji' => '😮', 'label' => 'Wow',   'color' => '#eab308'],
			'sad'   => ['emoji' => '😢', 'label' => 'Sad',   'color' => '#38bdf8'],
			'angry' => ['emoji' => '😡', 'label' => 'Angry', 'color' => '#f97316']
		];

		$cur_emoji = (!empty($user_react_type) && isset($react_meta[$user_react_type])) ? $react_meta[$user_react_type]['emoji'] : '👍';
		$cur_label = (!empty($user_react_type) && isset($react_meta[$user_react_type])) ? $react_meta[$user_react_type]['label'] : 'Like';
		$cur_color = (!empty($user_react_type) && isset($react_meta[$user_react_type])) ? $react_meta[$user_react_type]['color'] : '';
		$reacted_cls = $has_liked ? "reacted" : "";

		$top_reacts = mysqli_query($this->con, "SELECT type FROM likes WHERE post_id='$id' GROUP BY type ORDER BY count(*) DESC LIMIT 3");
		$summary_emojis = "";
		while($tr = mysqli_fetch_assoc($top_reacts)) {
			$t = $tr['type'];
			if (isset($react_meta[$t])) {
				$summary_emojis .= $react_meta[$t]['emoji'];
			}
		}

		$summary_html = ($likesCount > 0) ? "<span class='react_badges'>$summary_emojis</span> <span class='react_count'>$likesCount</span>" : "";

		return "<div class='reactions_container' id='reactions_container_$id'>
					<div class='reactions_popover' role='toolbar' aria-label='Choose reaction'>
						<button type='button' class='reaction_btn' title='Like' onclick='submitReaction($id, \"like\", this, event)'>👍</button>
						<button type='button' class='reaction_btn' title='Love' onclick='submitReaction($id, \"love\", this, event)'>❤️</button>
						<button type='button' class='reaction_btn' title='Haha' onclick='submitReaction($id, \"haha\", this, event)'>😂</button>
						<button type='button' class='reaction_btn' title='Wow' onclick='submitReaction($id, \"wow\", this, event)'>😮</button>
						<button type='button' class='reaction_btn' title='Sad' onclick='submitReaction($id, \"sad\", this, event)'>😢</button>
						<button type='button' class='reaction_btn' title='Angry' onclick='submitReaction($id, \"angry\", this, event)'>😡</button>
					</div>

					<button type='button' class='post_like_btn $reacted_cls' id='react_btn_$id' data-current-reaction='$user_react_type' onclick='toggleDefaultReaction($id, this, event)' title='React' style='color:$cur_color;'>
						<span class='react_icon'>$cur_emoji</span>
						<span class='like_count_label'>$cur_label</span>
					</button>

					<span class='reactions_summary' id='reactions_summary_$id'>$summary_html</span>
				</div>";
	}

	public function isPostSaved($id, $username) {
		$check = mysqli_query($this->con, "SELECT id FROM saved_posts WHERE username='$username' AND post_id='$id'");
		return (mysqli_num_rows($check) > 0);
	}

	public function getSaveButtonHtml($id, $userLoggedIn) {
		$is_saved = $this->isPostSaved($id, $userLoggedIn);
		$saved_cls = $is_saved ? "saved" : "";
		$icon = $is_saved ? "fa-bookmark" : "fa-bookmark-o";
		$label = $is_saved ? "Saved" : "Save";
		$title = $is_saved ? "Remove from saved" : "Save post";
		return "<button type='button' class='post_save_btn $saved_cls' data-post-id='$id' onclick='toggleSavePost($id, this, event)' title='$title'>
					<i class='fa $icon'></i> <span>$label</span>
				</button>";
	}

	public function getAuthorActionsHtml($id, $userLoggedIn, $added_by, $pinned = 'no') {
		if ($userLoggedIn === $added_by) {
			$is_pinned = ($pinned === 'yes');
			$pin_title = $is_pinned ? "Unpin from profile" : "Pin to profile";
			$pin_class = $is_pinned ? "post_pin_btn pinned" : "post_pin_btn";
			return "<div class='post_actions_top'>
						<button type='button' class='$pin_class' data-id='$id' onclick='togglePinPost($id, this, event)' title='$pin_title'><i class='fa fa-thumb-tack'></i></button>
						<button type='button' class='edit_button' data-id='$id' onclick='openEditPost($id, event)' title='Edit post'><i class='fa fa-pencil'></i></button>
						<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>
					</div>";
		}
		return "";
	}

	public function getPinnedBadgeHtml($id, $pinned = 'no') {
		$is_pinned = ($pinned === 'yes');
		$style_attr = $is_pinned ? "" : " style='display:none;'";
		return "<div class='pinned_post_badge' id='pinned_badge_$id'$style_attr><i class='fa fa-thumb-tack'></i> <span>Pinned Post</span></div>";
	}
	public function getShareButtonHtml($id, $sharesCount = 0) {
		$shares_label = ($sharesCount > 0) ? " <span class='share_count_num' id='share_count_$id'>($sharesCount)</span>" : "<span class='share_count_num' id='share_count_$id' style='display:none;'></span>";
		return "<button type='button' class='post_share_btn' onclick='openShareModal($id, event)' title='Share post'>
					<i class='fa fa-retweet'></i> <span>Share</span>$shares_label
				</button>";
	}
	public function getViewsCountHtml($id, $views = 0, $isAuthor = false, $likes = 0, $shares = 0, $commentsCount = 0) {
		$views = (int)$views;
		$formatted_views = ($views >= 1000000) ? round($views / 1000000, 1) . 'M' : (($views >= 1000) ? round($views / 1000, 1) . 'K' : $views);
		$author_attr = $isAuthor ? " data-author='1' data-likes='$likes' data-shares='$shares' data-comments='$commentsCount'" : "";
		$title_attr = $isAuthor ? "Total views & engagement metrics" : "Total views";
		return "<span class='post_views_count' id='post_views_$id'$author_attr onclick='showPostAnalytics($id, this, event)' title='$title_attr'>
					<i class='fa fa-eye'></i> <span class='views_num' id='views_num_$id'>$formatted_views</span>
				</span>";
	}


	public function getSharedPostHtml($shared_post_id) {
		$shared_post_id = (int)$shared_post_id;
		if ($shared_post_id <= 0) {
			return "";
		}

		$query = mysqli_query($this->con, "SELECT * FROM posts WHERE id='$shared_post_id'");
		if (mysqli_num_rows($query) == 0) {
			return "<div class='shared_post_card shared_post_deleted'>
						<i class='fa fa-info-circle'></i> This original post is no longer available.
					</div>";
		}

		$orig_row = mysqli_fetch_assoc($query);
		if ($orig_row['deleted'] === 'yes') {
			return "<div class='shared_post_card shared_post_deleted'>
						<i class='fa fa-info-circle'></i> This original post has been deleted.
					</div>";
		}

		$orig_id = (int)$orig_row['id'];
		$orig_author = $orig_row['added_by'];
		$orig_body = self::formatPostBody($orig_row['body']);
		$orig_image = $orig_row['image'] ?? '';

		$user_q = mysqli_query($this->con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$orig_author'");
		$user_row = mysqli_fetch_assoc($user_q);
		$orig_name = htmlspecialchars(($user_row['first_name'] ?? '') . " " . ($user_row['last_name'] ?? ''));
		$orig_pic = (!empty($user_row['profile_pic']) && file_exists(__DIR__ . '/../../' . $user_row['profile_pic'])) ? $user_row['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png';

		$date_time_now = date("Y-m-d H:i:s");
		$start_date = new DateTime($orig_row['date_added']);
		$end_date = new DateTime($date_time_now);
		$interval = $start_date->diff($end_date);
		if($interval->y >= 1) $orig_time = ($interval->y == 1) ? "1 year ago" : $interval->y . " years ago";
		else if ($interval->m >= 1) $orig_time = ($interval->m == 1) ? "1 month ago" : $interval->m . " months ago";
		else if ($interval->d >= 1) $orig_time = ($interval->d == 1) ? "Yesterday" : $interval->d . " days ago";
		else if ($interval->h >= 1) $orig_time = ($interval->h == 1) ? "1 hour ago" : $interval->h . " hours ago";
		else if ($interval->i >= 1) $orig_time = ($interval->i == 1) ? "1 min ago" : $interval->i . " mins ago";
		else $orig_time = "Just now";

		$orig_image_html = "";
		if (!empty($orig_image)) {
			$orig_image_html = "<div class='shared_post_media'><img src='" . htmlspecialchars($orig_image) . "' alt='Attachment'></div>";
		}

		return "<div class='shared_post_card' onclick='window.location.href=\'post.php?id=$orig_id\'; event.stopPropagation();' title='View original post by $orig_name'>
					<div class='shared_post_header'>
						<img src='$orig_pic' class='shared_post_avatar' alt='$orig_name' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
						<div class='shared_post_meta'>
							<span class='shared_post_name'>$orig_name</span>
							<span class='shared_post_handle'>@" . htmlspecialchars($orig_author) . "</span>
							<span class='shared_post_dot'>&middot;</span>
							<span class='shared_post_time'>$orig_time</span>
						</div>
					</div>
					" . (!empty(trim($orig_row['body'])) ? "<div class='shared_post_text'>$orig_body</div>" : "") . "
					$orig_image_html
				</div>";
	}

	public function submitSharePost($rootPostId, $commentary = "") {
		$commentary = strip_tags($commentary);
		$commentary = mysqli_real_escape_string($this->con, $commentary);
		$commentary = str_replace('\r\n', "\n", $commentary);
		$commentary = nl2br($commentary);
		$date_added = date("Y-m-d H:i:s");
		$added_by = $this->user_obj->getUsername();
		$rootPostId = (int)$rootPostId;

		mysqli_query($this->con, "INSERT INTO posts (body, added_by, user_to, date_added, user_closed, deleted, likes, image, edited, has_poll, pinned, shared_post_id, shares) VALUES ('$commentary', '$added_by', 'none', '$date_added', 'no', 'no', 0, '', 'no', 'no', 'no', '$rootPostId', 0)");
		$returned_id = mysqli_insert_id($this->con);

		// Update post count for user
		$num_posts = $this->user_obj->getNumPosts();
		$num_posts++;
		mysqli_query($this->con, "UPDATE users SET num_posts='$num_posts' WHERE username='$added_by'");

		// Extract and calculate trends for #hashtags
		preg_match_all('/#([a-zA-Z0-9_]{2,50})/u', $commentary, $hash_matches);
		if (!empty($hash_matches[1])) {
			foreach ($hash_matches[1] as $htag) {
				$this->calculateTrend($htag);
			}
		}

		// Extract and dispatch notifications for @mentions
		preg_match_all('/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u', $commentary, $mention_matches);
		if (!empty($mention_matches[1])) {
			$unique_mentions = array_unique($mention_matches[1]);
			$notif_obj = new Notification($this->con, $added_by);
			foreach ($unique_mentions as $mentioned_user) {
				if ($mentioned_user !== $added_by) {
					$user_check = mysqli_query($this->con, "SELECT username FROM users WHERE username='$mentioned_user' AND user_closed='no'");
				if (mysqli_num_rows($user_check) > 0) {
					$notif_obj->insertNotification($returned_id, $mentioned_user, 'mention');
				}
			}
		}
		}

		return $returned_id;
	}


	public function getEditedBadgeHtml($id, $edited) {
		$is_edited = ($edited === 'yes');
		$style_attr = $is_edited ? "" : " style='display:none;'";
		return "<span class='post_edited_badge' id='edited_badge_$id'{$style_attr} title='Edited'>(edited)</span>";
	}

	
	public function getPollHtml($postId, $userLoggedIn) {
		$poll_query = mysqli_query($this->con, "SELECT * FROM polls WHERE post_id='$postId'");
		if (mysqli_num_rows($poll_query) == 0) {
			return "";
		}
		$poll = mysqli_fetch_assoc($poll_query);
		return $this->renderPollComponent($poll, $userLoggedIn);
	}

	public function getPollHtmlByPollId($pollId, $userLoggedIn) {
		$poll_query = mysqli_query($this->con, "SELECT * FROM polls WHERE id='$pollId'");
		if (mysqli_num_rows($poll_query) == 0) {
			return "";
		}
		$poll = mysqli_fetch_assoc($poll_query);
		return $this->renderPollComponent($poll, $userLoggedIn);
	}

	private function renderPollComponent($poll, $userLoggedIn) {
		$poll_id = $poll['id'];
		$question = htmlspecialchars($poll['question']);
		$is_closed = ($poll['closed'] === 'yes');

		// Check if user has voted
		$vote_check = mysqli_query($this->con, "SELECT option_id FROM poll_votes WHERE poll_id='$poll_id' AND username='$userLoggedIn'");
		$has_voted = (mysqli_num_rows($vote_check) > 0);
		$user_voted_opt = $has_voted ? mysqli_fetch_assoc($vote_check)['option_id'] : null;

		// Fetch options & total votes
		$opt_query = mysqli_query($this->con, "SELECT * FROM poll_options WHERE poll_id='$poll_id' ORDER BY id ASC");
		$options = [];
		$total_votes = 0;
		while ($opt = mysqli_fetch_assoc($opt_query)) {
			$options[] = $opt;
			$total_votes += (int)$opt['votes'];
		}

		$output = "<div class='post_poll_card' id='post_poll_container_$poll_id' data-poll-id='$poll_id'>
					<div class='poll_question'><i class='fa fa-bar-chart'></i> $question</div>
					<div class='poll_items_wrapper'>";

		if ($has_voted || $is_closed) {
			// Show percentage bars
			foreach ($options as $opt) {
				$opt_id = $opt['id'];
				$opt_text = htmlspecialchars($opt['option_text']);
				$votes = (int)$opt['votes'];
				$pct = ($total_votes > 0) ? round(($votes / $total_votes) * 100) : 0;
				$is_user_choice = ($user_voted_opt == $opt_id);
				$choice_cls = $is_user_choice ? " user_voted" : "";
				$check_icon = $is_user_choice ? " <i class='fa fa-check-circle poll_check_icon'></i>" : "";

				$output .= "<div class='poll_result_item$choice_cls'>
								<div class='poll_result_bar_fill' style='width: {$pct}%;'></div>
								<div class='poll_result_content'>
									<span class='poll_opt_label'>$opt_text$check_icon</span>
									<span class='poll_opt_stats mono_num'><strong>{$pct}%</strong> ({$votes})</span>
								</div>
							</div>";
			}
		} else {
			// Show vote buttons
			foreach ($options as $opt) {
				$opt_id = $opt['id'];
				$opt_text = htmlspecialchars($opt['option_text']);
				$output .= "<button type='button' class='poll_vote_btn' onclick='votePoll($poll_id, $opt_id, this, event)' title='Vote for $opt_text'>
								<span class='poll_radio_dot'></span>
								<span class='poll_vote_text'>$opt_text</span>
							</button>";
			}
		}

		$status_label = $is_closed ? "Final results" : ($has_voted ? "Vote recorded" : "Active poll");
		$output .= "</div>
					<div class='poll_card_footer'>
						<span class='poll_votes_badge mono_num'><i class='fa fa-users'></i> $total_votes " . ($total_votes == 1 ? "vote" : "votes") . "</span>
						<span class='poll_status_label'>&middot; $status_label</span>
					</div>
				</div>";

		return $output;
	}

	public function getPostBodyHtml($id, $body, $imageDiv, $pollHtml = "") {
		$formatted = self::formatPostBody($body);
		$raw = htmlspecialchars(preg_replace('/<br\s*\/?>/i', "\n", $body), ENT_QUOTES);
		return "<div id='post_body'>
					<span class='post_body_content' id='post_body_content_$id'>$formatted</span>
					<textarea class='raw_post_body' id='raw_post_body_$id' style='display:none;'>$raw</textarea>
					<div class='inline_edit_container' id='inline_edit_$id' style='display:none;'>
						<textarea class='edit_post_textarea' id='edit_textarea_$id'></textarea>
						<div class='edit_actions_bar'>
							<span class='edit_hint'>Press <kbd>Esc</kbd> to cancel, <kbd>Ctrl+Enter</kbd> to save</span>
							<div class='edit_btn_group'>
								<button type='button' class='btn_edit_cancel' onclick='cancelEditPost($id, event)'>Cancel</button>
								<button type='button' class='btn_edit_save' onclick='saveEditPost($id, event)' id='save_edit_btn_$id'>
									<i class='fa fa-check'></i> <span>Save</span>
								</button>
							</div>
						</div>
					</div>
					$pollHtml
					<br>
					$imageDiv
					<br>
					<br>
				</div>";
	}

	public function submitPost($body, $user_to, $imageName, $pollData = null) {
		$body = strip_tags($body); //removes html tags 
		$body = mysqli_real_escape_string($this->con, $body);
		$body = str_replace('\r\n', "\n", $body);
		$body = nl2br($body);
		$check_empty = preg_replace('/\s+/', '', $body); //Deltes all spaces 
      
		if($check_empty != "" || $imageName != "") {


			$body_array = preg_split("/\s+/", $body);

			foreach($body_array as $key => $value) {

				if(strpos($value, "www.youtube.com/watch?v=") !== false) {

					$link = preg_split("!&!", $value);
					$value = preg_replace("!watch\?v=!", "embed/", $link[0]);
					$value = "<br><iframe width=\'420\' height=\'315\' src=\'" . $value ."\'></iframe><br>";
					$body_array[$key] = $value;

				}

			}
			$body = implode(" ", $body_array);



			//Current date and time
			$date_added = date("Y-m-d H:i:s");
			//Get username
			$added_by = $this->user_obj->getUsername();

			//If user is on own profile, user_to is 'none'
			if($user_to == $added_by)
				$user_to = "none";

			$has_poll = (!empty($pollData) && !empty($pollData['question']) && !empty($pollData['options']) && count($pollData['options']) >= 2) ? 'yes' : 'no';
			//insert post 
			$query = mysqli_query($this->con, "INSERT INTO posts (body, added_by, user_to, date_added, user_closed, deleted, likes, image, edited, has_poll) VALUES('$body', '$added_by', '$user_to', '$date_added', 'no', 'no', '0', '$imageName', 'no', '$has_poll')");
			$returned_id = mysqli_insert_id($this->con);

			if ($has_poll === 'yes') {
				$q_text = mysqli_real_escape_string($this->con, strip_tags($pollData['question']));
				mysqli_query($this->con, "INSERT INTO polls (post_id, question, date_created, closed) VALUES ('$returned_id', '$q_text', '$date_added', 'no')");
				$poll_id = mysqli_insert_id($this->con);
				foreach ($pollData['options'] as $opt) {
					$opt_text = mysqli_real_escape_string($this->con, strip_tags($opt));
					if (!empty($opt_text)) {
						mysqli_query($this->con, "INSERT INTO poll_options (poll_id, option_text, votes) VALUES ('$poll_id', '$opt_text', 0)");
					}
				}
			}

			//Insert notification
			if($user_to != 'none') {
				$notification = new Notification($this->con, $added_by);
				$notification->insertNotification($returned_id, $user_to, "like");
			}

			//Update post count for user 
			$num_posts = $this->user_obj->getNumPosts();
			$num_posts++;
			$update_query = mysqli_query($this->con, "UPDATE users SET num_posts='$num_posts' WHERE username='$added_by'");


						// Extract and calculate trends for #hashtags
			preg_match_all('/#([a-zA-Z0-9_]{2,50})/u', $body, $hash_matches);
			if (!empty($hash_matches[1])) {
				foreach ($hash_matches[1] as $htag) {
					$this->calculateTrend($htag);
				}
			}

			// Extract and dispatch notifications for @mentions
			preg_match_all('/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u', $body, $mention_matches);
			if (!empty($mention_matches[1])) {
				$unique_mentions = array_unique($mention_matches[1]);
				$notif_obj = new Notification($this->con, $added_by);
				foreach ($unique_mentions as $mentioned_user) {
					if ($mentioned_user !== $added_by) {
						$user_check = mysqli_query($this->con, "SELECT username FROM users WHERE username='$mentioned_user' AND user_closed='no'");
						if (mysqli_num_rows($user_check) > 0) {
							$notif_obj->insertNotification($returned_id, $mentioned_user, "mention");
						}
					}
				}
			}

$stopWords = "a about above across after again against all almost alone along already
			 also although always among am an and another any anybody anyone anything anywhere are 
			 area areas around as ask asked asking asks at away b back backed backing backs be became
			 because become becomes been before began behind being beings best better between big 
			 both but by c came can cannot case cases certain certainly clear clearly come could
			 d did differ different differently do does done down down downed downing downs during
			 e each early either end ended ending ends enough even evenly ever every everybody
			 everyone everything everywhere f face faces fact facts far felt few find finds first
			 for four from full fully further furthered furthering furthers g gave general generally
			 get gets give given gives go going good goods got great greater greatest group grouped
			 grouping groups h had has have having he her here herself high high high higher
		     highest him himself his how however i im if important in interest interested interesting
			 interests into is it its itself j just k keep keeps kind knew know known knows
			 large largely last later latest least less let lets like likely long longer
			 longest m made make making man many may me member members men might more most
			 mostly mr mrs much must my myself n necessary need needed needing needs never
			 new new newer newest next no nobody non noone not nothing now nowhere number
			 numbers o of off often old older oldest on once one only open opened opening
			 opens or order ordered ordering orders other others our out over p part parted
			 parting parts per perhaps place places point pointed pointing points possible
			 present presented presenting presents problem problems put puts q quite r
			 rather really right right room rooms s said same saw say says second seconds
			 see seem seemed seeming seems sees several shall she should show showed
			 showing shows side sides since small smaller smallest so some somebody
			 someone something somewhere state states still still such sure t take
			 taken than that the their them then there therefore these they thing
			 things think thinks this those though thought thoughts three through
	         thus to today together too took toward turn turned turning turns two
			 u under until up upon us use used uses v very w want wanted wanting
			 wants was way ways we well wells went were what when where whether
			 which while who whole whose why will with within without work
			 worked working works would x y year years yet you young younger
			 youngest your yours z lol haha omg hey ill iframe wonder else like 
             hate sleepy reason for some little yes bye choose";

             //Convert stop words into array - split at white space
			$stopWords = preg_split("/[\s,]+/", $stopWords);

			//Remove all punctionation
			$no_punctuation = preg_replace("/[^a-zA-Z 0-9]+/", "", $body);

			//Predict whether user is posting a url. If so, do not check for trending words
			if(strpos($no_punctuation, "height") === false && strpos($no_punctuation, "width") === false
				&& strpos($no_punctuation, "http") === false && strpos($no_punctuation, "youtube") === false){
				//Convert users post (with punctuation removed) into array - split at white space
				$keywords = preg_split("/[\s,]+/", $no_punctuation);

				foreach($stopWords as $value) {
					foreach($keywords as $key => $value2){
						if(strtolower($value) == strtolower($value2))
							$keywords[$key] = "";
					}
				}

				foreach ($keywords as $value) {
				    $this->calculateTrend(ucfirst($value));
				}

             }

		}
	}

	public function calculateTrend($term) {

		if($term != '') {
			$query = mysqli_query($this->con, "SELECT * FROM trends WHERE title='$term'");

			if(mysqli_num_rows($query) == 0)
				$insert_query = mysqli_query($this->con, "INSERT INTO trends(title,hits) VALUES('$term','1')");
			else 
				$insert_query = mysqli_query($this->con, "UPDATE trends SET hits=hits+1 WHERE title='$term'");
		}

	}

	public function loadPostsFriends($data, $limit) {

		$page = $data['page']; 
		$userLoggedIn = $this->user_obj->getUsername();

		if($page == 1) 
			$start = 0;
		else 
			$start = ($page - 1) * $limit;


		$str = ""; //String to return 
		$user_logged_obj = new User($this->con, $userLoggedIn);
		$friends = $user_logged_obj->getFriendsList();
		$friends[] = $userLoggedIn;
		$escaped_friends = array_map(function($u) { return "'" . mysqli_real_escape_string($this->con, (string)$u) . "'"; }, $friends);
		$in_clause = implode(",", $escaped_friends);
		$fetch_limit = (int)$limit + 1;
		$data_query = mysqli_query($this->con, "SELECT * FROM posts WHERE deleted='no' AND (added_by IN ($in_clause) OR user_to='$userLoggedIn') ORDER BY id DESC LIMIT $start, $fetch_limit");

		if(mysqli_num_rows($data_query) > 0) {


			$num_iterations = 0; //Number of results checked (not necasserily posted)
			$count = 1;

			while($row = mysqli_fetch_array($data_query)) {
				$id = $row['id'];
				$body = $row['body'];
				$added_by = $row['added_by'];
				$date_time = $row['date_added'];
				$imagePath = $row['image'];

				//Prepare user_to string so it can be included even if not posted to a user
				if($row['user_to'] == "none") {
					$user_to = "";
				}
				else {
					$user_to_obj = new User($this->con, $row['user_to']);
					$user_to_name = $user_to_obj->getFirstAndLastName();
					$user_to = "to <a href='" . $row['user_to'] ."'>" . $user_to_name . "</a>";
				}

				//Check if user who posted, has their account closed
				$added_by_obj = new User($this->con, $added_by);
				if($added_by_obj->isClosed()) {
					continue;
				}

				$user_logged_obj = new User($this->con, $userLoggedIn);
				if($user_logged_obj->isFriend($added_by)){

					if($num_iterations++ < $start)
						continue; 


					//Once 10 posts have been loaded, break
					if($count > $limit) {
						break;
					}
					else {
						$count++;
					}

					if($userLoggedIn == $added_by)
						$delete_button = "<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>";
					else 
						$delete_button = "";


					$first_name = $added_by_obj->getFirstAndLastName();
					$last_name = "";
					$profile_pic = $added_by_obj->getProfilePic();


					?>
					<script> 
						function toggle<?php echo $id; ?>() {
							var target = $(event.target);
							if (!target.is("a") && !target.closest(".reactions_container, .post_save_btn, .post_share_btn, .delete_button, .edit_button, .post_pin_btn, .post_views_count, .inline_edit_container, .postedImage, .user_mention, .post_poll_card").length) {
								var element = document.getElementById("toggleComment<?php echo $id; ?>");
								if(element.style.display == "block") {
									element.style.display = "none";
								} else {
									element.style.display = "block";
									var iframe = document.getElementById("comment_iframe_<?php echo $id; ?>");
									if (iframe && (iframe.getAttribute("src") === "about:blank" || !iframe.getAttribute("src"))) {
										iframe.setAttribute("src", iframe.getAttribute("data-src"));
									}
								}
							}
						}

					</script>
					<?php

					$comments_check = mysqli_query($this->con, "SELECT * FROM comments WHERE post_id='$id' AND removed='no'");
					$comments_check_num = mysqli_num_rows($comments_check);
					

					//Timeframe
					$date_time_now = date("Y-m-d H:i:s");
					$start_date = new DateTime($date_time); //Time of post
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

					$imagePath = $row['image'] ?? '';
					if(!empty($imagePath)) {
						$imageDiv = "<div class='postedImage' data-lightbox='$imagePath' title='Click to view full size'>
										<img src='$imagePath' class='post_img_preview' alt='Post attachment'>
										<span class='post_img_zoom_hint'><i class='fa fa-search-plus'></i></span>
									</div>";
					}
					else {
						$imageDiv = "";
					}


					// Surround variables with specific elements for easier checking
					
					$pinned_status = $row['pinned'] ?? 'no';
					$is_pinned_class = ($pinned_status === 'yes') ? " is_pinned" : "";
					$str .= "<div class='status_post$is_pinned_class' id='status_post_$id' data-post-id='$id' onClick='javascript:toggle$id()'>
								" . $this->getPinnedBadgeHtml($id, $pinned_status) . "
								<div class='post_profile_pic'>
									<img src='$profile_pic' width='50' height='50' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
								</div>

								<div class='posted_by' style='color:#ACACAC;'>
									<a href='$added_by'> $first_name $last_name </a> 
									<span class='user_to'>$user_to</span> &nbsp;&nbsp;&nbsp;&nbsp;$time_message
									" . $this->getEditedBadgeHtml($id, $row['edited'] ?? 'no') . "
									" . $this->getAuthorActionsHtml($id, $userLoggedIn, $added_by, $row['pinned'] ?? 'no') . "
								</div>
								" . $this->getPostBodyHtml($id, $body, $imageDiv, (isset($row['has_poll']) && $row['has_poll'] === 'yes') ? $this->getPollHtml($id, $userLoggedIn) : '') . "
								" . $this->getSharedPostHtml($row['shared_post_id'] ?? 0) . "

								<div class='newsfeedPostOptions'>
									<span class='comments_count' id='comments_count_$id'><i class='fa fa-commenting-o'></i> Comments($comments_check_num)</span>
									" . $this->getReactionsHtml($id, $userLoggedIn, (int)($row['likes'] ?? 0)) . "
									" . $this->getSaveButtonHtml($id, $userLoggedIn) . "
									" . $this->getShareButtonHtml($id, (int)($row['shares'] ?? 0)) . "
									" . $this->getViewsCountHtml($id, (int)($row['views'] ?? 0), ($userLoggedIn === $added_by), (int)($row['likes'] ?? 0), (int)($row['shares'] ?? 0), $comments_check_num) . "
								</div>

							</div>
							<div class='post_comment' id='toggleComment$id' style='display:none;'>
								<iframe data-src='comment_frame.php?post_id=$id' src='about:blank' id='comment_iframe_$id' frameborder='0'></iframe>
							</div>
							<hr>";
				}

			} //End while loop

			if($count > $limit) 
				$str .= "<input type='hidden' class='nextPage' value='" . ($page + 1) . "'>
							<input type='hidden' class='noMorePosts' value='false'>";
			else 
				$str .= "<input type='hidden' class='noMorePosts' value='true'><p style='text-align: centre;'> No more posts to show! </p>";
		}

		echo $str;
	}


	public function loadProfilePosts($data, $limit) {

		$page = $data['page']; 
		$profileUser = $data['profileUsername'];
		$userLoggedIn = $this->user_obj->getUsername();

		if($page == 1) 
			$start = 0;
		else 
			$start = ($page - 1) * $limit;


		$str = ""; //String to return 
		$fetch_limit = (int)$limit + 1;
		$data_query = mysqli_query($this->con, "SELECT * FROM posts WHERE deleted='no' AND ((added_by='$profileUser' AND user_to='none') OR user_to='$profileUser') ORDER BY pinned DESC, id DESC LIMIT $start, $fetch_limit");

		if(mysqli_num_rows($data_query) > 0) {


			$num_iterations = 0; //Number of results checked (not necasserily posted)
			$count = 1;

			while($row = mysqli_fetch_array($data_query)) {
				$id = $row['id'];
				$body = $row['body'];
				$added_by = $row['added_by'];
				$date_time = $row['date_added'];


					if($num_iterations++ < $start)
						continue; 


					//Once 10 posts have been loaded, break
					if($count > $limit) {
						break;
					}
					else {
						$count++;
					}

					if($userLoggedIn == $added_by)
						$delete_button = "<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>";
					else 
						$delete_button = "";


					$user_details_query = mysqli_query($this->con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$added_by'");
					$user_row = mysqli_fetch_array($user_details_query);
					$first_name = $user_row['first_name'];
					$last_name = $user_row['last_name'];
					$profile_pic = (!empty($user_row['profile_pic']) && file_exists(__DIR__ . '/../../' . $user_row['profile_pic'])) ? $user_row['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png';


					?>
					<script> 
						function toggle<?php echo $id; ?>() {
							var target = $(event.target);
							if (!target.is("a") && !target.closest(".reactions_container, .post_save_btn, .post_share_btn, .delete_button, .edit_button, .post_pin_btn, .post_views_count, .inline_edit_container, .postedImage, .user_mention, .post_poll_card").length) {
								var element = document.getElementById("toggleComment<?php echo $id; ?>");
								if(element.style.display == "block") {
									element.style.display = "none";
								} else {
									element.style.display = "block";
									var iframe = document.getElementById("comment_iframe_<?php echo $id; ?>");
									if (iframe && (iframe.getAttribute("src") === "about:blank" || !iframe.getAttribute("src"))) {
										iframe.setAttribute("src", iframe.getAttribute("data-src"));
									}
								}
							}
						}

					</script>
					<?php

					$comments_check = mysqli_query($this->con, "SELECT * FROM comments WHERE post_id='$id' AND removed='no'");
					$comments_check_num = mysqli_num_rows($comments_check);
					

					//Timeframe
					$date_time_now = date("Y-m-d H:i:s");
					$start_date = new DateTime($date_time); //Time of post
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

					$imagePath = $row['image'] ?? '';
					if(!empty($imagePath)) {
						$imageDiv = "<div class='postedImage' data-lightbox='$imagePath' title='Click to view full size'>
										<img src='$imagePath' class='post_img_preview' alt='Post attachment'>
										<span class='post_img_zoom_hint'><i class='fa fa-search-plus'></i></span>
									</div>";
					}
					else {
						$imageDiv = "";
					}

					$pinned_status = $row['pinned'] ?? 'no';
					$is_pinned_class = ($pinned_status === 'yes') ? " is_pinned" : "";
					$str .= "<div class='status_post$is_pinned_class' id='status_post_$id' data-post-id='$id' onClick='javascript:toggle$id()'>
								" . $this->getPinnedBadgeHtml($id, $pinned_status) . "
								<div class='post_profile_pic'>
									<img src='$profile_pic' width='50' height='50' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
								</div>

								<div class='posted_by' style='color:#ACACAC;'>
									<a href='$added_by'> $first_name $last_name </a> &nbsp;&nbsp;&nbsp;&nbsp;$time_message
									" . $this->getEditedBadgeHtml($id, $row['edited'] ?? 'no') . "
									" . $this->getAuthorActionsHtml($id, $userLoggedIn, $added_by, $row['pinned'] ?? 'no') . "
								</div>
								" . $this->getPostBodyHtml($id, $body, $imageDiv, (isset($row['has_poll']) && $row['has_poll'] === 'yes') ? $this->getPollHtml($id, $userLoggedIn) : '') . "
								" . $this->getSharedPostHtml($row['shared_post_id'] ?? 0) . "

								<div class='newsfeedPostOptions'>
									<span class='comments_count' id='comments_count_$id'><i class='fa fa-commenting-o'></i> Comments($comments_check_num)</span>
									" . $this->getReactionsHtml($id, $userLoggedIn, (int)($row['likes'] ?? 0)) . "
									" . $this->getSaveButtonHtml($id, $userLoggedIn) . "
									" . $this->getShareButtonHtml($id, (int)($row['shares'] ?? 0)) . "
									" . $this->getViewsCountHtml($id, (int)($row['views'] ?? 0), ($userLoggedIn === $added_by), (int)($row['likes'] ?? 0), (int)($row['shares'] ?? 0), $comments_check_num) . "
								</div>

							</div>
							<div class='post_comment' id='toggleComment$id' style='display:none;'>
								<iframe data-src='comment_frame.php?post_id=$id' src='about:blank' id='comment_iframe_$id' frameborder='0'></iframe>
							</div>
							<hr>";

			} //End while loop

			if($count > $limit) 
				$str .= "<input type='hidden' class='nextPage' value='" . ($page + 1) . "'>
							<input type='hidden' class='noMorePosts' value='false'>";
			else 
				$str .= "<input type='hidden' class='noMorePosts' value='true'><p style='text-align: centre;'> No more posts to show! </p>";
		}

		echo $str;


	}

	public function getSinglePost($post_id) {

		$userLoggedIn = $this->user_obj->getUsername();

		$opened_query = mysqli_query($this->con, "UPDATE notifications SET opened='yes' WHERE user_to='$userLoggedIn' AND link LIKE '%=$post_id'");

		$str = ""; //String to return 
		$data_query = mysqli_query($this->con, "SELECT * FROM posts WHERE deleted='no' AND id='$post_id'");

		if(mysqli_num_rows($data_query) > 0) {


			$row = mysqli_fetch_array($data_query); 
				$id = $row['id'];
				$body = $row['body'];
				$added_by = $row['added_by'];
				$date_time = $row['date_added'];

				//Prepare user_to string so it can be included even if not posted to a user
				if($row['user_to'] == "none") {
					$user_to = "";
				}
				else {
					$user_to_obj = new User($this->con, $row['user_to']);
					$user_to_name = $user_to_obj->getFirstAndLastName();
					$user_to = "to <a href='" . $row['user_to'] ."'>" . $user_to_name . "</a>";
				}

				//Check if user who posted, has their account closed
				$added_by_obj = new User($this->con, $added_by);
				if($added_by_obj->isClosed()) {
					return;
				}

				$user_logged_obj = new User($this->con, $userLoggedIn);
				if($user_logged_obj->isFriend($added_by)){


					if($userLoggedIn == $added_by)
						$delete_button = "<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>";
					else 
						$delete_button = "";


					$user_details_query = mysqli_query($this->con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$added_by'");
					$user_row = mysqli_fetch_array($user_details_query);
					$first_name = $user_row['first_name'];
					$last_name = $user_row['last_name'];
					$profile_pic = (!empty($user_row['profile_pic']) && file_exists(__DIR__ . '/../../' . $user_row['profile_pic'])) ? $user_row['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png';


					?>
					<script> 
						function toggle<?php echo $id; ?>() {
							var target = $(event.target);
							if (!target.is("a") && !target.closest(".reactions_container, .post_save_btn, .post_share_btn, .delete_button, .edit_button, .post_pin_btn, .post_views_count, .inline_edit_container, .postedImage, .user_mention, .post_poll_card").length) {
								var element = document.getElementById("toggleComment<?php echo $id; ?>");
								if(element.style.display == "block") {
									element.style.display = "none";
								} else {
									element.style.display = "block";
									var iframe = document.getElementById("comment_iframe_<?php echo $id; ?>");
									if (iframe && (iframe.getAttribute("src") === "about:blank" || !iframe.getAttribute("src"))) {
										iframe.setAttribute("src", iframe.getAttribute("data-src"));
									}
								}
							}
						}

					</script>
					<?php

					$comments_check = mysqli_query($this->con, "SELECT * FROM comments WHERE post_id='$id' AND removed='no'");
					$comments_check_num = mysqli_num_rows($comments_check);
					

					//Timeframe
					$date_time_now = date("Y-m-d H:i:s");
					$start_date = new DateTime($date_time); //Time of post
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

					$imagePath = $row['image'] ?? '';
					if(!empty($imagePath)) {
						$imageDiv = "<div class='postedImage' data-lightbox='$imagePath' title='Click to view full size'>
										<img src='$imagePath' class='post_img_preview' alt='Post attachment'>
										<span class='post_img_zoom_hint'><i class='fa fa-search-plus'></i></span>
									</div>";
					}
					else {
						$imageDiv = "";
					}

					$pinned_status = $row['pinned'] ?? 'no';
					$is_pinned_class = ($pinned_status === 'yes') ? " is_pinned" : "";
					$str .= "<div class='status_post$is_pinned_class' id='status_post_$id' data-post-id='$id' onClick='javascript:toggle$id()'>
								" . $this->getPinnedBadgeHtml($id, $pinned_status) . "
								<div class='post_profile_pic'>
									<img src='$profile_pic' width='50' height='50' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
								</div>

								<div class='posted_by' style='color:#ACACAC;'>
									<a href='$added_by'> $first_name $last_name </a> $user_to &nbsp;&nbsp;&nbsp;&nbsp;$time_message
									" . $this->getEditedBadgeHtml($id, $row['edited'] ?? 'no') . "
									" . $this->getAuthorActionsHtml($id, $userLoggedIn, $added_by, $row['pinned'] ?? 'no') . "
								</div>
								" . $this->getPostBodyHtml($id, $body, $imageDiv, (isset($row['has_poll']) && $row['has_poll'] === 'yes') ? $this->getPollHtml($id, $userLoggedIn) : '') . "
								" . $this->getSharedPostHtml($row['shared_post_id'] ?? 0) . "

								<div class='newsfeedPostOptions'>
									<span class='comments_count' id='comments_count_$id'><i class='fa fa-commenting-o'></i> Comments($comments_check_num)</span>
									" . $this->getReactionsHtml($id, $userLoggedIn, (int)($row['likes'] ?? 0)) . "
									" . $this->getSaveButtonHtml($id, $userLoggedIn) . "
									" . $this->getShareButtonHtml($id, (int)($row['shares'] ?? 0)) . "
									" . $this->getViewsCountHtml($id, (int)($row['views'] ?? 0), ($userLoggedIn === $added_by), (int)($row['likes'] ?? 0), (int)($row['shares'] ?? 0), $comments_check_num) . "
								</div>

							</div>
							<div class='post_comment' id='toggleComment$id' style='display:none;'>
								<iframe data-src='comment_frame.php?post_id=$id' src='about:blank' id='comment_iframe_$id' frameborder='0'></iframe>
							</div>
							<hr>";
				}
				else {
					echo "<p>You cannot see this post because you are not friends with this user.</p>";
					return;
				}
		}
		else {
			echo "<p>No post found. If you clicked a link, it may be broken.</p>";
					return;
		}

		echo $str;
	}




	public function loadHashtagPosts($tag, $data, $limit) {
		$page = $data['page'] ?? 1;
		$userLoggedIn = $this->user_obj->getUsername();

		if($page == 1) 
			$start = 0;
		else 
			$start = ($page - 1) * $limit;

		$str = "";
		$clean_tag = mysqli_real_escape_string($this->con, ltrim($tag, '#'));
		
		$fetch_limit = (int)$limit + 1;
		$data_query = mysqli_query($this->con, "SELECT * FROM posts WHERE deleted='no' AND body LIKE '%#$clean_tag%' ORDER BY id DESC LIMIT $start, $fetch_limit");

		if(mysqli_num_rows($data_query) > 0) {
			$num_iterations = 0;
			$count = 1;

			while($row = mysqli_fetch_array($data_query)) {
				$id = $row['id'];
				$body = $row['body'];
				$added_by = $row['added_by'];
				$date_time = $row['date_added'];
				$imagePath = $row['image'] ?? '';

				$added_by_obj = new User($this->con, $added_by);
				if($added_by_obj->isClosed()) {
					continue;
				}

				if($num_iterations++ < $start)
					continue; 

				if($count > $limit) {
					break;
				}
				else {
					$count++;
				}

				$delete_button = ($userLoggedIn == $added_by) ? "<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>" : "";

				$first_name = $added_by_obj->getFirstAndLastName();
				$profile_pic = $added_by_obj->getProfilePic();

				$time_message = "";
				$date_time_now = date("Y-m-d H:i:s");
				$start_date = new DateTime($date_time);
				$end_date = new DateTime($date_time_now);
				$interval = $start_date->diff($end_date);
				if($interval->y >= 1) $time_message = ($interval->y == 1) ? "1 year ago" : $interval->y . " years ago";
				else if ($interval->m >= 1) $time_message = ($interval->d == 0) ? "1 month ago" : $interval->m . " months ago";
				else if($interval->d >= 1) $time_message = ($interval->d == 1) ? "Yesterday" : $interval->d . " days ago";
				else if($interval->h >= 1) $time_message = ($interval->h == 1) ? "1 hour ago" : $interval->h . " hours ago";
				else if($interval->i >= 1) $time_message = ($interval->i == 1) ? "1 minute ago" : $interval->i . " minutes ago";
				else $time_message = ($interval->s < 30) ? "Just now" : $interval->s . " seconds ago";

				if(!empty($imagePath)) {
					$imageDiv = "<div class='postedImage' data-lightbox='$imagePath' title='Click to view full size'>
									<img src='$imagePath' class='post_img_preview' alt='Post attachment'>
									<span class='post_img_zoom_hint'><i class='fa fa-search-plus'></i></span>
								</div>";
				} else {
					$imageDiv = "";
				}

				$comments_check = mysqli_query($this->con, "SELECT * FROM comments WHERE post_id='$id' AND removed='no'");
				$comments_check_num = mysqli_num_rows($comments_check);

				$pinned_status = $row['pinned'] ?? 'no';
					$is_pinned_class = ($pinned_status === 'yes') ? " is_pinned" : "";
					$str .= "<div class='status_post$is_pinned_class' id='status_post_$id' data-post-id='$id' onClick='javascript:toggle$id()'>
								" . $this->getPinnedBadgeHtml($id, $pinned_status) . "
							<div class='post_profile_pic'>
								<img src='$profile_pic' width='50' height='50' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
							</div>

							<div class='posted_by' style='color:#ACACAC;'>
								<a href='$added_by'> $first_name </a> &nbsp;&nbsp;&nbsp;&nbsp;$time_message
								" . $this->getEditedBadgeHtml($id, $row['edited'] ?? 'no') . "
									" . $this->getAuthorActionsHtml($id, $userLoggedIn, $added_by, $row['pinned'] ?? 'no') . "
								</div>
								" . $this->getPostBodyHtml($id, $body, $imageDiv, (isset($row['has_poll']) && $row['has_poll'] === 'yes') ? $this->getPollHtml($id, $userLoggedIn) : '') . "
								" . $this->getSharedPostHtml($row['shared_post_id'] ?? 0) . "

							<div class='newsfeedPostOptions'>
								<span class='comments_count' id='comments_count_$id'><i class='fa fa-commenting-o'></i> Comments($comments_check_num)</span>
								" . $this->getReactionsHtml($id, $userLoggedIn, (int)($row['likes'] ?? 0)) . "
								" . $this->getSaveButtonHtml($id, $userLoggedIn) . "
								" . $this->getShareButtonHtml($id, (int)($row['shares'] ?? 0)) . "
									" . $this->getViewsCountHtml($id, (int)($row['views'] ?? 0), ($userLoggedIn === $added_by), (int)($row['likes'] ?? 0), (int)($row['shares'] ?? 0), $comments_check_num) . "
								</div>

						</div>
						<div class='post_comment' id='toggleComment$id' style='display:none;'>
							<iframe data-src='comment_frame.php?post_id=$id' src='about:blank' id='comment_iframe_$id' frameborder='0'></iframe>
						</div>
						<hr>";
			}

			if($count > $limit) 
				$str .= "<input type='hidden' class='nextPage' value='" . ($page + 1) . "'>
							<input type='hidden' class='noMorePosts' value='false'>";
			else 
				$str .= "<input type='hidden' class='noMorePosts' value='true'><p style='text-align: center; color: var(--text-muted); font-size:13.5px; padding: 16px 0;'>No more posts matching #$clean_tag</p>";
		} else {
			$str .= "<div class='no_posts_card modern_card' style='text-align:center; padding:40px 20px;'>
						<i class='fa fa-hashtag fa-3x' style='color:var(--text-light); margin-bottom:12px;'></i>
						<h4>No posts found</h4>
						<p style='color:var(--text-muted);'>No posts found with hashtag <strong>#$clean_tag</strong>. Be the first to use it!</p>
					 </div>";
		}

		echo $str;
	}


	public function loadSavedPosts($data, $limit) {
		$page = $data['page'] ?? 1; 
		$userLoggedIn = $this->user_obj->getUsername();

		if($page == 1) 
			$start = 0;
		else 
			$start = ($page - 1) * $limit;

		$str = "";
		$fetch_limit = (int)$limit + 1;
		$data_query = mysqli_query($this->con, "SELECT p.*, sp.date_saved FROM saved_posts sp JOIN posts p ON sp.post_id = p.id WHERE sp.username='$userLoggedIn' AND p.deleted='no' ORDER BY sp.id DESC LIMIT $start, $fetch_limit");

		if(mysqli_num_rows($data_query) > 0) {
			$num_iterations = 0;
			$count = 1;

			while($row = mysqli_fetch_array($data_query)) {
				$id = $row['id'];
				$body = $row['body'];
				$added_by = $row['added_by'];
				$date_time = $row['date_added'];
				$imagePath = $row['image'] ?? '';

				$added_by_obj = new User($this->con, $added_by);
				if($added_by_obj->isClosed()) {
					continue;
				}

				if($num_iterations++ < $start)
					continue; 

				if($count > $limit) {
					break;
				}
				else {
					$count++;
				}

				$delete_button = ($userLoggedIn == $added_by) ? "<button type='button' class='delete_button btn-danger' data-id='$id' id='post$id' title='Delete post'><i class='fa fa-times'></i></button>" : "";

				$first_name = $added_by_obj->getFirstAndLastName();
				$profile_pic = $added_by_obj->getProfilePic();

				$time_message = "";
				$date_time_now = date('Y-m-d H:i:s');
				$start_date = new DateTime($date_time);
				$end_date = new DateTime($date_time_now);
				$interval = $start_date->diff($end_date);
				if($interval->y >= 1) $time_message = ($interval->y == 1) ? '1 year ago' : $interval->y . ' years ago';
				else if ($interval->m >= 1) $time_message = ($interval->d == 0) ? '1 month ago' : $interval->m . ' months ago';
				else if($interval->d >= 1) $time_message = ($interval->d == 1) ? 'Yesterday' : $interval->d . ' days ago';
				else if($interval->h >= 1) $time_message = ($interval->h == 1) ? '1 hour ago' : $interval->h . ' hours ago';
				else if($interval->i >= 1) $time_message = ($interval->i == 1) ? '1 minute ago' : $interval->i . ' minutes ago';
				else $time_message = ($interval->s < 30) ? 'Just now' : $interval->s . ' seconds ago';

				if(!empty($imagePath)) {
					$imageDiv = "<div class='postedImage' data-lightbox='$imagePath' title='Click to view full size'>
									<img src='$imagePath' class='post_img_preview' alt='Post attachment'>
									<span class='post_img_zoom_hint'><i class='fa fa-search-plus'></i></span>
								</div>";
				} else {
					$imageDiv = "";
				}

				$comments_check = mysqli_query($this->con, "SELECT * FROM comments WHERE post_id='$id' AND removed='no'");
				$comments_check_num = mysqli_num_rows($comments_check);

				?>
				<script> 
					function toggle<?php echo $id; ?>() {
						var target = $(event.target);
						if (!target.is("a") && !target.closest(".reactions_container, .post_save_btn, .post_share_btn, .delete_button, .edit_button, .post_pin_btn, .post_views_count, .inline_edit_container, .postedImage, .user_mention, .post_poll_card").length) {
							var element = document.getElementById("toggleComment<?php echo $id; ?>");
							if(element.style.display == "block") {
								element.style.display = "none";
							} else {
								element.style.display = "block";
								var iframe = document.getElementById("comment_iframe_<?php echo $id; ?>");
								if (iframe && (!iframe.src || iframe.src === "about:blank")) {
									iframe.src = iframe.getAttribute("data-src");
								}
							}
						}
					}
				</script>
				<?php

				$pinned_status = $row['pinned'] ?? 'no';
					$is_pinned_class = ($pinned_status === 'yes') ? " is_pinned" : "";
					$str .= "<div class='status_post$is_pinned_class' id='status_post_$id' data-post-id='$id' onClick='javascript:toggle$id()'>
								" . $this->getPinnedBadgeHtml($id, $pinned_status) . "
							<div class='post_profile_pic'>
								<img src='$profile_pic' width='50' height='50' onerror=\"this.src='assets/images/profile_pics/defaults/head_deep_blue.png'\">
							</div>

							<div class='posted_by' style='color:#ACACAC;'>
								<a href='$added_by'> $first_name </a> &nbsp;&nbsp;&nbsp;&nbsp;$time_message
								" . $this->getEditedBadgeHtml($id, $row['edited'] ?? 'no') . "
									" . $this->getAuthorActionsHtml($id, $userLoggedIn, $added_by, $row['pinned'] ?? 'no') . "
								</div>
								" . $this->getPostBodyHtml($id, $body, $imageDiv, (isset($row['has_poll']) && $row['has_poll'] === 'yes') ? $this->getPollHtml($id, $userLoggedIn) : '') . "
								" . $this->getSharedPostHtml($row['shared_post_id'] ?? 0) . "

							<div class='newsfeedPostOptions'>
								<span class='comments_count' id='comments_count_$id'><i class='fa fa-commenting-o'></i> Comments($comments_check_num)</span>
								" . $this->getReactionsHtml($id, $userLoggedIn, (int)($row['likes'] ?? 0)) . "
								" . $this->getSaveButtonHtml($id, $userLoggedIn) . "
								" . $this->getShareButtonHtml($id, (int)($row['shares'] ?? 0)) . "
									" . $this->getViewsCountHtml($id, (int)($row['views'] ?? 0), ($userLoggedIn === $added_by), (int)($row['likes'] ?? 0), (int)($row['shares'] ?? 0), $comments_check_num) . "
								</div>

						</div>
						<div class='post_comment' id='toggleComment$id' style='display:none;'>
							<iframe data-src='comment_frame.php?post_id=$id' src='about:blank' id='comment_iframe_$id' frameborder='0'></iframe>
						</div>
						<hr>";
			}

			if($count > $limit) 
				$str .= "<input type='hidden' class='nextPage' value='" . ($page + 1) . "'>
							<input type='hidden' class='noMorePosts' value='false'>";
			else 
				$str .= "<input type='hidden' class='noMorePosts' value='true'><p style='text-align: center; color: var(--text-muted); font-size:13.5px; padding: 16px 0;'>No more saved posts to show</p>";
		} else {
			$str .= "<div class='no_posts_card modern_card' style='text-align:center; padding:40px 20px;'>
						<i class='fa fa-bookmark-o fa-3x' style='color:var(--text-light); margin-bottom:12px;'></i>
						<h4 style='font-size:18px; font-weight:700; margin-bottom:6px;'>No saved posts yet</h4>
						<p style='color:var(--text-muted); font-size:14px; max-width:400px; margin:0 auto;'>Posts you bookmark by clicking the <strong>Save</strong> button will appear here in your private collection.</p>
					 </div>";
		}

		echo $str;
	}

}
