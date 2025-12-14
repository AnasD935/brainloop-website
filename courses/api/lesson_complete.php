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
    $user_id = (int)$_SESSION['user_id'];
    $lesson_id = (int)$_POST['lesson_id'];
    $next_page = isset($_POST['next_page']) ? htmlspecialchars($_POST['next_page'], ENT_QUOTES, 'UTF-8') : '';

    if ($user_id <= 0 || $lesson_id <= 0 || empty($next_page)) {
        throw new Exception('Invalid user_id or lesson_id');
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

    // Insert or update the lesson completion
    $stmt = $conn->prepare("
        INSERT INTO user_lessons (user_id, lesson_id, completed, completed_at)
        VALUES (?, ?, 1, NOW())
        ON DUPLICATE KEY UPDATE 
            completed = 1,
            completed_at = NOW()
    ");

    if (!$stmt) {
        $error = $conn->error;
        logMessage("Error preparing statement: $error");
        throw new Exception("Prepare failed: " . $error);
    }

    $stmt->bind_param("ii", $user_id, $lesson_id);

    logMessage("Attempting to mark lesson $lesson_id as completed for user $user_id");

    if (!$stmt->execute()) {
        $error = $stmt->error;
        logMessage("Error executing statement: $error");
        throw new Exception("Execute failed: " . $error);
    }

    $rowsAffected = $stmt->affected_rows;
    $isNewRecord = ($rowsAffected === 1); // 1 for insert, 2 for update
    logMessage("Lesson completion recorded. Rows affected: $rowsAffected, Is new record: " . ($isNewRecord ? 'Yes' : 'No'));

    // Check if this completion unlocks the next course
    logMessage("Checking if this completion unlocks the next course...");

    // Get the current course ID from the lesson
    $courseStmt = $conn->prepare("
        SELECT course_id FROM lessons 
        WHERE id = ?
    ");

    if ($courseStmt) {
        $courseStmt->bind_param("i", $lesson_id);
        if ($courseStmt->execute()) {
            $result = $courseStmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $current_course_id = $row['course_id'];
                logMessage("Current course ID: $current_course_id");

                // Get total lessons in current course
                $totalStmt = $conn->prepare("
                    SELECT COUNT(*) as total FROM lessons 
                    WHERE course_id = ?
                ");

                if ($totalStmt) {
                    $totalStmt->bind_param("i", $current_course_id);
                    if ($totalStmt->execute()) {
                        $totalResult = $totalStmt->get_result();
                        $totalRow = $totalResult->fetch_assoc();
                        $totalLessons = $totalRow['total'];
                        logMessage("Total lessons in course $current_course_id: $totalLessons");

                        // Get completed lessons for this user in current course
                        $completedStmt = $conn->prepare("
                            SELECT COUNT(DISTINCT ul.lesson_id) as completed 
                            FROM user_lessons ul
                            JOIN lessons l ON ul.lesson_id = l.id
                            WHERE ul.user_id = ? AND l.course_id = ? AND ul.completed = 1
                        ");

                        if ($completedStmt) {
                            $completedStmt->bind_param("ii", $user_id, $current_course_id);
                            if ($completedStmt->execute()) {
                                $completedResult = $completedStmt->get_result();
                                $completedRow = $completedResult->fetch_assoc();
                                $completedLessons = $completedRow['completed'];
                                logMessage("User $user_id has completed $completedLessons out of $totalLessons lessons in course $current_course_id");

                                // Check if all lessons are completed
                                if ($completedLessons >= $totalLessons) {
                                    logMessage("User $user_id has completed all $totalLessons lessons in course $current_course_id");

                                    // Get the next course ID (assuming courses are sequential)
                                    $nextCourseStmt = $conn->prepare("
                                        SELECT id FROM courses 
                                        WHERE id > ? 
                                        ORDER BY id ASC 
                                        LIMIT 1
                                    ");

                                    if ($nextCourseStmt) {
                                        $nextCourseStmt->bind_param("i", $current_course_id);
                                        if ($nextCourseStmt->execute()) {
                                            $nextCourseResult = $nextCourseStmt->get_result();
                                            if ($nextCourseRow = $nextCourseResult->fetch_assoc()) {
                                                $nextCourseId = $nextCourseRow['id'];
                                                logMessage("Next course ID to unlock: $nextCourseId");

                                                // Unlock the next course for the user
                                                $unlockStmt = $conn->prepare("INSERT INTO user_courses (user_id, course_id, unlocked, unlocked_at) VALUES (?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()");
                                                if ($unlockStmt) {
                                                    $unlockStmt->bind_param("ii", $user_id, $nextCourseId);
                                                    if ($unlockStmt->execute()) {
                                                        logMessage("Successfully unlocked course $nextCourseId for user $user_id");
                                                    } else {
                                                        logMessage("Error unlocking course: " . $unlockStmt->error);
                                                    }
                                                    $unlockStmt->close();
                                                } else {
                                                    logMessage("Error preparing unlock statement: " . $conn->error);
                                                }

                                                logMessage("Next course $nextCourseId is ready to be unlocked for user $user_id");
                                            } else {
                                                logMessage("No next course found after course $current_course_id");
                                            }
                                        }
                                        $nextCourseStmt->close();
                                    }
                                }
                            }
                            $completedStmt->close();
                        }
                    }
                    $totalStmt->close();
                }
            }
            $courseStmt->close();
        } else {
            logMessage("Error getting course ID: " . $courseStmt->error);
        }
    } else {
        logMessage("Error preparing course ID statement: " . $conn->error);
    }

    $stmt->close();
    $conn->close();

    logMessage("Success: User $user_id completed lesson $lesson_id. Next page: $next_page");

    // Return success response
    echo json_encode([
        'status' => 'success',
        'message' => 'Lesson completed successfully',
        'redirect' => $next_page
    ]);

} catch (Exception $e) {
    // Log the error
    $errorMessage = $e->getMessage();
    logMessage("Error: " . $errorMessage);

    // Return error response
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $errorMessage
    ]);
}