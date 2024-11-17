<?php

use PHPUnit\Framework\TestCase;

class MessagesTest extends TestCase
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
        $this->mysqli->query("TRUNCATE TABLE messages");
    }

    protected function tearDown(): void
    {
        // Close the database connection
        $this->mysqli->close();
    }

    public function testAddMessage()
    {
        $query = "INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) 
                  VALUES ('user1', 'user2', 'Hello, this is a test message.', NOW(), 'no', 'no', 'no')";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to add message.");

        // Verify the data was inserted
        $result = $this->mysqli->query("SELECT * FROM messages WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(1, $result->num_rows, "Message not found in database.");
    }

    public function testRetrieveMessage()
    {
        // Add a test message
        $this->mysqli->query("INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) 
                              VALUES ('user1', 'user2', 'Test message body', NOW(), 'no', 'no', 'no')");

        // Retrieve the message
        $result = $this->mysqli->query("SELECT * FROM messages WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();

        $this->assertNotEmpty($data, "Failed to retrieve message.");
        $this->assertEquals('user1', $data['user_to'], "Incorrect 'user_to' value.");
        $this->assertEquals('user2', $data['user_from'], "Incorrect 'user_from' value.");
        $this->assertEquals('Test message body', $data['body'], "Incorrect message body.");
    }

    public function testMarkMessageAsOpened()
    {
        // Add a test message
        $this->mysqli->query("INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) 
                              VALUES ('user1', 'user2', 'Another test message', NOW(), 'no', 'no', 'no')");

        // Mark the message as opened
        $query = "UPDATE messages SET opened='yes' WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to mark message as opened.");

        // Verify the change
        $result = $this->mysqli->query("SELECT * FROM messages WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();
        $this->assertEquals('yes', $data['opened'], "Message not marked as opened.");
    }

    public function testDeleteMessage()
    {
        // Add a test message
        $this->mysqli->query("INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) 
                              VALUES ('user1', 'user2', 'Message to delete', NOW(), 'no', 'no', 'no')");

        // Delete the message
        $query = "DELETE FROM messages WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to delete message.");

        // Verify the deletion
        $result = $this->mysqli->query("SELECT * FROM messages WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(0, $result->num_rows, "Message not deleted from database.");
    }

    public function testMarkMessageAsDeleted()
    {
        // Add a test message
        $this->mysqli->query("INSERT INTO messages (user_to, user_from, body, date, opened, viewed, deleted) 
                              VALUES ('user1', 'user2', 'Message to mark as deleted', NOW(), 'no', 'no', 'no')");

        // Mark the message as deleted
        $query = "UPDATE messages SET deleted='yes' WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to mark message as deleted.");

        // Verify the change
        $result = $this->mysqli->query("SELECT * FROM messages WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();
        $this->assertEquals('yes', $data['deleted'], "Message not marked as deleted.");
    }
}
