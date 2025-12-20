<?php
require_once 'db.php';

// Function to get table structure
function getTableStructure($conn, $tableName) {
    $result = $conn->query("SHOW CREATE TABLE `$tableName`");
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['Create Table'];
    }
    return "Table $tableName not found";
}

// Check each table
echo "<h3>Table Structures:</h3>";
$tables = ['questions', 'question_skill_map', 'answers'];
foreach ($tables as $table) {
    echo "<h4>$table</h4>";
    echo "<pre>" . htmlspecialchars(getTableStructure($conn, $table)) . "</pre><hr>";
}

$conn->close();
?>
