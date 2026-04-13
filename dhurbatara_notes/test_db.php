<?php
require_once __DIR__ . '/includes/db_connect.php';

echo "Database connection: ";
if ($conn->connect_error) {
    echo "FAILED - " . $conn->connect_error;
} else {
    echo "SUCCESS<br>";
    
    // Check if tables exist
    $tables = ['users', 'notes'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "Table '$table' exists<br>";
        } else {
            echo "Table '$table' MISSING<br>";
        }
    }
    
    // Check notes count
    $result = $conn->query("SELECT COUNT(*) as cnt FROM notes");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Notes in database: " . $row['cnt'] . "<br>";
    }
}

$conn->close();
?>