<?php
// Start the session
session_start();

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors to users

// Set headers for JSON response
header('Content-Type: application/json');

// Initialize logging
$logFile = __DIR__ . '/debug.log';

// Simple logging function
function logMessage($message) {
    global $logFile;
    $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    return $logMessage;
}

try {
    logMessage("=== New Request ===");
    logMessage("POST data: " . print_r($_POST, true));

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not authenticated');
    }

    // Validate required parameters
    if (!isset($_POST['lesson_id']) || !isset($_POST['next_page'])) {
        throw new Exception('Missing required parameters');
    }

    // Sanitize inputs
    $user_id   = (int) $_SESSION['user_id'];
    $lesson_id = (int) $_POST['lesson_id'];
    $next_page = htmlspecialchars($_POST['next_page'], ENT_QUOTES, 'UTF-8');

    if ($user_id <= 0 || $lesson_id <= 0 || empty($next_page)) {
        throw new Exception('Invalid input');
    }

    // Include database connection
    require_once __DIR__ . '/db.php';

    // Check if user_lessons table exists, create if not
    $tableCheck = $conn->query("SHOW TABLES LIKE 'user_lessons'");
    if ($tableCheck->num_rows == 0) {
        $createTable = $conn->query("
            CREATE TABLE IF NOT EXISTS user_lessons (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                lesson_id INT NOT NULL,
                completed TINYINT(1) DEFAULT 0,
                completed_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY user_lesson (user_id, lesson_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        if (!$createTable) {
            throw new Exception("Failed to create user_lessons table: " . $conn->error);
        }
    }

    // Insert or update lesson completion
    $stmt = $conn->prepare("
        INSERT INTO user_lessons (user_id, lesson_id, completed, completed_at)
        VALUES (?, ?, 1, NOW())
        ON DUPLICATE KEY UPDATE
            completed = 1,
            completed_at = NOW()
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ii", $user_id, $lesson_id);
    $stmt->execute();

    logMessage("Lesson $lesson_id marked completed for user $user_id");

    // ================= COURSE COMPLETION CHECK =================

    // Get course ID for this lesson
    $courseStmt = $conn->prepare("SELECT course_id FROM lessons WHERE id = ?");
    $courseStmt->bind_param("i", $lesson_id);
    $courseStmt->execute();
    $courseResult = $courseStmt->get_result();

    if ($courseRow = $courseResult->fetch_assoc()) {

        $current_course_id = (int) $courseRow['course_id'];
        logMessage("Current course ID: $current_course_id");

        // Total lessons in course
        $totalStmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM lessons
            WHERE course_id = ?
        ");
        $totalStmt->bind_param("i", $current_course_id);
        $totalStmt->execute();
        $totalLessons = (int) $totalStmt->get_result()->fetch_assoc()['total'];

        // Completed lessons by user
        $completedStmt = $conn->prepare("
            SELECT COUNT(DISTINCT ul.lesson_id) AS completed
            FROM user_lessons ul
            JOIN lessons l ON ul.lesson_id = l.id
            WHERE ul.user_id = ? 
              AND l.course_id = ? 
              AND ul.completed = 1
        ");
        $completedStmt->bind_param("ii", $user_id, $current_course_id);
        $completedStmt->execute();
        $completedLessons = (int) $completedStmt->get_result()->fetch_assoc()['completed'];

        logMessage("Completed $completedLessons / $totalLessons lessons");
        if ($completedLessons >= $totalLessons) {

            logMessage("All lessons completed for course $current_course_id");

            // Mark CURRENT course as completed
            $completeCourseStmt = $conn->prepare("
                INSERT INTO user_courses (user_id, course_id, status, completed_at)
                VALUES (?, ?, 'completed', NOW())
                ON DUPLICATE KEY UPDATE
                    status = 'completed',
                    completed_at = NOW()
            ");
            $completeCourseStmt->bind_param("ii", $user_id, $current_course_id);
            $completeCourseStmt->execute();
            $completeCourseStmt->close();

            // Get NEXT course
            $nextCourseStmt = $conn->prepare("
                SELECT id FROM courses
                WHERE id > ?
                ORDER BY id ASC
                LIMIT 1
            ");
            $nextCourseStmt->bind_param("i", $current_course_id);
            $nextCourseStmt->execute();
            $nextCourseResult = $nextCourseStmt->get_result();

            if ($nextCourseRow = $nextCourseResult->fetch_assoc()) {

                $nextCourseId = (int) $nextCourseRow['id'];
                logMessage("Unlocking next course: $nextCourseId");

                // Unlock NEXT course (in_progress)
                $unlockStmt = $conn->prepare("
                    INSERT INTO user_courses (user_id, course_id, status)
                    VALUES (?, ?, 'in_progress')
                    ON DUPLICATE KEY UPDATE
                        status = IF(status = 'locked', 'in_progress', status)
                ");
                $unlockStmt->bind_param("ii", $user_id, $nextCourseId);
                $unlockStmt->execute();
                $unlockStmt->close();
            }

            $nextCourseStmt->close();
        }

        $totalStmt->close();
        $completedStmt->close();
    }

    $courseStmt->close();
    $stmt->close();
    $conn->close();

    // Success response
    echo json_encode([
        'status'   => 'success',
        'message'  => 'Lesson completed successfully',
        'redirect' => $next_page
    ]);

} catch (Exception $e) {

    logMessage("Error: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}
