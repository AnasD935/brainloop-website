<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../signUp/db.php';
session_start();

// Initialize session variables if they don't exist
if (!isset($_SESSION['questions_answered'])) {
    $_SESSION['questions_answered'] = 0;
}
if (!isset($_SESSION['correct_answers'])) {
    $_SESSION['correct_answers'] = 0;
}

// Only POST requests allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

if (!isset($_POST['question_id'], $_POST['selected_answer_id'])) {
    exit("Missing required fields.");
}

$questionId = (int)$_POST['question_id'];
$selectedAnswerId = (int)$_POST['selected_answer_id'];
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    exit("User not logged in.");
}

// Check if answer is correct
$isCorrect = isset($_POST['is_correct']) && $_POST['is_correct'] == '1';
if ($isCorrect) {
    $_SESSION['correct_answers']++;
}
$_SESSION['questions_answered']++;

// Quiz finished
if ($_SESSION['questions_answered'] >= 15) {

    // Determine pass/fail (e.g., 70% correct to pass)
    $scorePercent = ($_SESSION['correct_answers'] / 15) * 100;
    $passed = $scorePercent >= 70; // adjust pass threshold

    if ($passed) {
        // Update database: set has_certificate = 1 and increment attempts
        $stmt = $conn->prepare("
            UPDATE users 
            SET has_certificate = 1, attemt = attemt + 1 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
    } else {
        // Optionally, still increment attempts even if failed
        $stmt = $conn->prepare("
            UPDATE users 
            SET attempts = attempts + 1 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
    }

    // Redirect to results page
    header('Location: results.php');
    exit();
}

// Otherwise, go to next question
header('Location: certificate.php'); // or question.php
exit();
?>
