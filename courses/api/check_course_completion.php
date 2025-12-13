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

    error_log("Checking course completion for User ID: $user_id, Course ID: $course_id");

    // First, get total number of lessons in the course
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_lessons 
        FROM lessons 
        WHERE course_id = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed (total lessons): " . $conn->error);
    }
    
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_lessons = $result->fetch_assoc()['total_lessons'];
    $stmt->close();

    // Then, get number of completed lessons for this user
    $stmt = $conn->prepare("
        SELECT COUNT(*) as completed_lessons 
        FROM user_lessons 
        WHERE user_id = ? AND completed = 1
        AND lesson_id IN (SELECT id FROM lessons WHERE course_id = ?)
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed (completed lessons): " . $conn->error);
    }
    
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $completed_lessons = $result->fetch_assoc()['completed_lessons'];
    $stmt->close();

    error_log("Total lessons: $total_lessons, Completed: $completed_lessons");

    $all_lessons_completed = ($completed_lessons >= $total_lessons);
    $message = $all_lessons_completed 
        ? 'All lessons completed! Course marked as completed.' 
        : 'Not all lessons are completed yet.';

    // Only update course completion if all lessons are done
    if ($all_lessons_completed) {
        $stmt = $conn->prepare("
            INSERT INTO user_courses (user_id, course_id, status, completed_at)
            VALUES (?, ?, 'completed', NOW())
            ON DUPLICATE KEY UPDATE
                status = 'completed',
                completed_at = NOW()
        ");

        if (!$stmt) {
            throw new Exception("Prepare failed (update course): " . $conn->error);
        }

        $stmt->bind_param("ii", $user_id, $course_id);

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        $stmt->close();
    }

    $response = [
        'success'   => true,
        'completed' => $all_lessons_completed,
        'message'   => $message,
        'progress'  => [
            'completed' => (int)$completed_lessons,
            'total'     => (int)$total_lessons
        ]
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
