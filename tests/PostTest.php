<?php

use PHPUnit\Framework\TestCase;

require_once 'includes/classes/Post.php';

class PostTest extends TestCase {
    private $con;
    private $post;

    // Set up a database connection and create a sample post for testing
    protected function setUp(): void {
        // Set up the database connection
        $dbHost = getenv('DB_HOST');
        $dbUser = getenv('DB_USER');
        $dbPass = getenv('DB_PASS');
        $dbName = getenv('DB_NAME');

        if (empty($dbUser) || empty($dbPass) || empty($dbName)) {
            throw new Exception("Database credentials are not set properly in the environment variables.");
        }

        $this->con = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

        if ($this->con->connect_error) {
            $this->fail("Connection failed: " . $this->con->connect_error);
        }

        // Insert a test post into the database
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('This is a test post', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $lastId = $this->con->insert_id;

        // Create a Post instance
        $this->post = new Post($this->con, $lastId);
    }

    // Clean up the database after each test
    protected function tearDown(): void {
        // Delete the test post
        $this->con->query("DELETE FROM posts WHERE body='This is a test post'");

        // Close the database connection
        $this->con->close();
    }

    // Test fetching the post content from the database
    public function testPostContent() {
        // Fetch the post content directly from the database
        $result = $this->con->query("SELECT body FROM posts WHERE id={$this->post->getPostId()}");
        $row = $result->fetch_assoc();

        // Assert the content matches
        $this->assertEquals("This is a test post", $row['body'], "Post content should match.");
    }

    // Test adding a post to the database
    public function testAddPostToDatabase() {
        // Insert a new post into the database
        $newPostContent = "Another test post";
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('$newPostContent', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $postId = $this->con->insert_id;

        // Verify the post has been added to the database
        $result = $this->con->query("SELECT body FROM posts WHERE id=$postId");
        $row = $result->fetch_assoc();

        // Assert the content matches
        $this->assertEquals($newPostContent, $row['body'], "Post content should match the inserted content.");

        // Clean up the database
        $this->con->query("DELETE FROM posts WHERE id=$postId");
    }

    // Test updating the post content in the database
    public function testUpdatePostContent() {
        // Update the test post's content
        $updatedContent = "Updated test post content";
        $this->con->query("UPDATE posts SET body='$updatedContent' WHERE body='This is a test post'");

        // Fetch the updated post content
        $result = $this->con->query("SELECT body FROM posts WHERE body='$updatedContent'");
        $row = $result->fetch_assoc();

        // Assert the content matches the updated content
        $this->assertEquals($updatedContent, $row['body'], "Updated post content should match the new content.");
    }

    // Test deleting a post from the database
    public function testDeletePostFromDatabase() {
        // Insert a post into the database for deletion
        $deletePostContent = "Post to delete";
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('$deletePostContent', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $postId = $this->con->insert_id;

        // Delete the post from the database
        $this->con->query("DELETE FROM posts WHERE id=$postId");

        // Attempt to retrieve the deleted post
        $result = $this->con->query("SELECT body FROM posts WHERE id=$postId");

        // Assert the post has been deleted
        $this->assertEquals(0, $result->num_rows, "Post should have been deleted from the database.");
    }
}
