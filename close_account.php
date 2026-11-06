<?php
include("includes/header.php");

if (isset($_POST['cancel'])) {
	header("Location: settings.php");
	exit();
}

if (isset($_POST['close_account'])) {
	$close_query = mysqli_query($con, "UPDATE users SET user_closed='yes' WHERE username='$userLoggedIn'");
	session_destroy();
	header("Location: login_register.php");
	exit();
}
?>

<div class="settings_page_container">
	<div class="modern_card" style="max-width: 640px; margin: 30px auto; padding: 32px 28px; text-align: center;">
		<div style="width: 72px; height: 72px; border-radius: 50%; background: rgba(239, 68, 68, 0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 20px auto;">
			<i class="fa fa-exclamation-triangle"></i>
		</div>

		<h2 style="font-size: 24px; font-weight: 700; color: var(--text-main); margin-bottom: 10px;">Deactivate Your Account</h2>
		<p style="font-size: 15px; color: var(--text-muted); line-height: 1.6; margin-bottom: 24px;">
			Are you sure you want to close your hapifyMe account? Before you proceed, here is what you need to know:
		</p>

		<div style="text-align: left; background: var(--bg-card-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); padding: 18px 20px; margin-bottom: 28px; font-size: 14px; color: var(--text-main); line-height: 1.7;">
			<div style="display: flex; gap: 12px; margin-bottom: 10px;">
				<i class="fa fa-eye-slash" style="color: #ef4444; margin-top: 4px;"></i>
				<span>Your profile, posts, and photos will be hidden from everyone across the platform.</span>
			</div>
			<div style="display: flex; gap: 12px; margin-bottom: 10px;">
				<i class="fa fa-ban" style="color: #ef4444; margin-top: 4px;"></i>
				<span>You will not appear in user search directories or friend recommendations.</span>
			</div>
			<div style="display: flex; gap: 12px;">
				<i class="fa fa-undo" style="color: #10b981; margin-top: 4px;"></i>
				<span><strong>You can reactivate at any time</strong> simply by logging back in with your credentials.</span>
			</div>
		</div>

		<form action="close_account.php" method="POST" style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
			<button type="submit" name="close_account" class="action_btn btn_danger" style="padding: 12px 28px; font-weight: 600; border-radius: var(--radius-md);">
				<i class="fa fa-power-off"></i> Yes, Deactivate Account
			</button>
			<a href="settings.php" class="action_btn btn_secondary" style="padding: 12px 24px; font-weight: 600; border-radius: var(--radius-md); text-decoration: none;">
				Cancel & Keep Account
			</a>
		</form>
	</div>
</div>

</div><!-- .wrapper -->
</body>
</html>
