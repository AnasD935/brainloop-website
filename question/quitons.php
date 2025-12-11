<?php
session_start();
require __DIR__ . '/../signUp/db.php';

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . (isset($conn) ? $conn->connect_error : "Connection object not created."));
}

// Function to safely output data as a JSON string for JS
function out_json($data) {
    return json_encode($data);
}

// Initialize session variables if they don't exist
if (!isset($_SESSION['questions_answered'])) {
    $_SESSION['questions_answered'] = 0;
    $_SESSION['used_question_ids'] = [];
}

// Check if we've reached 10 questions
if ($_SESSION['questions_answered'] >= 10) {
    header('Location: results.php');
    exit();
}

// Get total number of questions available
$total_questions = 100; // Assuming there are 100 questions in total

// If we've used all questions, reset the used questions list
if (empty($_SESSION['used_question_ids'])) {
    // Initialize with all question IDs (1-100)
    $all_question_ids = range(1, $total_questions);
    shuffle($all_question_ids); // Shuffle the array for randomness
    $_SESSION['available_questions'] = $all_question_ids;
}

// Get the next random question
if (!empty($_SESSION['available_questions'])) {
    $random_number = array_shift($_SESSION['available_questions']); // Get and remove the first item
    $_SESSION['used_question_ids'][] = $random_number;
} else {
    // No more questions available, redirect to results
    header('Location: results.php');
    exit();
}



$quiz_data = [
    'id' => null,
    'question_text' => 'Error: Question not found.',
    'question_type' => null,
    'answers' => [],
    'skills' => []
];

// --- 1. Fetch Question ---
$questions = $conn->prepare("SELECT id, question_text, question_type FROM questions WHERE id = ?");
$questions->bind_param("i", $random_number);
$questions->execute();
$questions->bind_result($question_id, $question_text, $question_type);

if ($questions->fetch()) {
    $quiz_data['id'] = $question_id;
    $quiz_data['question_text'] = $question_text;
    $quiz_data['question_type'] = $question_type;
}
$questions->close();

// Check if a question was found before trying to fetch answers/skills
if ($quiz_data['id'] !== null) {
    // --- 2. Answers ---
    $answer = $conn->prepare("SELECT id, answer_text, is_correct FROM answers WHERE question_id = ?");
    $answer->bind_param("i", $quiz_data['id']);
    $answer->execute();
    $answer->bind_result($answer_id, $answer_text, $is_correct);

    while ($answer->fetch()) {
        $quiz_data['answers'][] = [
            'id' => $answer_id,
            'text' => $answer_text,
            'is_correct' => (bool)$is_correct // Assuming is_correct is a boolean/int in your DB
        ];
    }
    $answer->close();

    // --- 3. Skills ---
    $matrix = $conn->prepare("SELECT skill_name FROM question_skill_map WHERE question_id = ?");
    $matrix->bind_param("i", $quiz_data['id']);
    $matrix->execute();
    $skill_name = "";
    $matrix->bind_result($skill_name);

    while ($matrix->fetch()) {
        $quiz_data['skills'][] = $skill_name;
    }
    $matrix->close();
}

$conn->close();

// Convert the PHP array to a JSON string for JavaScript
$json_quiz_data = out_json($quiz_data);

// Start HTML Output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="progress-bar">
        <div class="progress" style="width: <?php echo ($_SESSION['questions_answered'] / 10 * 100); ?>%"></div>
        <span class="progress-text">Question <?php echo ($_SESSION['questions_answered'] + 1); ?> of 10</span>
    </div>
    <form id="quizForm" action="calculate.php" method="post" onsubmit="event.preventDefault(); handleCheckAnswer();">

        <h2 class="quiz_text">Question Text</h2>
        <ul class="answers-list">
        </ul>

        <input type="hidden" name="question_id" id="questionIdInput">

        <input type="hidden" name="selected_answer_id" id="selectedAnswerInput">
        <input type="hidden" name="is_correct" id="isCorrectInput">
    </form>

    <span class="correct_answer">Check Answer</span>

    <div class="next">...</div>
    <div class="prev">...</div>
</div>
    <div class="prev">
        <svg width="80" height="48">
            <polyline class="prevline" points="57,27 21,27 31,18 21,27 31,38" />
        </svg>
    </div>
    <span class="correct_answer">
      Check Answer
    </span>
</div>

<script>
    const quizData = <?php echo $json_quiz_data; ?>;
</script>
<script src="script.js"></script>

</body>
</html>
