<?php

use PHPUnit\Framework\TestCase;

require_once 'includes/classes/Post.php';

class PostTest extends TestCase {
    private $con;
    private $post;
    private $postId;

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

        // Create a test post and get its ID (Including all fields with non-default values)
        $this->con->query("INSERT INTO posts (body, added_by, date_added, deleted, image, likes, user_closed, user_to) 
                          VALUES ('This is a test post', 'test_user', NOW(), 0, '', 0, 0, 'test_user_to')");
        $this->postId = $this->con->insert_id;

        // Instantiate the Post object with the newly created post ID
        $this->post = new Post($this->con, $this->postId);
    }

    // Clean up the test post after tests are done
    protected function tearDown(): void {
        // Remove the test post from the database
        $this->con->query("DELETE FROM posts WHERE id = $this->postId");

        // Close the database connection
        $this->con->close();
    }

    // Test post content retrieval
    public function testPostContent() {
        // You can directly check the post content by querying the database
        $result = $this->con->query("SELECT body FROM posts WHERE id = $this->postId");
        $row = $result->fetch_assoc();

        // Assert the post content matches
        $this->assertEquals('This is a test post', $row['body'], "Post content should match.");
    }

    // Test adding a post to the database
    public function testAddPostToDatabase() {
        $newPostContent = "Another test post";
        $this->con->query("INSERT INTO posts (body, added_by, date_added, deleted, image, likes, user_closed, user_to) 
                          VALUES ('$newPostContent', 'test_user', NOW(), 0, '', 0, 0, 'test_user_to')");

        $newPostId = $this->con->insert_id;
        $result = $this->con->query("SELECT body FROM posts WHERE id = $newPostId");
        $row = $result->fetch_assoc();

        // Assert the post content matches
        $this->assertEquals($newPostContent, $row['body'], "New post content should match.");

        // Clean up the newly inserted post
        $this->con->query("DELETE FROM posts WHERE id = $newPostId");
    }

    // Test updating post content
    public function testUpdatePostContent() {
        $updatedContent = "Updated test post content";
        $this->con->query("UPDATE posts SET body = '$updatedContent' WHERE id = $this->postId");

        // Retrieve the updated post
        $result = $this->con->query("SELECT body FROM posts WHERE id = $this->postId");
        $row = $result->fetch_assoc();

        // Assert the updated content matches
        $this->assertEquals($updatedContent, $row['body'], "Updated post content should match.");
    }

    // Test deleting a post from the database
    public function testDeletePostFromDatabase() {
        // Delete the post
        $this->con->query("DELETE FROM posts WHERE id = $this->postId");

        // Try to retrieve the deleted post
        $result = $this->con->query("SELECT body FROM posts WHERE id = $this->postId");

        // Assert no rows are returned, meaning the post was deleted
        $this->assertEquals(0, $result->num_rows, "Post should be deleted from the database.");
    }
}
?>
