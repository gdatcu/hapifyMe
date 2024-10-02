<?php

use PHPUnit\Framework\TestCase;

require_once './config/config.php';  // Ensure correct path to your config file
require_once './includes/classes/Post.php';  // Ensure correct path to Post class
require_once './includes/classes/User.php';  // Ensure correct path to User class

class PostTest extends TestCase
{
    private $db;
    private $post;
    private $user;
    private $user2;

    protected function setUp(): void
    {
        // Set up database connection
        $this->db = new mysqli('localhost', 'root', 'qazXSW@13', 'test_social');  // Use your test database

        // Insert a test user with hashed password
        $hashedPassword = password_hash('password123', PASSWORD_DEFAULT);
        
        // Create test users
        $this->db->query("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES ('Test', 'User', 'testuser1', 'test1@abc.com', '$hashedPassword', CURDATE(), 'assets/images/profile_pics/defaults/head_emerald', 5, 5, 'no', 'friend1,friend2')");
        $this->db->query("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES ('Test', 'User', 'testuser2', 'test2@abc.com', '$hashedPassword', CURDATE(), 'assets/images/profile_pics/defaults/head_emerald', 5, 5, 'no', 'friend1,friend2')");

        // Create User objects
        $this->user = new User($this->db, 'testuser1');
        $this->user2 = new User($this->db, 'testuser2');

        // Create Post object
        $this->post = new Post($this->db, $this->user);
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->query("DELETE FROM posts WHERE added_by IN ('testuser1', 'testuser2')");
        $this->db->query("DELETE FROM users WHERE username IN ('testuser1', 'testuser2')");

        // Close DB connection
        $this->db->close();
    }

    public function testSubmitPost()
    {
        $body = "This is a test post.";
        $postedTo = "none";
        $userTo = "testuser2";
        $isPosted = $this->post->submitPost($body, $userTo, $postedTo);

        $this->assertTrue($isPosted, "Post should be successfully submitted.");

        // Check if post exists in the database
        $result = $this->db->query("SELECT * FROM posts WHERE body='This is a test post.' AND added_by='testuser1'");
        $this->assertEquals(1, $result->num_rows, "Post should be present in the database.");
    }

    public function testLoadPostsFriends()
    {
        // Insert a post
        $this->db->query("INSERT INTO posts (body, added_by, user_to, date_added, deleted) 
                          VALUES ('Test post from friend', 'testuser1', 'testuser2', NOW(), 'no')");

        $data = ['page' => 1];
        ob_start();
        $this->post->loadPostsFriends($data, 10);
        $output = ob_get_clean();

        $this->assertStringContainsString('Test post from friend', $output, "The friend's post should be loaded.");
    }

    public function testLoadProfilePosts()
    {
        // Insert a post for testuser2
        $this->db->query("INSERT INTO posts (body, added_by, user_to, date_added, deleted) 
                          VALUES ('Test post on profile', 'testuser2', 'testuser1', NOW(), 'no')");

        $data = ['page' => 1, 'profileUsername' => 'testuser2'];
        ob_start();
        $this->post->loadProfilePosts($data, 10);
        $output = ob_get_clean();

        $this->assertStringContainsString('Test post on profile', $output, "Profile post should be loaded.");
    }

    public function testGetSinglePost()
    {
        // Insert a single post
        $this->db->query("INSERT INTO posts (body, added_by, user_to, date_added, deleted) 
                          VALUES ('Single post content', 'testuser1', 'none', NOW(), 'no')");
        $postId = $this->db->insert_id;

        ob_start();
        $this->post->getSinglePost($postId);
        $output = ob_get_clean();

        $this->assertStringContainsString('Single post content', $output, "The single post should be displayed.");
    }
}
