<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "brainstorm";

// Create connection with error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to ensure proper encoding
$conn->set_charset("utf8mb4");

// Enable error reporting for mysqli
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to check if table exists
function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

// Function to convert table to InnoDB if not already
function ensureInnoDB($conn, $table) {
    $result = $conn->query("SHOW TABLE STATUS LIKE '$table'");
    if ($result && $row = $result->fetch_assoc()) {
        if (strtoupper($row['Engine']) !== 'INNODB') {
            $conn->query("ALTER TABLE `$table` ENGINE=InnoDB");
        }
    }
}

// Check and convert necessary tables to InnoDB
$tables = ['questions', 'question_skills', 'answers'];
foreach ($tables as $table) {
    if (tableExists($conn, $table)) {
        ensureInnoDB($conn, $table);
    }
}