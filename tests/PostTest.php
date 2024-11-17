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

        // Create a test post with all required fields including 'likes', 'user_closed', 'deleted', and 'image'
        $this->con->query("INSERT INTO posts (body, added_by, date_added, user_to, user_closed, deleted, likes, image) 
                          VALUES ('This is a test post', 'test_user', NOW(), 'recipient_user', 0, 0, 0, 'test_image.jpg')");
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
        $this->assertEquals("This is a test post", $this->post->getContent(), "Post content should match.");
    }

    public function testAddPostToDatabase() {
        // Insert a new post with 'likes', 'user_to', 'user_closed', 'deleted', and 'image' fields
        $newPostContent = "Another test post";
        $userTo = 'recipient_user';
        $userClosed = 0; // assuming user_closed is a boolean (0 or 1)
        $deleted = 0; // assuming deleted is a boolean (0 or 1)
        $likes = 0; // Assuming likes is an integer field
        $image = 'test_image.jpg'; // Assuming image is a string field
        $this->con->query("INSERT INTO posts (body, added_by, date_added, user_to, user_closed, deleted, likes, image) 
                          VALUES ('$newPostContent', 'test_user', NOW(), '$userTo', '$userClosed', '$deleted', '$likes', '$image')");
        $postId = $this->con->insert_id;

        // Retrieve the inserted post
        $result = $this->con->query("SELECT body, user_to, user_closed, deleted, likes, image FROM posts WHERE id=$postId");
        $row = $result->fetch_assoc();

        // Assert the post content, user_to, user_closed, deleted, likes, and image fields
        $this->assertEquals($newPostContent, $row['body'], "Post content in the database should match.");
        $this->assertEquals($userTo, $row['user_to'], "The 'user_to' field in the database should match.");
        $this->assertEquals($userClosed, $row['user_closed'], "The 'user_closed' field in the database should match.");
        $this->assertEquals($deleted, $row['deleted'], "The 'deleted' field in the database should match.");
        $this->assertEquals($likes, $row['likes'], "The 'likes' field in the database should match.");
        $this->assertEquals($image, $row['image'], "The 'image' field in the database should match.");

        // Clean up
        $this->con->query("DELETE FROM posts WHERE id=$postId");
    }

    public function testUpdatePostContent() {
        // Update the test post's content, user_to, user_closed, deleted, likes, and image fields
        $updatedContent = "Updated test post content";
        $updatedUserTo = 'another_user';
        $updatedUserClosed = 1; // assuming user_closed is a boolean (0 or 1)
        $updatedDeleted = 1; // assuming deleted is a boolean (0 or 1)
        $updatedLikes = 10; // Assuming likes is an integer field
        $updatedImage = 'updated_image.jpg'; // Assuming image is a string field
        $this->con->query("UPDATE posts SET body='$updatedContent', user_to='$updatedUserTo', user_closed='$updatedUserClosed', 
                          deleted='$updatedDeleted', likes='$updatedLikes', image='$updatedImage' WHERE body='This is a test post'");

        // Retrieve the updated post
        $result = $this->con->query("SELECT body, user_to, user_closed, deleted, likes, image FROM posts WHERE body='$updatedContent'");
        $row = $result->fetch_assoc();

        // Assert the updated content, user_to, user_closed, deleted, likes, and image fields
        $this->assertEquals($updatedContent, $row['body'], "Updated post content in the database should match.");
        $this->assertEquals($updatedUserTo, $row['user_to'], "Updated 'user_to' field should match.");
        $this->assertEquals($updatedUserClosed, $row['user_closed'], "Updated 'user_closed' field should match.");
        $this->assertEquals($updatedDeleted, $row['deleted'], "Updated 'deleted' field should match.");
        $this->assertEquals($updatedLikes, $row['likes'], "Updated 'likes' field should match.");
        $this->assertEquals($updatedImage, $row['image'], "Updated 'image' field should match.");
    }

    public function testDeletePostFromDatabase() {
        // Insert a post for deletion
        $deletePostContent = "Post to delete";
        $userTo = 'recipient_user';
        $userClosed = 0;
        $deleted = 0; // assuming deleted is a boolean (0 or 1)
        $likes = 0; // Assuming likes is an integer field
        $image = 'test_image.jpg'; // Assuming image is a string field
        $this->con->query("INSERT INTO posts (body, added_by, date_added, user_to, user_closed, deleted, likes, image) 
                          VALUES ('$deletePostContent', 'test_user', NOW(), '$userTo', '$userClosed', '$deleted', '$likes', '$image')");
        $postId = $this->con->insert_id;

        // Delete the post
        $this->con->query("DELETE FROM posts WHERE id=$postId");

        // Try to retrieve the deleted post
        $result = $this->con->query("SELECT body FROM posts WHERE id=$postId");

        // Assert that no rows were found
        $this->assertEquals(0, $result->num_rows, "Post should be deleted from the database.");
    }
}
