<?php

use PHPUnit\Framework\TestCase;

class LikesTest extends TestCase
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
        $this->mysqli->query("TRUNCATE TABLE likes");
    }

    protected function tearDown(): void
    {
        // Close the database connection
        $this->mysqli->close();
    }

    public function testAddLike()
    {
        $query = "INSERT INTO likes (username, post_id) VALUES ('user1', 101)";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to add like.");

        // Verify the data was inserted
        $result = $this->mysqli->query("SELECT * FROM likes WHERE username='user1' AND post_id=101");
        $this->assertEquals(1, $result->num_rows, "Like not found in database.");
    }

    public function testRetrieveLikesByPostId()
    {
        // Add test likes
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user1', 101)");
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user2', 101)");

        // Retrieve likes for a specific post
        $result = $this->mysqli->query("SELECT * FROM likes WHERE post_id=101");
        $this->assertEquals(2, $result->num_rows, "Incorrect number of likes retrieved.");
    }

    public function testRetrieveLikesByUsername()
    {
        // Add test likes
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user1', 101)");
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user1', 102)");

        // Retrieve likes for a specific user
        $result = $this->mysqli->query("SELECT * FROM likes WHERE username='user1'");
        $this->assertEquals(2, $result->num_rows, "Incorrect number of likes retrieved for user.");
    }

    public function testDeleteLike()
    {
        // Add a test like
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user1', 101)");

        // Delete the like
        $query = "DELETE FROM likes WHERE username='user1' AND post_id=101";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to delete like.");

        // Verify the deletion
        $result = $this->mysqli->query("SELECT * FROM likes WHERE username='user1' AND post_id=101");
        $this->assertEquals(0, $result->num_rows, "Like not deleted from database.");
    }

    public function testPreventDuplicateLikes()
    {
        // Add a test like
        $this->mysqli->query("INSERT INTO likes (username, post_id) VALUES ('user1', 101)");

        // Try adding the same like again
        $query = "INSERT INTO likes (username, post_id) VALUES ('user1', 101)";
        $result = $this->mysqli->query($query);

        // Allow duplicate checking to fail if UNIQUE constraints are not enforced
        $this->assertFalse($result, "Duplicate like added when it should not be.");
    }
}
