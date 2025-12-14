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

    // Ensure the course is marked as completed in user_courses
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
        
        // Get the next course in sequence
        $nextCourseStmt = $conn->prepare("
            SELECT c2.id, c2.is_free, c2.title as next_course_title
            FROM courses c1
            JOIN courses c2 ON c2.course_order = c1.course_order + 1
            WHERE c1.id = ?
            LIMIT 1
        ");
        
        if ($nextCourseStmt) {
            $nextCourseStmt->bind_param("i", $course_id);
            if ($nextCourseStmt->execute()) {
                $nextCourse = $nextCourseStmt->get_result()->fetch_assoc();
                if ($nextCourse) {
                    $nextCourseId = $nextCourse['id'];
                    $isFree = (bool)$nextCourse['is_free'];
                    $nextCourseTitle = $nextCourse['next_course_title'];
                    
                    // Check if user is subscribed (from users table)
                    $subCheck = $conn->prepare("SELECT is_subscribed FROM users WHERE id = ?");
                    $isSubscribed = false;
                    
                    if ($subCheck) {
                        $subCheck->bind_param("i", $user_id);
                        if ($subCheck->execute()) {
                            $result = $subCheck->get_result();
                            if ($row = $result->fetch_assoc()) {
                                $isSubscribed = (bool)$row['is_subscribed'];
                            }
                        }
                        $subCheck->close();
                    }
                    
                    // Only unlock if course is free or user is subscribed
                    if ($isFree || $isSubscribed) {
                        $unlockStmt = $conn->prepare("
                            INSERT INTO user_courses (user_id, course_id, status)
                            VALUES (?, ?, 'in_progress')
                            ON DUPLICATE KEY UPDATE status = 'in_progress'
                        ");
                        
                        if ($unlockStmt) {
                            $unlockStmt->bind_param("ii", $user_id, $nextCourseId);
                            if (!$unlockStmt->execute()) {
                                error_log("Failed to unlock course $nextCourseId: " . $unlockStmt->error);
                            } else {
                                error_log("Successfully unlocked course $nextCourseId ($nextCourseTitle) for user $user_id");
                            }
                            $unlockStmt->close();
                        }
                    } else {
                        error_log("Course $nextCourseId ($nextCourseTitle) requires subscription. User $user_id is not subscribed.");
                    }
                }
            }
            $nextCourseStmt->close();
        }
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



if ($all_lessons_completed) {
    // Get next course
    $stmt = $conn->prepare("
        SELECT c2.id
        FROM courses c1
        JOIN courses c2 ON c2.id = c1.id + 1
        WHERE c1.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $nextCourse = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($nextCourse) {
        $nextCourseId = $nextCourse['id'];
        
        // Unlock the next course by setting status to 'in_progress'
        $unlockStmt = $conn->prepare("
            INSERT INTO user_courses (user_id, course_id, status)
            VALUES (?, ?, 'in_progress')
            ON DUPLICATE KEY UPDATE 
                status = 'in_progress'
        ");
        
        if ($unlockStmt) {
            $unlockStmt->bind_param("ii", $user_id, $nextCourseId);
            if (!$unlockStmt->execute()) {
                error_log("Failed to unlock next course: " . $unlockStmt->error);
            } else {
                error_log("Successfully unlocked course $nextCourseId (status: in_progress) for user $user_id");
            }
            $unlockStmt->close();
        } else {
            error_log("Error preparing unlock statement: " . $conn->error);
        }
    }

    if ($nextCourse) {

        // If next course is paid, check subscription
        if ((int)$nextCourse['is_free'] === 0) {
            $stmt = $conn->prepare("SELECT is_subscriber FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $isSubscriber = (int)$stmt->get_result()->fetch_assoc()['is_subscriber'];
            $stmt->close();

            if (!$isSubscriber) {
                // Do NOT unlock paid course
                $response['next_course_locked'] = true;
                return;
            }
        }

        // Unlock next course
        $stmt = $conn->prepare("
            INSERT INTO user_courses (user_id, course_id, status, started_at)
            VALUES (?, ?, 'in_progress', NOW())
            ON DUPLICATE KEY UPDATE
                status = 'in_progress'
        ");
        $stmt->bind_param("ii", $user_id, $nextCourse['id']);
        $stmt->execute();
        $stmt->close();

        $response['next_course_unlocked'] = true;
        $response['next_course_id'] = $nextCourse['id'];
    }}
