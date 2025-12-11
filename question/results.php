<?php
session_start();
require __DIR__ . '/../signUp/db.php';

// Get the number of correct answers
$correct_answers = $_SESSION['correct_answers'] ?? 0;
$passed = $correct_answers >= 7;

// Reset the quiz session variables
unset($_SESSION['questions_answered']);
unset($_SESSION['used_question_ids']);
unset($_SESSION['correct_answers']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: #f0f2f5;
        }
        .result-box {
            text-align: center;
            padding: 40px;
            border-radius: 10px;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 90%;
        }
        .congrats {
            color: #4CAF50;
            font-size: 2em;
            margin-bottom: 20px;
        }
        .failed {
            color: #f44336;
            font-size: 2em;
            margin-bottom: 20px;
        }
        .score {
            font-size: 1.5em;
            margin: 20px 0;
        }
        .restart-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="result-box">
        <?php if ($passed): ?>
            <div class="congrats">Congratulations! 🎉</div>
            <p>You passed the quiz!</p>
        <?php else: ?>
            <div class="failed">You Failed 😢</div>
            <p>Better luck next time!</p>
        <?php endif; ?>
        
        <div class="score">
            Score: <?php echo $correct_answers; ?>/10
        </div>
        
        <a href="quitons.php" class="restart-btn">Try Again</a>
    </div>
</body>
</html>
