<?php

use PHPUnit\Framework\TestCase;

require_once 'includes/classes/Comment.php';

class CommentTest extends TestCase {
    private $con;
    private $comment;
    private $commentId;
    private $postId;  // Assume this post exists for testing

    // Set up a database connection and create a sample comment for testing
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

        // Assuming the post already exists for comment testing
        $this->postId = 1;  // Adjust this to a valid post ID in your test database

        // Create a test comment and get its ID
        $this->con->query("INSERT INTO comments (post_id, user_id, content, date_added, deleted) 
                          VALUES ($this->postId, 'test_user', 'This is a test comment', NOW(), 0)");
        $this->commentId = $this->con->insert_id;

        // Instantiate the Comment object with the newly created comment ID
        $this->comment = new Comment($this->con, $this->commentId);
    }

    // Clean up the test comment after tests are done
    protected function tearDown(): void {
        // Remove the test comment from the database
        $this->con->query("DELETE FROM comments WHERE id = $this->commentId");

        // Close the database connection
        $this->con->close();
    }

    // Test comment content retrieval
    public function testCommentContent() {
        // Retrieve the content directly from the database
        $result = $this->con->query("SELECT content FROM comments WHERE id = $this->commentId");
        $row = $result->fetch_assoc();

        // Assert the comment content matches
        $this->assertEquals('This is a test comment', $row['content'], "Comment content should match.");
    }

    // Test adding a comment to the database
    public function testAddCommentToDatabase() {
        $newCommentContent = "Another test comment";
        $this->con->query("INSERT INTO comments (post_id, user_id, content, date_added, deleted) 
                          VALUES ($this->postId, 'test_user', '$newCommentContent', NOW(), 0)");

        $newCommentId = $this->con->insert_id;
        $result = $this->con->query("SELECT content FROM comments WHERE id = $newCommentId");
        $row = $result->fetch_assoc();

        // Assert the comment content matches
        $this->assertEquals($newCommentContent, $row['content'], "New comment content should match.");

        // Clean up the newly inserted comment
        $this->con->query("DELETE FROM comments WHERE id = $newCommentId");
    }

    // Test updating comment content
    public function testUpdateCommentContent() {
        $updatedContent = "Updated test comment content";
        $this->con->query("UPDATE comments SET content = '$updatedContent' WHERE id = $this->commentId");

        // Retrieve the updated comment
        $result = $this->con->query("SELECT content FROM comments WHERE id = $this->commentId");
        $row = $result->fetch_assoc();

        // Assert the updated content matches
        $this->assertEquals($updatedContent, $row['content'], "Updated comment content should match.");
    }

    // Test deleting a comment from the database
    public function testDeleteCommentFromDatabase() {
        // Delete the comment
        $this->con->query("DELETE FROM comments WHERE id = $this->commentId");

        // Try to retrieve the deleted comment
        $result = $this->con->query("SELECT content FROM comments WHERE id = $this->commentId");

        // Assert no rows are returned, meaning the comment was deleted
        $this->assertEquals(0, $result->num_rows, "Comment should be deleted from the database.");
    }
}
?>
