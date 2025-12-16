<?php
include 'db.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
header('Content-Type: application/json');

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Total lessons
$totalQuery = "SELECT COUNT(*) as total FROM lessons";
$totalResult = $conn->query($totalQuery);
$totalLessons = $totalResult->fetch_assoc()['total'] ?? 0;

// Completed lessons (use correct table name)
$completedQuery = "
SELECT COUNT(ul.lesson_id) as completed
FROM lessons l
LEFT JOIN user_lessons ul
  ON ul.lesson_id = l.id AND ul.user_id = ? AND ul.completed = 1
";
$stmt = $conn->prepare($completedQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($completedLessons);
$stmt->fetch();
$stmt->close();

// Overall progress
$overallPercent = $totalLessons > 0 ? ($completedLessons / $totalLessons) * 100 : 0;

echo json_encode([
    'success' => true,
    'progress' => [
        'overall' => round($overallPercent, 2)
    ]
]);

$conn->close();
?>
