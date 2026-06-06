<?php
// Database connection settings
$host = "localhost";       // Database server hostname
$user = "root";            // Database username
$pass = "";                // Database password
$dbname = "waste_management_system"; // Database name

// Create a new MySQLi connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check if the connection was successful
if ($conn->connect_error) {
    // If connection fails, terminate the script and display error
    die("Connection failed: " . $conn->connect_error);
}

// Set the character set for the connection to support UTF-8
$conn->set_charset("utf8mb4");
?>