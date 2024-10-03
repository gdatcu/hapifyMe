<?php
$error_array = array(); // Store error messages

if (isset($_POST['confirm_button'])) {
    $token = strip_tags($_POST['confirmation_token']); // Get the token

    // Define the API endpoint
    $api_url = 'https://test.hapifyme.com/api/user/confirm_email.php?token=' . urlencode($token);
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // Execute cURL request and get response
    $response = curl_exec($ch);
    
    // Check for cURL errors
    if (curl_errno($ch)) {
        array_push($error_array, "Error communicating with the API: " . curl_error($ch));
    } else {
        // Decode the JSON response
        $result = json_decode($response, true);

        // Check the response status
        if ($result['status'] === 'error') {
            array_push($error_array, $result['message']);
        } else {
            // Push success message to the error array
            array_push($error_array, "<span style='color: #14C800'>" . $result['message'] . "</span><br>");
            // Optionally, you could set a flag to indicate a successful confirmation
            $_SESSION['confirmation_success'] = true; // Start a session if not already done
        }
    }

    curl_close($ch); // Close the cURL session
}
?>
