<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../signUp/db.php';
session_start();

// Initialize session variables if they don't exist
if (!isset($_SESSION['questions_answered'])) {
    $_SESSION['questions_answered'] = 0;
}

$logFile = __DIR__ . '/debug.log';

function logError($msg) {
    global $logFile;
    $logMsg = "[" . date("Y-m-d H:i:s") . "] " . $msg . "\n";
    file_put_contents($logFile, $logMsg, FILE_APPEND);
    error_log($msg); // Also log to PHP's error log
}

// Log the start of the request
logError("=== New Request ===");
logError("POST data: " . print_r($_POST, true));
logError("SESSION data: " . print_r($_SESSION, true));

// Check POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = "Invalid request method. Expected POST, got " . $_SERVER['REQUEST_METHOD'];
    logError($error);
    http_response_code(405);
    exit($error);
}

if (!isset($_POST['question_id'], $_POST['is_correct'])) {
    $error = "Missing required fields. Got: " . print_r($_POST, true);
    logError($error);
    exit($error);
}

$questionId = (int)$_POST['question_id'];
$isCorrect = ($_POST['is_correct'] == '1');
$userId = $_SESSION['user_id'] ?? null;

// Validate user ID
if (!$userId) {
    $error = "User not logged in or invalid session";
    logError($error);
    exit($error);
}

logError("Processing - Question ID: $questionId, Is Correct: " . ($isCorrect ? 'Yes' : 'No') . ", User ID: $userId");

try {
    // 1. Fetch skills for this question
    $stmt = $conn->prepare("
        SELECT skill_name, weight
        FROM question_skill_map
        WHERE question_id = ?
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $questionId);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $skills = $result->fetch_all(MYSQLI_ASSOC);

    if (!$skills) {
        throw new Exception("No skills found for question ID: $questionId");
    }

    logError("Found " . count($skills) . " skills for question $questionId");

    // 2. Ensure user exists in user_matrix
    $insertQuery = "INSERT IGNORE INTO user_matrix (user_id) VALUES (?)";
    $stmt = $conn->prepare($insertQuery);
    if (!$stmt) {
        throw new Exception("Prepare failed for user insert: " . $conn->error);
    }

    $stmt->bind_param("i", $userId);
    if (!$stmt->execute()) {
        throw new Exception("Failed to ensure user in matrix: " . $stmt->error);
    }

    foreach ($skills as $skill) {
        $col = $conn->real_escape_string($skill['skill_name']); // Sanitize column name
        $weight = (int)$skill['weight'];

        if ($weight <= 0) {
            logError("Skipping skill {$skill['skill_name']} with weight $weight");
            continue;
        }

        $change = $isCorrect ? $weight : -$weight;
        $updateQuery = "UPDATE user_matrix 
                       SET `$col` = GREATEST(0, COALESCE(`$col`, 0) + ?) 
                       WHERE user_id = ?";

        $stmt = $conn->prepare($updateQuery);
        if (!$stmt) {
            throw new Exception("Prepare failed for skill update: " . $conn->error . " - Query: $updateQuery");
        }

        $stmt->bind_param("ii", $change, $userId);
        if (!$stmt->execute()) {
            throw new Exception("Failed to update skill {$skill['skill_name']}: " . $stmt->error);
        }

        logError("Updated skill {$skill['skill_name']} by $change for user $userId");
    }

    $_SESSION['answer_message'] = $isCorrect ? "correct" : "incorrect";
    logError("Successfully processed updates for user $userId");

    // Increment the question counter
    $_SESSION['questions_answered']++;
    
    // Redirect to next question or results
    if ($_SESSION['questions_answered'] >= 10) {
        header('Location: results.php');
    } else {
        header('Location: quitons.php');
    }
    exit();

} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
    logError($error);
    http_response_code(500);
    exit($error);
}
?>