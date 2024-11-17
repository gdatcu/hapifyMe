<?php

use PHPUnit\Framework\TestCase;

class FriendRequestsTest extends TestCase
{
    private $mysqli;

    protected function setUp(): void
    {
        // Set up MySQL connection
        $this->mysqli = new mysqli(
            getenv('DB_HOST'),
            getenv('DB_USER'),
            getenv('DB_PASS'),
            getenv('DB_NAME')
        );

        if ($this->mysqli->connect_error) {
            die("Connection failed: " . $this->mysqli->connect_error);
        }

        // Ensure the table is clean before each test
        $this->mysqli->query("TRUNCATE TABLE friend_requests");
    }

    protected function tearDown(): void
    {
        // Close the database connection
        $this->mysqli->close();
    }

    public function testAddFriendRequest()
    {
        $query = "INSERT INTO friend_requests (user_to, user_from) VALUES ('user1', 'user2')";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to add friend request.");

        // Verify the data was inserted
        $result = $this->mysqli->query("SELECT * FROM friend_requests WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(1, $result->num_rows, "Friend request not found in database.");
    }

    public function testRetrieveFriendRequest()
    {
        // Add a test friend request
        $this->mysqli->query("INSERT INTO friend_requests (user_to, user_from) VALUES ('user1', 'user2')");

        // Retrieve the friend request
        $result = $this->mysqli->query("SELECT * FROM friend_requests WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();

        $this->assertNotEmpty($data, "Failed to retrieve friend request.");
        $this->assertEquals('user1', $data['user_to'], "Incorrect 'user_to' value.");
        $this->assertEquals('user2', $data['user_from'], "Incorrect 'user_from' value.");
    }

    public function testUpdateFriendRequest()
    {
        // Add a test friend request
        $this->mysqli->query("INSERT INTO friend_requests (user_to, user_from) VALUES ('user1', 'user2')");

        // Update the friend request (if updates are allowed)
        $query = "UPDATE friend_requests SET user_to='user3' WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to update friend request.");

        // Verify the update
        $result = $this->mysqli->query("SELECT * FROM friend_requests WHERE user_to='user3' AND user_from='user2'");
        $this->assertEquals(1, $result->num_rows, "Updated friend request not found in database.");
    }

    public function testDeleteFriendRequest()
    {
        // Add a test friend request
        $this->mysqli->query("INSERT INTO friend_requests (user_to, user_from) VALUES ('user1', 'user2')");

        // Delete the friend request
        $query = "DELETE FROM friend_requests WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to delete friend request.");

        // Verify the deletion
        $result = $this->mysqli->query("SELECT * FROM friend_requests WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(0, $result->num_rows, "Friend request not deleted from database.");
    }
}
