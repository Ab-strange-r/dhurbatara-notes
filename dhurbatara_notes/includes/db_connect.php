<?php
// Database connection settings for XAMPP
$db_host = 'localhost';
$db_user = 'root';        // XAMPP default user
$db_pass = '';            // XAMPP default has empty password
$db_name = 'dhurbatara_notes_db';

// Create a new MySQLi connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check the connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Set character set to UTF-8 for proper text handling
$conn->set_charset('utf8mb4');
