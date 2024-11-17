<?php

use PHPUnit\Framework\TestCase;

class TrendsTest extends TestCase
{
    private $mysqli;

    protected function setUp(): void
    {
        // Set up MySQL connection
        $this->mysqli = new mysqli(
            getenv('DB_HOST'),
            getenv('DB_USER'),
            getenv('DB_PASS'),
            getenv('DB_NAME')
        );

        if ($this->mysqli->connect_error) {
            die("Connection failed: " . $this->mysqli->connect_error);
        }

        // Ensure the table is clean before each test
        $this->mysqli->query("TRUNCATE TABLE trends");
    }

    protected function tearDown(): void
    {
        // Close the database connection
        $this->mysqli->close();
    }

    public function testAddTrend()
    {
        $query = "INSERT INTO trends (title, hits) VALUES ('#PHPUnit', 1)";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to add trend.");

        // Verify the data was inserted
        $result = $this->mysqli->query("SELECT * FROM trends WHERE title='#PHPUnit'");
        $this->assertEquals(1, $result->num_rows, "Trend not found in database.");
    }

    public function testRetrieveTrendByTitle()
    {
        // Add test trend
        $this->mysqli->query("INSERT INTO trends (title, hits) VALUES ('#PHPUnit', 1)");

        // Retrieve the trend
        $result = $this->mysqli->query("SELECT * FROM trends WHERE title='#PHPUnit'");
        $row = $result->fetch_assoc();

        $this->assertNotNull($row, "Trend not retrieved.");
        $this->assertEquals('#PHPUnit', $row['title'], "Incorrect trend title.");
        $this->assertEquals(1, $row['hits'], "Incorrect trend hits.");
    }

    public function testUpdateTrendHits()
    {
        // Add a test trend
        $this->mysqli->query("INSERT INTO trends (title, hits) VALUES ('#PHPUnit', 1)");

        // Update hits
        $query = "UPDATE trends SET hits = hits + 1 WHERE title='#PHPUnit'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to update trend hits.");

        // Verify the update
        $result = $this->mysqli->query("SELECT * FROM trends WHERE title='#PHPUnit'");
        $row = $result->fetch_assoc();

        $this->assertEquals(2, $row['hits'], "Trend hits not updated correctly.");
    }

    public function testDeleteTrend()
    {
        // Add a test trend
        $this->mysqli->query("INSERT INTO trends (title, hits) VALUES ('#PHPUnit', 1)");

        // Delete the trend
        $query = "DELETE FROM trends WHERE title='#PHPUnit'";
        $result = $this->mysqli->query($query);

        $this->assertTrue($result, "Failed to delete trend.");

        // Verify the deletion
        $result = $this->mysqli->query("SELECT * FROM trends WHERE title='#PHPUnit'");
        $this->assertEquals(0, $result->num_rows, "Trend not deleted from database.");
    }

    public function testRetrieveAllTrends()
    {
        // Add test trends
        $this->mysqli->query("INSERT INTO trends (title, hits) VALUES ('#PHPUnit', 1)");
        $this->mysqli->query("INSERT INTO trends (title, hits) VALUES ('#Testing', 2)");

        // Retrieve all trends
        $result = $this->mysqli->query("SELECT * FROM trends");
        $this->assertEquals(2, $result->num_rows, "Incorrect number of trends retrieved.");
    }
}
