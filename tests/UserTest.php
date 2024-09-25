<?php
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase {
    private $con;
    private $user;

    protected function setUp(): void {
        // Connect to the test database
        $this->con = new mysqli('localhost', 'root', 'qazXSW@13', 'test_social');
        // $this->con = new mysqli('localhost', 'ggehgokt_adm', 'qazXSW@1393', 'ggehgokt_testsocial');
        // $this->con = new mysqli('glc43.hostico.ro', 'ggehgokt_adm', 'qazXSW@1393', 'ggehgokt_testsocial');

        // Check the connection
        if ($this->con->connect_error) {
            $this->fail("Connection failed: " . $this->con->connect_error);
        }

        // Insert a test user
        $this->con->query("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES ('Test', 'User', 'test_username', 'test@abc.com', 'qazXSW13', CURDATE(), 'assets/images/profile_pics/defaults/head_emerald', 5, 5, 'no', 'friend1,friend2')");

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

    // More tests can be added to check friend-related functionalities
}
