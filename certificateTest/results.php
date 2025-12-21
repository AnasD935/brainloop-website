<?php
session_start();
require __DIR__ . '/../signUp/db.php';

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../signUp/login.php");
    exit();
}

$totalQuestions = 15;
$correct = $_SESSION['correct_answers'] ?? 0;
$passed = $correct >= 11;

// Clean session
unset($_SESSION['questions_answered']);
unset($_SESSION['correct_answers']);
unset($_SESSION['used_question_ids']);
unset($_SESSION['available_questions']);
unset($_SESSION['certificate_mode']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Test Result</title>
<style>
body { margin:0; font-family:Arial,sans-serif; background:#1E1E1E; color:#fff; }
.container { max-width:500px; margin:50px auto; margin-top: 150px; background:#2B2B2B; padding:30px; border-radius:12px; text-align:center; box-shadow:0 5px 15px rgba(0,0,0,0.3);}
h1 { font-size:32px; margin-bottom:20px; color:#00E098; }
.pass { color:#00E098; font-size:28px; margin-bottom:15px; }
.fail { color:#f44336; font-size:28px; margin-bottom:15px; }
p { font-size:18px; color:#ccc; }
button { margin-top:20px; padding:12px 25px; font-size:16px; border:none; color:white; border-radius:8px; cursor:pointer; background:#00E098; font-weight:600; transition:0.3s;}
button:hover { background:#00C87A; }
.quote { font-style:italic; color:#FFD700; margin-top:15px; }
</style>
</head>
<body>

<div class="container">
    <?php if($passed): ?>
        <h1>🎉 Congratulations!</h1>
        <div class="pass">You Passed the Test</div>
        <p>You scored <?= $correct ?> / <?= $totalQuestions ?></p>
        <p class="quote">"Success is the sum of small efforts, repeated day in and day out."</p>
        <input type="text" id="studentName" placeholder="Enter your name" style="margin-top:20px; padding:8px; border-radius:4px; border:1px solid #ccc; width:60%;">
        <button id="generateBtn">Generate Certificate</button>
        <a href="../main/main.php"><button>Back to Main</button></a>
    <?php else: ?>
        <h1>❌ Test Failed</h1>
        <div class="fail">Better luck next time</div>
        <p>You scored <?= $correct ?> / <?= $totalQuestions ?></p>
        <p class="quote">"Don’t give up. Try again and you’ll succeed."</p>
        <a href="../main/main.php"><button>Back to Main</button></a>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="certificates.js"></script>
</body>
</html>
