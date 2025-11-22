<?php
// 1. Setări Debug Maxim
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("includes/header.php");

// --- ZONA DE DIAGNOSTIC DIRECT ---
echo "<div style='background:#f0f0f0; border:2px solid blue; padding:20px; margin:20px; color:black; font-family:monospace;'>";
echo "<h3>🔍 DIAGNOSTIC BAZĂ DE DATE</h3>";

// Verificăm ce utilizatori există efectiv în baza de date (primii 5)
echo "<p><strong>Verificare conținut tabel 'users' (Primii 5):</strong></p>";
$test_sql = "SELECT username, first_name, last_name, user_closed FROM users LIMIT 5";
$test_query = mysqli_query($con, $test_sql);

if(mysqli_num_rows($test_query) > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr style='background:#ccc;'><th>Username</th><th>First Name</th><th>Last Name</th><th>User Closed?</th></tr>";
    while($row = mysqli_fetch_assoc($test_query)) {
        echo "<tr>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['first_name'] . "</td>";
        echo "<td>" . $row['last_name'] . "</td>";
        echo "<td>" . $row['user_closed'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red;'>TABELUL USERS ESTE GOL!</p>";
}
echo "</div>";
// --- FINAL ZONA DIAGNOSTIC ---


// Preluare parametru
if(isset($_GET['q'])) {
	$query = $_GET['q'];
} else {
	$query = "";
}

$query = strip_tags($query);
$query = trim($query);

if(isset($_GET['type'])) {
	$type = $_GET['type'];
} else {
	$type = "name";
}
?>

<div class="main_column column" id="main_column">
    <h3>Rezultate Căutare</h3>
    
	<?php 
	if ($query == "") {
		echo "You must enter something in the search box.";
	}
	else {
        $queryRaw = $query; 
        $query = mysqli_real_escape_string($con, $query);

        // Debugging SQL Logic
        echo "<p style='color:blue;'>Căutăm după: <strong>" . htmlspecialchars($queryRaw) . "</strong></p>";

		if($type == "username" || strpos($query, '_') !== false) {
			$sql = "SELECT * FROM users WHERE username LIKE '$query%' AND user_closed='no'";
            echo "<p>Tip căutare: USERNAME (SQL: $sql)</p>";
		}
		else {
			$names = explode(" ", $query);
            $names = array_filter($names);
            $names = array_values($names);

			if(count($names) >= 3)
				$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[2]%') AND user_closed='no'";
			else if(count($names) == 2)
				$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' AND last_name LIKE '$names[1]%') AND user_closed='no'";
			else 
				$sql = "SELECT * FROM users WHERE (first_name LIKE '$names[0]%' OR last_name LIKE '$names[0]%') AND user_closed='no'";
            
            echo "<p>Tip căutare: NUME (SQL: $sql)</p>";
		}

		$usersReturnedQuery = mysqli_query($con, $sql);

		if(mysqli_num_rows($usersReturnedQuery) == 0) {
			echo "<div style='padding:10px; background:#ffe0e0; border:1px solid red;'>";
            echo "We can't find anyone with a " . $type . " like: " . htmlspecialchars($queryRaw);
            echo "<br><small>Verifică tabelul albastru de mai sus. Corespunde numele 'Datcu' cu ce e în baza de date?</small>";
            echo "</div>";
        }
		else {
			echo mysqli_num_rows($usersReturnedQuery) . " results found: <br> <br>";
            
            // Start Loop
            while($row = mysqli_fetch_array($usersReturnedQuery)) {
                // Debugging Loop - ca să vedem dacă crapă aici
                // echo "";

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
                            header("Location: http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
                        }
                        else if($user_obj->didReceiveRequest($row['username'])) {
                            header("Location: requests.php");
                        }
                        else if($user_obj->didSendRequest($row['username'])) {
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
	}
	?>
</div>