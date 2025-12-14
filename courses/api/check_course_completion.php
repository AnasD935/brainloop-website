<?php
session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    $user_id = (int) $_SESSION['user_id'];
    $course_id = (int)($_POST['course_id'] ?? 1); // default to Beginner course

    // Total lessons for this course
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM lessons WHERE course_id=?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();

    // Completed lessons for this user
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS completed
        FROM user_lessons
        WHERE user_id=? AND completed=1 AND lesson_id IN (SELECT id FROM lessons WHERE course_id=?)
    ");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $completed = $stmt->get_result()->fetch_assoc()['completed'] ?? 0;
    $stmt->close();

    $percentage = ($total > 0) ? round(($completed / $total) * 100) : 0;
    $all_done = ($completed >= $total);

    echo json_encode([
        'success' => true,
        'progress' => [
            'completed' => (int)$completed,
            'total' => (int)$total,
            'percentage' => $percentage
        ],
        'completed' => $all_done
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
