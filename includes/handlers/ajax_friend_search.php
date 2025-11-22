<?php
include("includes/header.php");

// --- LINIE TEMPORARĂ DE DEBUG ---
// Dacă apare "array(0) { }" pe ecran, înseamnă că serverul blochează parametrii.
// Dacă apare array cu "q" => string... atunci codul are o altă problemă.
echo "<pre style='background:white; color:black; padding:10px; border:2px solid red; z-index:9999; position:relative;'>DEBUG GET: ";
var_dump($_GET);
echo "</pre>";
// --------------------------------

if(isset($_GET['q'])) {
    $query = $_GET['q'];
}

// 1. Preluare și curățare query din URL
if(isset($_GET['q'])) {
	$query = $_GET['q'];
}
else {
	$query = "";
}

// Eliminăm tag-uri HTML și spații inutile de la început/sfârșit
$query = strip_tags($query); 
$query = trim($query); 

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
        // 2. Protecție SQL Obligatorie (pentru a preveni erori la nume cu apostrof sau caractere speciale)
        // Păstrăm o copie a textului original pentru afișare
        $queryRaw = $query; 
        // Curățăm variabila pentru baza de date
        $query = mysqli_real_escape_string($con, $query);

		// 3. Logica de căutare
		// Dacă tipul e username SAU query-ul conține '_', căutăm în usernames
		if($type == "username" || strpos($query, '_') !== false) {
			$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE username LIKE '$query%' AND user_closed='no'");
		}
		else {
			// Altfel, spargem numele în cuvinte
			$names = explode(" ", $query);

			// Dacă sunt 3 cuvinte (ex: Popescu Ion Alexandru) - logică specifică
			if(count($names) == 3)
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[2]%') AND user_closed='no'");
			// Dacă sunt 2 cuvinte (ex: Alex Serban)
			else if(count($names) == 2)
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[1]%') AND user_closed='no'");
			// Dacă e un singur cuvânt, caută în ambele coloane
			else 
				$usersReturnedQuery = mysqli_query($con, "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' OR last_name LIKE '$names[0]%') AND user_closed='no'");
		}

		// Verificăm dacă interogarea a returnat rezultate
		if(mysqli_num_rows($usersReturnedQuery) == 0)
			echo "We can't find anyone with a " . $type . " like: " . htmlspecialchars($queryRaw);
		else 
			echo mysqli_num_rows($usersReturnedQuery) . " results found: <br> <br>";


		echo "<p id='grey'>Try searching for:</p>";
		echo "<a href='search.php?q=" . urlencode($queryRaw) ."&type=name'>Names</a>, <a href='search.php?q=" . urlencode($queryRaw) ."&type=username'>Usernames</a><br><br><hr id='search_hr'>";

		while($row = mysqli_fetch_array($usersReturnedQuery)) {
			$user_obj = new User($con, $user['username']); // Variabila $user vine din header.php

			$button = "";
			$mutual_friends = "";

			if($user['username'] != $row['username']) {

				// Generare butoane prietenie
				if($user_obj->isFriend($row['username']))
					$button = "<input type='submit' name='" . $row['username'] . "' class='danger' value='Remove Friend'>";
				else if($user_obj->didReceiveRequest($row['username']))
					$button = "<input type='submit' name='" . $row['username'] . "' class='warning' value='Respond to request'>";
				else if($user_obj->didSendRequest($row['username']))
					$button = "<input type='submit' class='default' value='Request Sent'>";
				else 
					$button = "<input type='submit' name='" . $row['username'] . "' class='success' value='Add Friend'>";

				$mutual_friends = $user_obj->getMutualFriends($row['username']) . " friends in common";

				// Gestionare acțiuni butoane (POST)
				if(isset($_POST[$row['username']])) {

					if($user_obj->isFriend($row['username'])) {
						$user_obj->removeFriend($row['username']);
						// Refresh pentru a actualiza starea butonului
						header("Location: http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
					}
					else if($user_obj->didReceiveRequest($row['username'])) {
						header("Location: requests.php");
					}
					else if($user_obj->didSendRequest($row['username'])) {
						// Cerere deja trimisă
					}
					else {
						$user_obj->sendRequest($row['username']);
						header("Location: http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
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

		} // End while
	}
	?>

</div>