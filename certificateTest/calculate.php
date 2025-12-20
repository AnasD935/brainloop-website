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

// Initialize old skills for tracking gains
if (!isset($_SESSION['old_skills'])) {
    $stmt = $conn->prepare("SELECT * FROM user_matrix WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $_SESSION['old_skills'] = $result->fetch_assoc() ?: [];
    $stmt->close();
}

$logFile = __DIR__ . '/debug.log';

function logError($msg) {
    global $logFile;
    $logMsg = "[" . date("Y-m-d H:i:s") . "] " . $msg . "\n";
    file_put_contents($logFile, $logMsg, FILE_APPEND);
    error_log($msg);
}

// Log the request
logError("=== New Request ===");
logError("POST data: " . print_r($_POST, true));
logError("SESSION data: " . print_r($_SESSION, true));

// Only POST requests allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = "Invalid request method. Expected POST, got " . $_SERVER['REQUEST_METHOD'];
    logError($error);
    http_response_code(405);
    exit($error);
}

if (!isset($_POST['question_id'], $_POST['selected_answer_id'])) {
    $error = "Missing required fields. Got: " . print_r($_POST, true);
    logError($error);
    exit($error);
}

$questionId = (int)$_POST['question_id'];
$selectedAnswerId = (int)$_POST['selected_answer_id'];
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    $error = "User not logged in or invalid session";
    logError($error);
    exit($error);
}

logError("Processing - Question ID: $questionId, Selected Answer ID: $selectedAnswerId, User ID: $userId");

try {
    // Use the correctness from the POSTed value (works for MCQ and short answer)
$isCorrect = isset($_POST['is_correct']) && $_POST['is_correct'] == '1';

    logError("Answer correctness: " . ($isCorrect ? "Correct" : "Incorrect"));

    // Increment correct answers in session
    if ($isCorrect) {
        $_SESSION['correct_answers']++;
    }

    $_SESSION['answer_message'] = $isCorrect ? "correct" : "incorrect";

    // Increment the question counter
    $_SESSION['questions_answered']++;

    // Redirect to next question or results
    if ($_SESSION['questions_answered'] >= 15) {
        header('Location: results.php');
    } else {
        header('Location: certificate.php'); // or question.php, whichever is your next question page
    }
    exit();

} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
    logError($error);
    http_response_code(500);
    exit($error);
}
?>
