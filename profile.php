<?php 
include("includes/header.php");

$message_obj = new Message($con, $userLoggedIn);

if(isset($_GET['profile_username'])) {
	$username = $_GET['profile_username'];
	$user_details_query = mysqli_query($con, "SELECT * FROM users WHERE username='$username'");
	if(mysqli_num_rows($user_details_query) == 0) {
		echo "<div class='main_column column'><h4>User does not exist</h4></div>";
		exit();
	}
	$user_array = mysqli_fetch_array($user_details_query);

	$num_friends = (substr_count($user_array['friend_array'] ?? '', ",")) - 1;
	if($num_friends < 0) $num_friends = 0;
}



if(isset($_POST['remove_friend'])) {
	$user = new User($con, $userLoggedIn);
	$user->removeFriend($username);
}

if(isset($_POST['add_friend'])) {
	$user = new User($con, $userLoggedIn);
	$user->sendRequest($username);
}
if(isset($_POST['respond_request'])) {
	header("Location: requests.php");
}

if(isset($_POST['post_message'])) {
  if(isset($_POST['message_body'])) {
    $body = mysqli_real_escape_string($con, $_POST['message_body']);
    $date = date("Y-m-d H:i:s");
    $message_obj->sendMessage($username, $body, $date);
  }
  $link = '#profileTabs a[href="#messages_div"]';
  echo "<script>
          $(function() {
            $('" . $link ."').tab('show');
          });
        </script>";

}

 ?>

 	
	
 	<div class="profile_container">
	<aside class="profile_left modern_card">
		<div class="profile_hero_avatar_wrap">
			<?php $profile_pic_display = (!empty($user_array['profile_pic']) && file_exists(__DIR__ . '/' . $user_array['profile_pic'])) ? $user_array['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>
			<img src="<?php echo $profile_pic_display; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="profile_hero_avatar" alt="Profile avatar">
		</div>
		<h3 class="profile_hero_name"><?php echo htmlspecialchars($user_array['first_name'] . " " . $user_array['last_name']); ?></h3>
		<span class="profile_hero_handle">@<?php echo htmlspecialchars($username); ?></span>

		<div class="profile_hero_stats">
			<div class="stat_chip">
				<span class="stat_num"><?php echo $user_array['num_posts']; ?></span>
				<span class="stat_label">Posts</span>
			</div>
			<div class="stat_chip">
				<span class="stat_num"><?php echo $user_array['num_likes']; ?></span>
				<span class="stat_label">Likes</span>
			</div>
			<div class="stat_chip">
				<span class="stat_num"><?php echo $num_friends; ?></span>
				<span class="stat_label">Friends</span>
			</div>
		</div>

		<div class="profile_hero_actions">
			<form action="<?php echo $username; ?>" method="POST" class="profile_action_form">
				<?php 
				$profile_user_obj = new User($con, $username); 
				if($profile_user_obj->isClosed()) {
					header("Location: user_closed.php");
				}

				$logged_in_user_obj = new User($con, $userLoggedIn); 

				if($userLoggedIn != $username) {
					if($logged_in_user_obj->isFriend($username)) {
						echo '<button type="submit" name="remove_friend" class="action_btn btn_danger"><i class="fa fa-user-times"></i> Remove Friend</button>';
					}
					else if ($logged_in_user_obj->didReceiveRequest($username)) {
						echo '<button type="submit" name="respond_request" class="action_btn btn_warning"><i class="fa fa-clock-o"></i> Respond to Request</button>';
					}
					else if ($logged_in_user_obj->didSendRequest($username)) {
						echo '<button type="submit" name="cancel_request" class="action_btn btn_default"><i class="fa fa-paper-plane-o"></i> Request Sent</button>';
					}
					else 
						echo '<button type="submit" name="add_friend" class="action_btn btn_success"><i class="fa fa-user-plus"></i> Add Friend</button>';
				}
				?>
			</form>
			<input type="submit" class="action_btn btn_primary" data-toggle="modal" data-target="#post_form" value="Post Something">
			<a href="friends.php?username=<?php echo $username; ?>" class="action_btn btn_secondary"><i class="fa fa-users"></i> View Friends</a>
		</div>

		<?php  
		if($userLoggedIn != $username) {
			$mutual = $logged_in_user_obj->getMutualFriends($username);
			if($mutual > 0) {
				echo '<div class="profile_mutual_badge"><i class="fa fa-heart" style="color:var(--accent-cyan);"></i> ' . $mutual . ' Mutual friends</div>';
			}
		}
		?>
	</aside>

	<div class="profile_main_column column">

  <ul class="nav nav-tabs" role="tablist" id="profileTabs">
      <li role="presentation" class="active"><a href="#newsfeed_div" aria-controls="newsfeed_div" role="tab" data-toggle="tab">Newsfeed</a></li>
      <li role="presentation"><a href="#messages_div" aria-controls="messages_div" role="tab" data-toggle="tab">Messages</a></li>
    </ul>

    <div class="tab-content">

      <div role="tabpanel" class="tab-pane fade in active" id="newsfeed_div">
        <div class="posts_area"></div>
        <img id="loading" src="assets/images/icons/loading.gif">
      </div>
      
      <div role="tabpanel" class="tab-pane fade" id="messages_div">
          <?php


          echo "<h4>You and <a href='" . $username ."'>" . $profile_user_obj->getFirstAndLastName() . "</a></h4><hr><br>";
          echo "<div class='loaded_messages' id='scroll_messages'>";
            echo $message_obj->getMessages($username);
          echo "</div>";
        ?>

        <div class="message_post">
          <form action="" method="POST">
              <textarea name='message_body' id='message_textarea' placeholder='Write your message ...'></textarea>
              <input type='submit' name='post_message' class='info' id='message_submit' value='Send'>
          </form>

        </div>

        <script>
          var div = document.getElementById("scroll_messages");
          div.scrollTop = div.scrollHeight;
        </script>
      </div>

    </div>


	</div>

</div><!-- .profile_container -->

<!-- Modal -->
<div class="modal fade" id="post_form" tabindex="-1" role="dialog" aria-labelledby="postModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="postModalLabel">Post something!</h4>
      </div>

      <div class="modal-body">
      	<p>This will appear on the user's profile page and also their newsfeed for your friends to see!</p>

      	<form class="profile_post" action="" method="POST">
      		<div class="form-group">
      			<textarea class="form-control" name="post_body"></textarea>
      			<input type="hidden" name="user_from" value="<?php echo $userLoggedIn; ?>">
      			<input type="hidden" name="user_to" value="<?php echo $username; ?>">
      		</div>
      	</form>
      </div>


      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" name="post_button" id="submit_profile_post">Post</button>
      </div>
    </div>
  </div>
</div>


<script>
  var userLoggedIn = '<?php echo $userLoggedIn; ?>';
  var profileUsername = '<?php echo $username; ?>';

  $(document).ready(function() {

    $('#loading').show();

    //Original ajax request for loading first posts 
    $.ajax({
      url: "includes/handlers/ajax_load_profile_posts.php",
      type: "POST",
      data: "page=1&userLoggedIn=" + userLoggedIn + "&profileUsername=" + profileUsername,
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
          url: "includes/handlers/ajax_load_profile_posts.php",
          type: "POST",
          data: "page=" + page + "&userLoggedIn=" + userLoggedIn + "&profileUsername=" + profileUsername,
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