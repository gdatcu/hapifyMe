<?php
$error_array = array(); // Store error messages

if (isset($_POST['confirm_button'])) {
    $token = strip_tags($_POST['confirmation_token']); // Get the token

    // Check if token exists in the database
    $stmt = $con->prepare("SELECT * FROM users WHERE confirmation_token = ? AND confirmed = 0");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        array_push($error_array, "Invalid or expired confirmation token.<br>");
    } else {
        // Update the user's status to confirmed
        $stmt = $con->prepare("UPDATE users SET confirmed = 1, is_activated = 1 WHERE confirmation_token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();

        // Push success message to the error array
        array_push($error_array, "<span style='color: #14C800'>Your account has been confirmed! You can now log in!</span><br>");
    }

    $stmt->close(); // Close the statement
}
?>
