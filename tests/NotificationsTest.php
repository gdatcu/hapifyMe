<?php

use PHPUnit\Framework\TestCase;

class NotificationsTest extends TestCase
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
        $this->mysqli->query("TRUNCATE TABLE notifications");
    }

    protected function tearDown(): void
    {
        // Close the database connection
        $this->mysqli->close();
    }

    public function testAddNotification()
    {
        $query = "INSERT INTO notifications (user_to, user_from, message, link, datetime, opened, viewed) 
                  VALUES ('user1', 'user2', 'You have a new follower.', '/profile/user2', NOW(), 'no', 'no')";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to add notification.");

        // Verify the data was inserted
        $result = $this->mysqli->query("SELECT * FROM notifications WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(1, $result->num_rows, "Notification not found in database.");
    }

    public function testRetrieveNotification()
    {
        // Add a test notification
        $this->mysqli->query("INSERT INTO notifications (user_to, user_from, message, link, datetime, opened, viewed) 
                              VALUES ('user1', 'user2', 'Test notification message', '/profile/user2', NOW(), 'no', 'no')");

        // Retrieve the notification
        $result = $this->mysqli->query("SELECT * FROM notifications WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();

        $this->assertNotEmpty($data, "Failed to retrieve notification.");
        $this->assertEquals('user1', $data['user_to'], "Incorrect 'user_to' value.");
        $this->assertEquals('user2', $data['user_from'], "Incorrect 'user_from' value.");
        $this->assertEquals('Test notification message', $data['message'], "Incorrect message.");
    }

    public function testMarkNotificationAsOpened()
    {
        // Add a test notification
        $this->mysqli->query("INSERT INTO notifications (user_to, user_from, message, link, datetime, opened, viewed) 
                              VALUES ('user1', 'user2', 'Another test notification', '/profile/user2', NOW(), 'no', 'no')");

        // Mark the notification as opened
        $query = "UPDATE notifications SET opened='yes' WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to mark notification as opened.");

        // Verify the change
        $result = $this->mysqli->query("SELECT * FROM notifications WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();
        $this->assertEquals('yes', $data['opened'], "Notification not marked as opened.");
    }

    public function testMarkNotificationAsViewed()
    {
        // Add a test notification
        $this->mysqli->query("INSERT INTO notifications (user_to, user_from, message, link, datetime, opened, viewed) 
                              VALUES ('user1', 'user2', 'Notification to view', '/profile/user2', NOW(), 'no', 'no')");

        // Mark the notification as viewed
        $query = "UPDATE notifications SET viewed='yes' WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to mark notification as viewed.");

        // Verify the change
        $result = $this->mysqli->query("SELECT * FROM notifications WHERE user_to='user1' AND user_from='user2'");
        $data = $result->fetch_assoc();
        $this->assertEquals('yes', $data['viewed'], "Notification not marked as viewed.");
    }

    public function testDeleteNotification()
    {
        // Add a test notification
        $this->mysqli->query("INSERT INTO notifications (user_to, user_from, message, link, datetime, opened, viewed) 
                              VALUES ('user1', 'user2', 'Notification to delete', '/profile/user2', NOW(), 'no', 'no')");

        // Delete the notification
        $query = "DELETE FROM notifications WHERE user_to='user1' AND user_from='user2'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to delete notification.");

        // Verify the deletion
        $result = $this->mysqli->query("SELECT * FROM notifications WHERE user_to='user1' AND user_from='user2'");
        $this->assertEquals(0, $result->num_rows, "Notification not deleted from database.");
    }
}
