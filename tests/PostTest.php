<?php

use PHPUnit\Framework\TestCase;

require_once 'includes/classes/Post.php';

class PostTest extends TestCase {
    private $con;
    private $post;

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

        // Create a test post
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('This is a test post', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $lastId = $this->con->insert_id;

        // Assuming Post constructor takes post ID
        $this->post = new Post($this->con, $lastId);
    }

    protected function tearDown(): void {
        // Remove the test post
        $this->con->query("DELETE FROM posts WHERE body='This is a test post'");

        // Close the database connection
        $this->con->close();
    }

    public function testPostContent() {
        // Directly fetch the post content from the database
        $result = $this->con->query("SELECT body FROM posts WHERE id={$this->post->getPostId()}");
        $row = $result->fetch_assoc();

        // Assert the post content
        $this->assertEquals("This is a test post", $row['body'], "Post content should match.");
    }

    public function testAddPostToDatabase() {
        // Insert a new post
        $newPostContent = "Another test post";
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('$newPostContent', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $postId = $this->con->insert_id;

        // Retrieve the inserted post
        $result = $this->con->query("SELECT body FROM posts WHERE id=$postId");
        $row = $result->fetch_assoc();

        // Assert the post content
        $this->assertEquals($newPostContent, $row['body'], "Post content in the database should match.");

        // Clean up
        $this->con->query("DELETE FROM posts WHERE id=$postId");
    }

    public function testUpdatePostContent() {
        // Update the test post's content
        $updatedContent = "Updated test post content";
        $this->con->query("UPDATE posts SET body='$updatedContent' WHERE body='This is a test post'");

        // Retrieve the updated post
        $result = $this->con->query("SELECT body FROM posts WHERE body='$updatedContent'");
        $row = $result->fetch_assoc();

        // Assert the updated content
        $this->assertEquals($updatedContent, $row['body'], "Updated post content in the database should match.");
    }

    public function testDeletePostFromDatabase() {
        // Insert a post for deletion
        $deletePostContent = "Post to delete";
        $this->con->query("INSERT INTO posts (body, added_by, date_added, image, user_to, user_closed, deleted, likes) 
                          VALUES ('$deletePostContent', 'test_user', NOW(), 'image.jpg', 'user_to_value', 'no', '0', '0')");
        $postId = $this->con->insert_id;

        // Delete the post
        $this->con->query("DELETE FROM posts WHERE id=$postId");

        // Try to retrieve the deleted post
        $result = $this->con->query("SELECT body FROM posts WHERE id=$postId");

        // Assert that no rows were found
        $this->assertEquals(0, $result->num_rows, "Post should be deleted from the database.");
    }
}
