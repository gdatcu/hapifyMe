<?php

use PHPUnit\Framework\TestCase;

class UserTest extends TestCase {
    private $con;
    private $user;

    protected function setUp(): void {
        $dbHost = getenv('DB_HOST') ?: 'localhost';
        $dbUser = getenv('DB_USER') ?: 'root';
        $dbPass = getenv('DB_PASS') ?: '';
        $dbName = getenv('DB_NAME') ?: 'test_db';

        if (empty($dbUser) || empty($dbName)) {
            $this->markTestSkipped("Database credentials are not set.");
        }

        $this->con = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

        if ($this->con->connect_error) {
            $this->fail("Database connection failed: " . $this->con->connect_error);
        }

        $this->createTestUser();
        $this->user = new User($this->con, 'test_username');
    }

    private function createTestUser(): void {
        $hashedPassword = password_hash('qazXSW13', PASSWORD_DEFAULT);
        $this->con->query("INSERT INTO users 
            (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) 
            VALUES 
            ('Test', 'User', 'test_username', 'test@abc.com', '$hashedPassword', CURDATE(), 'assets/images/profile_pics/defaults/head_emerald', 5, 5, 'no', 'friend1,friend2')");
    }

    protected function tearDown(): void {
        $this->con->query("DELETE FROM users WHERE username='test_username'");
        $this->con->close();
    }

    public function testUserExists() {
        $this->assertTrue($this->user->userExists(), "User should exist in the database.");
    }

    public function testGetUsername() {
        $this->assertEquals('test_username', $this->user->getUsername(), "The username should match.");
    }

    public function testGetNumPosts() {
        $this->assertEquals(5, $this->user->getNumPosts(), "The number of posts should match.");
    }

    public function testGetFirstAndLastName() {
        $this->assertEquals('Test User', $this->user->getFirstAndLastName(), "The full name should match.");
    }

    public function testGetProfilePic() {
        $this->assertEquals('assets/images/profile_pics/defaults/head_emerald', $this->user->getProfilePic(), "The profile picture should match.");
    }

    public function testGetFriendArray() {
        $this->assertEquals('friend1,friend2', $this->user->getFriendArray(), "The friend array should match.");
    }

    public function testIsClosed() {
        $this->assertFalse($this->user->isClosed(), "The account should not be closed.");
    }

    public function testGetNumberOfFriendRequest() {
        $this->assertEquals(0, $this->user->getNumberOfFriendRequest(), "The user should have 0 friend requests.");
    }

    public function testNonExistentUser() {
        $nonExistentUser = new User($this->con, 'nonexistent_username');
        $this->assertFalse($nonExistentUser->userExists(), "Nonexistent user should not exist.");
    }

    public function testUpdateProfilePic() {
        $newPic = 'assets/images/profile_pics/defaults/head_red';
        $this->user->updateProfilePic($newPic);
        $this->assertEquals($newPic, $this->user->getProfilePic(), "The profile picture should update correctly.");
    }
}
