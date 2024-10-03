<?php
$error_array = array(); // Store error messages

if (isset($_POST['confirm_button'])) {
    // Check if the token is empty
    if (empty($_POST['confirmation_token'])) {
        array_push($error_array, "Please enter the confirmation token.");
    } else {
        $token = strip_tags($_POST['confirmation_token']); // Get the token

        // Define the API endpoint
        $api_url = 'https://test.hapifyme.com/api/user/confirm_email.php?token=' . urlencode($token);

        // Initialize cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true); // Ensure it's a GET request

        // Execute the cURL request and get the response
        $response = curl_exec($ch);

        // Check for cURL errors
        if (curl_errno($ch)) {
            array_push($error_array, "There was an issue processing your request. Please try again later.");
        } else {
            // Decode the JSON response
            $result = json_decode($response, true);

            // Handle known errors from the API response
            if ($result['status'] === 'error') {
                if ($result['message'] === 'Confirmation token is required.') {
                    array_push($error_array, "Please enter the confirmation token.");
                } elseif ($result['message'] === 'An error occurred while processing your request. Please try again later.') {
                    array_push($error_array, "There was an issue processing your request. Please try again later.");
                } elseif ($result['message'] === 'Invalid or expired confirmation token.') {
                    array_push($error_array, "The token is invalid or has expired. Please try again.");
                } else {
                    array_push($error_array, "An unknown error occurred. Please try again.");
                }
            } elseif ($result['status'] === 'success') {
                // If successful, set a session flag for confirmation success
                $_SESSION['confirmation_success'] = true;
                // Redirect to avoid form resubmission on reload
                header('Location: confirm_account.php');
                exit;
            } else {
                array_push($error_array, "Unexpected response from the server - The token is invalid or has expired.");
            }
        }

        curl_close($ch); // Close the cURL session
    }
}
?>
