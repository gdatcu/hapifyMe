<?php
include("includes/header.php");

// 1. Încercăm metoda standard
if(isset($_GET['q'])) {
	$query = $_GET['q'];
}
else {
	$query = "";
}

// 2. FALLBACK: Dacă metoda standard eșuează, citim manual din URL
if($query == "") {
    $url_parts = parse_url($_SERVER['REQUEST_URI']);
    if(isset($url_parts['query'])) {
        parse_str($url_parts['query'], $params);
        if(isset($params['q'])) {
            $query = $params['q'];
        }
    }
}

// 3. Curățare și validare
$query = strip_tags($query); 
$query = trim($query); 
// Înlocuim + cu spațiu manual dacă serverul nu a făcut-o
$query = str_replace('+', ' ', $query);

if(isset($_GET['type'])) {
	$type = $_GET['type'];
}
else {
	$type = "name";
}
?>

<div class="main_column column" id="main_column">

	<?php 
	if($query == "") {
		echo "You must enter something in the search box.";
	}
	else {
        // Protecție SQL și pregătire
        $queryRaw = $query; 
        $query = mysqli_real_escape_string($con, $query);

		// Logica de căutare
		if($type == "username" || strpos($query, '_') !== false) {
			$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE username LIKE '$query%' AND user_closed='no'");
		}
		else {
			$names = explode(" ", $query);

			// Ștergem elementele goale create de spații multiple
			$names = array_filter($names, function($value) { return !is_null($value) && $value !== ''; });
			$names = array_values($names); // Reindexăm array-ul

			if(count($names) >= 3)
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[2]%') AND user_closed='no'");
			else if(count($names) == 2)
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[1]%') AND user_closed='no'");
			else if(count($names) == 1)
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' OR last_name LIKE '$names[0]%') AND user_closed='no'");
			else
				$usersReturnedQuery = false; // Cazul în care nu există nume valide
		}

		// Afișare rezultate
		if(!$usersReturnedQuery || mysqli_num_rows($usersReturnedQuery) == 0)
			echo "We can't find anyone with a " . $type . " like: " . htmlspecialchars($queryRaw);
		else 
			echo mysqli_num_rows($usersReturnedQuery) . " results found: <br> <br>";

		echo "<p id='grey'>Try searching for:</p>";
		echo "<a href='search.php?q=" . urlencode($queryRaw) ."&type=name'>Names</a>, <a href='search.php?q=" . urlencode($queryRaw) ."&type=username'>Usernames</a><br><br><hr id='search_hr'>";

		if($usersReturnedQuery) {
			while($row = mysqli_fetch_array($usersReturnedQuery)) {
				$user_obj = new User($con, $user['username']); 

				$button = "";
				$mutual_friends = "";

				if($user['username'] != $row['username']) {
					if($user_obj->isFriend($row['username']))
						$button = "<input type='submit' name='" . $row['username'] . "' class='danger' value='Remove Friend'>";
					else if($user_obj->didReceiveRequest($row['username']))
						$button = "<input type='submit' name='" . $row['username'] . "' class='warning' value='Respond to request'>";
					else if($user_obj->didSendRequest($row['username']))
						$button = "<input type='submit' class='default' value='Request Sent'>";
					else 
						$button = "<input type='submit' name='" . $row['username'] . "' class='success' value='Add Friend'>";

					$mutual_friends = $user_obj->getMutualFriends($row['username']) . " friends in common";

					if(isset($_POST[$row['username']])) {
						if($user_obj->isFriend($row['username'])) {
							$user_obj->removeFriend($row['username']);
							header("Location: " . $_SERVER['REQUEST_URI']);
						}
						else if($user_obj->didReceiveRequest($row['username'])) {
							header("Location: requests.php");
						}
						else if($user_obj->didSendRequest($row['username'])) {
							// nothing
						}
						else {
							$user_obj->sendRequest($row['username']);
							header("Location: " . $_SERVER['REQUEST_URI']);
						}
					}
				}

				echo "<div class='search_result'>
						<div class='searchPageFriendButtons'>
							<form action='' method='POST'>
								" . $button . "
								<br>
							</form>
						</div>

						<div class='result_profile_pic'>
							<a href='" . $row['username'] ."'><img src='". $row['profile_pic'] ."' style='height: 100px;'></a>
						</div>

							<a href='" . $row['username'] ."'> " . $row['first_name'] . " " . $row['last_name'] . "
							<p id='grey'> " . $row['username'] ."</p>
							</a>
							<br>
							" . $mutual_friends ."<br>

					</div>
					<hr id='search_hr'>";
			} 
		}
	}
	?>

</div>