<?php
// 1. ACTIVARE AFIȘARE ERORI (pentru depanare)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("includes/header.php");

// Verificăm conexiunea la baza de date
if (!$con) {
    die("Eroare critică: Conexiunea la baza de date a eșuat. " . mysqli_connect_error());
}

// Preluare parametru de căutare
if(isset($_GET['q'])) {
	$query = $_GET['q'];
}
else {
	$query = "";
}

// Curățare text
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
if ($query == "") {
	echo "You must enter something in the search box.";
}
else {
    // Păstrăm query-ul original pentru afișare
    $queryRaw = $query; 
    // Securizare pentru SQL
    $query = mysqli_real_escape_string($con, $query);

    // 2. LOGICA DE CĂUTARE (simplificată și robustă)
    // Dacă tipul e username SAU conține underscore, căutăm strict în username
	if($type == "username" || strpos($query, '_') !== false) {
		$sql = "SELECT * FROM users WHERE username LIKE '$query%' AND user_closed='no'";
	}
	else {
		// Spargem numele în cuvinte și eliminăm spațiile goale accidentale
		$names = explode(" ", $query);
        $names = array_filter($names); // Elimină intrările goale
        $names = array_values($names); // Re-indexează array-ul (0, 1, 2...)

		if(count($names) >= 3)
			$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[2]%') AND user_closed='no'";
		else if(count($names) == 2)
			$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[1]%') AND user_closed='no'";
		else
            // Căutare după un singur cuvânt (Nume SAU Prenume)
			$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' OR last_name LIKE '$names[0]%') AND user_closed='no'";
	}

    // Executare interogare
    $usersReturnedQuery = mysqli_query($con, $sql);

    // 3. VERIFICARE REZULTATE ȘI ERORI SQL
    if (!$usersReturnedQuery) {
        // Aici vom vedea dacă SQL-ul are o problemă
        echo "<div style='color:red; border:1px solid red; padding:10px;'>
                <strong>Database Error:</strong> " . mysqli_error($con) . "<br>
                Query încercat: $sql
              </div>";
    }
    else {
        if(mysqli_num_rows($usersReturnedQuery) == 0) {
            echo "We can't find anyone with a " . $type . " like: <strong>" . htmlspecialchars($queryRaw) . "</strong>";
        }
        else {
            echo mysqli_num_rows($usersReturnedQuery) . " results found: <br> <br>";
        }

        echo "<p id='grey'>Try searching for:</p>";
        echo "<a href='search.php?q=" . urlencode($queryRaw) ."&type=name'>Names</a>, <a href='search.php?q=" . urlencode($queryRaw) ."&type=username'>Usernames</a><br><br><hr id='search_hr'>";

        while($row = mysqli_fetch_array($usersReturnedQuery)) {
            $user_obj = new User($con, $user['username']);

            $button = "";
            $mutual_friends = "";

            if($user['username'] != $row['username']) {

                // Logică butoane
                if($user_obj->isFriend($row['username']))
                    $button = "<input type='submit' name='" . $row['username'] . "' class='danger' value='Remove Friend'>";
                else if($user_obj->didReceiveRequest($row['username']))
                    $button = "<input type='submit' name='" . $row['username'] . "' class='warning' value='Respond to request'>";
                else if($user_obj->didSendRequest($row['username']))
                    $button = "<input type='submit' class='default' value='Request Sent'>";
                else 
                    $button = "<input type='submit' name='" . $row['username'] . "' class='success' value='Add Friend'>";

                $mutual_friends = $user_obj->getMutualFriends($row['username']) . " friends in common";

                // Procesare acțiuni butoane
                if(isset($_POST[$row['username']])) {
                    if($user_obj->isFriend($row['username'])) {
                        $user_obj->removeFriend($row['username']);
                        echo "<script>window.location.href=window.location.href;</script>";
                    }
                    else if($user_obj->didReceiveRequest($row['username'])) {
                        echo "<script>window.location.href='requests.php';</script>";
                    }
                    else if($user_obj->didSendRequest($row['username'])) {
                        // nothing
                    }
                    else {
                        $user_obj->sendRequest($row['username']);
                        echo "<script>window.location.href=window.location.href;</script>";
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
}
?>
</div>