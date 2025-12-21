<?php
session_start();
require __DIR__ . '/../signUp/db.php';

/*
|--------------------------------------------------------------------------
| INITIALIZE SESSION VARIABLES (MINIMAL FIX)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['questions_answered'])) {
    $_SESSION['questions_answered'] = 0;
    $_SESSION['used_question_ids'] = [];
}

/* 🔴 FIX: initialize correct answers ONCE */
if (!isset($_SESSION['correct_answers'])) {
    $_SESSION['correct_answers'] = 0;
}

/*
|--------------------------------------------------------------------------
| STOP QUIZ AT 10 QUESTIONS
|--------------------------------------------------------------------------
*/

if ($_SESSION['questions_answered'] >= 10) {
    header('Location: results.php');
    exit();
}

/*
|--------------------------------------------------------------------------
| QUESTION POOL
|--------------------------------------------------------------------------
*/

$total_questions = 100; // adjust if needed

if (empty($_SESSION['used_question_ids'])) {
    $all_question_ids = range(1, $total_questions);
    shuffle($all_question_ids);
    $_SESSION['available_questions'] = $all_question_ids;
}

/*
|--------------------------------------------------------------------------
| GET NEXT QUESTION
|--------------------------------------------------------------------------
*/

if (!empty($_SESSION['available_questions'])) {
    $random_number = array_shift($_SESSION['available_questions']);
    $_SESSION['used_question_ids'][] = $random_number;
} else {
    header('Location: results.php');
    exit();
}

/*
|--------------------------------------------------------------------------
| FETCH QUESTION
|--------------------------------------------------------------------------
*/

$quiz_data = [
    'id' => null,
    'question_text' => 'Error: Question not found.',
    'question_type' => null,
    'answers' => [],
    'skills' => []
];

$stmt = $conn->prepare(
    "SELECT id, question_text, question_type FROM questions WHERE id = ?"
);
$stmt->bind_param("i", $random_number);
$stmt->execute();
$stmt->bind_result($question_id, $question_text, $question_type);

if ($stmt->fetch()) {
    $quiz_data['id'] = $question_id;
    $quiz_data['question_text'] = $question_text;
    $quiz_data['question_type'] = $question_type;
}
$stmt->close();

/*
|--------------------------------------------------------------------------
| FETCH ANSWERS
|--------------------------------------------------------------------------
*/

if ($quiz_data['id'] !== null) {
    $answer_stmt = $conn->prepare(
        "SELECT id, answer_text, is_correct FROM answers WHERE question_id = ?"
    );
    $answer_stmt->bind_param("i", $quiz_data['id']);
    $answer_stmt->execute();
    $answer_stmt->bind_result($answer_id, $answer_text, $is_correct);

    while ($answer_stmt->fetch()) {
        $quiz_data['answers'][] = [
            'id' => $answer_id,
            'text' => $answer_text,
            'is_correct' => (bool)$is_correct
        ];
    }
    $answer_stmt->close();
}

$conn->close();

$json_quiz_data = json_encode($quiz_data);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Question</title>
<link rel="stylesheet" href="style.css">
<link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="200x200" />
<link rel="icon" type="image/svg+xml" href="../favicon.svg" />
<link rel="shortcut icon" href="../favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
</head>

<body>

<div id="bar">
    <ul class="barList">
        <li><img src="/web-fall-project/img/logoWhite.png" width="50px" height="50px"></li>
        <li><a href="../main/main.php">Courses</a></li>
        <li><a href="../question/quitons.php">Quiz</a></li>
        <li><a href="../pricing/pricing.html">Change plan</a></li>
        <li><a href="../sandBox.html">Sandbox</a></li>
    </ul>
    <a href="../profile/profile.php">
    <img id="profile" src="/web-fall-project/img/user.png" height="35" width="35" style="margin: 8px 24px 8px 0px;">
    </a>
</div>

<div class="container">

    <div class="progress-bar">
        <div class="progress"
             style="width: <?= ($_SESSION['questions_answered'] / 10) * 100 ?>%">
        </div>
        <span class="progress-text">
            Question <?= $_SESSION['questions_answered'] + 1 ?> of 10
        </span>
    </div>

    <form id="quizForm"
          action="calculate.php"
          method="post"
          onsubmit="event.preventDefault(); handleCheckAnswer();">

        <h2 class="quiz_text"></h2>
        <ul class="answers-list"></ul>

        <input type="hidden" name="question_id" id="questionIdInput">
        <input type="hidden" name="selected_answer_id" id="selectedAnswerInput">
        <input type="hidden" name="is_correct" id="isCorrectInput">
    </form>

    <span class="correct_answer">Check Answer</span>

</div>

<script>
    const quizData = <?= $json_quiz_data ?>;
</script>
<script src="script.js"></script>

</body>
</html>
