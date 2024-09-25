<?php
use PHPUnit\Framework\TestCase;

require_once 'includes/classes/Post.php';

class PostTest extends TestCase {
    private $post;

    protected function setUp(): void {
        // Assuming Post class constructor takes post content and user id
        $this->post = new Post("This is a test post", 1);
    }

    public function testPostContent() {
        $this->assertEquals("This is a test post", $this->post->getContent());
    }

    // Additional tests for other methods...
}
