<?php

use PHPUnit\Framework\TestCase;

class UserTest extends TestCase {
    private $con;
    private $user;

    protected function setUp(): void {
        // Use environment variables to configure the database connection
        $dbHost = getenv('DB_HOST');
        $dbUser = getenv('DB_USER');
        $dbPass = getenv('DB_PASS');
        $dbName = getenv('DB_NAME');

        // Debugging output (optional)
        echo "DB_HOST: " . var_export($dbHost, true) . "\n";
        echo "DB_USER: " . var_export($dbUser, true) . "\n";
        echo "DB_PASS: " . var_export($dbPass, true) . "\n";
        echo "DB_NAME: " . var_export($dbName, true) . "\n";

        // Check if any required variable is empty
        if (empty($dbUser) || empty($dbPass) || empty($dbName)) {
            throw new Exception("Database credentials are not set properly in the environment variables.");
        }

        // Connect to the test database
        $this->con = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

        // Check the connection
        if ($this->con->connect_error) {
            $this->fail("Connection failed: " . $this->con->connect_error);
        }

        // Insert a test user with hashed password
        $hashedPassword = password_hash('qazXSW13', PASSWORD_DEFAULT);
        $this->con->query("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES ('Test', 'User', 'test_username', 'test@abc.com', '$hashedPassword', CURDATE(), 'assets/images/profile_pics/defaults/head_emerald', 5, 5, 'no', 'friend1,friend2')");

        // Create the User instance with the real connection
        $this->user = new User($this->con, 'test_username');
    }

    protected function tearDown(): void {
        // Remove the test user
        $this->con->query("DELETE FROM users WHERE username='test_username'");
        
        // Close the database connection
        $this->con->close();
    }

    public function testUserExists() {
        $this->assertTrue($this->user->userExists(), "User should exist.");
    }

    public function testGetUsername() {
        $this->assertEquals('test_username', $this->user->getUsername(), "Username should match.");
    }

    public function testGetNumPosts() {
        $this->assertEquals(5, $this->user->getNumPosts(), "Number of posts should be 5.");
    }

    public function testGetFirstAndLastName() {
        $this->assertEquals('Test User', $this->user->getFirstAndLastName(), "Full name should be 'Test User'.");
    }

    public function testGetProfilePic() {
        $this->assertEquals('assets/images/profile_pics/defaults/head_emerald', $this->user->getProfilePic(), "Profile picture should match the inserted value.");
    }

    public function testGetFriendArray() {
        $this->assertEquals('friend1,friend2', $this->user->getFriendArray(), "Friend array should match the inserted value.");
    }

    public function testIsClosed() {
        $this->assertFalse($this->user->isClosed(), "User account should not be closed.");
    }

    public function testGetNumberOfFriendRequest() {
        $this->assertEquals(0, $this->user->getNumberOfFriendRequest(), "User should have 0 friend requests.");
    }
}
