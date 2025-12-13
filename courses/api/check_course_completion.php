<?php
session_start();

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/course_completion_checks.log');

error_log("=== Course Completion Check ===");
error_log("Time: " . date('Y-m-d H:i:s'));
error_log("POST Data: " . print_r($_POST, true));

try {
    require_once __DIR__ . '/db.php';

    if (!isset($conn) || !$conn) {
        throw new Exception('Database connection failed');
    }

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    $user_id   = (int) $_SESSION['user_id'];
    $course_id = 1; // beginner course

    error_log("Forcing completion for User ID: $user_id, Course ID: $course_id");

    // 🔨 DEBUG HAMMER — FORCE COMPLETION
    $stmt = $conn->prepare("
        INSERT INTO user_courses (user_id, course_id, status, completed_at)
        VALUES (?, ?, 'completed', NOW())
        ON DUPLICATE KEY UPDATE
            status = 'completed',
            completed_at = NOW()
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ii", $user_id, $course_id);

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $stmt->close();

    error_log("user_courses updated successfully");

    $response = [
        'success'   => true,
        'completed' => true,
        'message'   => 'Course marked as completed'
    ];

} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());

    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

error_log("Response: " . print_r($response, true));
error_log("=====================" . PHP_EOL);

header('Content-Type: application/json');
echo json_encode($response);
