<?php 
include("includes/header.php");
include("includes/form_handlers/settings_handler.php");

$user_data_query = mysqli_query($con, "SELECT first_name, last_name, email FROM users WHERE username='$userLoggedIn'");
$row = mysqli_fetch_array($user_data_query);

$first_name = $row['first_name'];
$last_name = $row['last_name'];
$email = $row['email'];
?>

<div class="settings_page_container">
	<div class="settings_header_card modern_card">
		<h2 class="settings_title"><i class="fa fa-sliders" style="color:var(--primary);"></i> Account Settings</h2>
		<p class="settings_subtitle">Manage your profile information, password, and security settings.</p>
	</div>

	<div class="settings_grid">
		<!-- Profile Picture Card -->
		<div class="settings_card modern_card">
			<h4 class="settings_section_title"><i class="fa fa-picture-o"></i> Profile Picture</h4>
			<div class="settings_avatar_section">
				<img src="<?php echo (!empty($user['profile_pic']) && file_exists(__DIR__ . '/' . $user['profile_pic'])) ? $user['profile_pic'] : 'assets/images/profile_pics/defaults/head_deep_blue.png'; ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="settings_avatar_preview" alt="Profile Picture">
				<div>
					<p class="settings_field_desc">JPG, JPEG or PNG format. Recommended 256x256.</p>
					<a href="upload.php" class="settings_upload_btn"><i class="fa fa-cloud-upload"></i> Upload New Picture</a>
				</div>
			</div>
		</div>

		<!-- Profile Details Card -->
		<div class="settings_card modern_card">
			<h4 class="settings_section_title"><i class="fa fa-user"></i> Personal Information</h4>
			<form action="settings.php" method="POST" class="settings_form">
				<div class="settings_field_group">
					<label class="settings_label">First Name</label>
					<input type="text" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" class="settings_input" required>
				</div>
				<div class="settings_field_group">
					<label class="settings_label">Last Name</label>
					<input type="text" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" class="settings_input" required>
				</div>
				<div class="settings_field_group">
					<label class="settings_label">Email Address</label>
					<input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="settings_input" required>
				</div>

				<?php if(!empty($message)) echo "<div class='settings_feedback'>" . $message . "</div>"; ?>

				<button type="submit" name="update_details" id="save_details" class="settings_submit_btn">
					<i class="fa fa-check"></i> Save Changes
				</button>
			</form>
		</div>

		<!-- Change Password Card -->
		<div class="settings_card modern_card">
			<h4 class="settings_section_title"><i class="fa fa-lock"></i> Security & Password</h4>
			<form action="settings.php" method="POST" class="settings_form">
				<div class="settings_field_group">
					<label class="settings_label">Current Password</label>
					<input type="password" name="old_password" class="settings_input" placeholder="••••••••" required>
				</div>
				<div class="settings_field_group">
					<label class="settings_label">New Password</label>
					<input type="password" name="new_password_1" class="settings_input" placeholder="••••••••" required>
				</div>
				<div class="settings_field_group">
					<label class="settings_label">Confirm New Password</label>
					<input type="password" name="new_password_2" class="settings_input" placeholder="••••••••" required>
				</div>

				<?php if(!empty($password_message)) echo "<div class='settings_feedback'>" . $password_message . "</div>"; ?>

				<button type="submit" name="update_password" class="settings_submit_btn">
					<i class="fa fa-key"></i> Update Password
				</button>
			</form>
		</div>

		<!-- Danger Zone Card -->
		<div class="settings_card modern_card danger_card">
			<h4 class="settings_section_title text_danger"><i class="fa fa-exclamation-triangle"></i> Danger Zone</h4>
			<p class="danger_desc">Closing your account will hide your profile and all your activity from hapifyMe.</p>
			<form action="settings.php" method="POST">
				<button type="submit" name="close_account" id="close_account" class="settings_close_btn" onclick="return confirm('Are you sure you want to close your account?');">
					<i class="fa fa-ban"></i> Close Account
				</button>
			</form>
		</div>
	</div>
</div>

</div><!-- .wrapper -->
</body>
</html>
