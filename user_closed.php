<?php 
include("includes/header.php");
?>

<div class="settings_page_container">
	<div class="modern_card" style="max-width: 580px; margin: 40px auto; padding: 40px 30px; text-align: center;">
		<div style="width: 80px; height: 80px; border-radius: 50%; background: var(--bg-card-subtle); color: var(--text-light); display: flex; align-items: center; justify-content: center; font-size: 36px; margin: 0 auto 20px auto; border: 1px solid var(--border-subtle);">
			<i class="fa fa-user-times"></i>
		</div>

		<h2 style="font-size: 24px; font-weight: 700; color: var(--text-main); margin-bottom: 10px;">Account Not Available</h2>
		<p style="font-size: 15px; color: var(--text-muted); line-height: 1.6; margin-bottom: 28px;">
			This user has closed or deactivated their account. Their profile, posts, and activity are currently unavailable.
		</p>

		<a href="index.php" class="action_btn btn_primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; text-decoration: none; font-weight: 600; border-radius: var(--radius-md);">
			<i class="fa fa-arrow-left"></i> Return to Feed
		</a>
	</div>
</div>

</div><!-- .wrapper -->
</body>
</html>
