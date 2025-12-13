<?php


$host = "localhost";
$user = "root";
$pass = "";
$dbname = "brainstorm";

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die(json_encode([
        'status' => 'error', 
        'message' => 'Database connection failed',
        'error' => $conn->connect_error
    ]));
}

// Set charset to utf8mb4 for full Unicode support
$conn->set_charset("utf8mb4");

?>
