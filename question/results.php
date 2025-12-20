<?php
session_start();
require __DIR__ . '/../signUp/db.php';

// -------------------------------
// BASIC VALIDATION
// -------------------------------
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: ../signUp/login.php");
    exit();
}

// -------------------------------
// SCORE
// -------------------------------
$correct_answers = $_SESSION['correct_answers'] ?? 0;
$total_questions = 10;
$passed = $correct_answers >= 7;

// -------------------------------
// FETCH CURRENT USER SKILLS
// -------------------------------
$stmt = $conn->prepare("
    SELECT 
        syntax_fundamentals,
        control_flow_logic,
        data_structures,
        oop_design,
        algorithms_complexity,
        debugging_problem_solving
    FROM user_matrix
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$currentSkills = $result->fetch_assoc() ?: [];
$stmt->close();

// -------------------------------
// CALCULATE SKILL GAINS
// -------------------------------
$oldSkills = $_SESSION['old_skills'] ?? [];
$skill_gains = [];
foreach ($currentSkills as $skill => $value) {
    $old = $oldSkills[$skill] ?? 0;
    $skill_gains[$skill] = $value - $old;
}

// -------------------------------
// CLEAN SESSION
// -------------------------------
unset($_SESSION['questions_answered']);
unset($_SESSION['used_question_ids']);
unset($_SESSION['available_questions']);
unset($_SESSION['correct_answers']);
unset($_SESSION['old_skills']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quiz Results</title>
<link href="https://fonts.googleapis.com/css?family=Montserrat:400,600" rel="stylesheet">
<style>
body {
    font-family: 'Montserrat', sans-serif;
    background-color: #1E1E1E;
    color: #FFFFFF;
    margin: 0;
    padding: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

/* Slide-up animation */
@keyframes slideUp {
    0% { transform: translateY(100px); opacity: 0; }
    100% { transform: translateY(0); opacity: 1; }
}

/* Container card */
.result-box {
    background: #2B2B2B;
    padding: 40px 35px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.5);
    width: 540px;
    max-width: 90%;
    text-align: center;
    animation: slideUp 0.8s ease-out forwards;
}

/* Status messages */
.success {
    color: #00E098;
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 10px;
}
.fail {
    color: #f44336;
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 10px;
}

.result-box p {
    font-size: 16px;
    margin-bottom: 20px;
    color: #ccc;
}

/* Score */
.score {
    font-size: 22px;
    font-weight: 600;
    margin-bottom: 30px;
    color: #FFFFFF;
}

/* Skills list */
.skills {
    text-align: left;
    margin-bottom: 30px;
}
.skill-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #444;
}
.skill-name {
    font-weight: 600;
    color: #FFFFFF;
}
.skill-gain {
    font-weight: bold;
    color: #00E098;
    margin-left: 6px;
}

/* Buttons */
.buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}
.btn {
    padding: 12px 30px;
    font-weight: 600;
    border-radius: 8px;
    text-decoration: none;
    transition: background 0.3s ease;
    min-width: 120px;
}
.restart-btn {
    background: #00E098;
    color: #1E1E1E;
}
.restart-btn:hover {
    background: #00c87c;
}
.main-btn {
    background: #555555;
    color: #FFFFFF;
}
.main-btn:hover {
    background: #444444;
}

/* Counting number animation */
@keyframes countUp {
    from { counter-increment: none; }
}

/* Responsive */
@media(max-width: 600px){
    .result-box {
        padding: 25px 20px;
    }
    .score {
        font-size: 20px;
    }
}
</style>
</head>
<body>

<div class="result-box">

    <?php if ($passed): ?>
        <div class="success">🎉 Congratulations!</div>
        <p>You passed the quiz! Keep up the great work.</p>
    <?php else: ?>
        <div class="fail">❌ You Failed</div>
        <p>Don’t worry, try again to improve your skills.</p>
    <?php endif; ?>

    <div class="score">
        Score: <strong><?= $correct_answers ?> / <?= $total_questions ?></strong>
    </div>

    <div class="skills">
        <?php foreach ($currentSkills as $skill => $value): ?>
            <div class="skill-row">
                <span class="skill-name"><?= ucwords(str_replace('_', ' ', $skill)) ?></span>
                <span class="skill-gain" data-target="<?= $skill_gains[$skill] ?>">
                    0
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="buttons">
        <a href="quitons.php" class="btn restart-btn">Try Again</a>
        <a href="../main/main.php" class="btn main-btn">Back to Main</a>
    </div>

</div>

<script>
// Animate skill gain numbers counting up
document.querySelectorAll('.skill-gain').forEach(el => {
    const target = parseInt(el.getAttribute('data-target'));
    let current = 0;
    const increment = target > 0 ? 1 : -1;
    if(target === 0) return;
    const interval = setInterval(() => {
        current += increment;
        el.textContent = (increment > 0 ? '+' : '') + current;
        if ((increment > 0 && current >= target) || (increment < 0 && current <= target)) {
            el.textContent = (target > 0 ? '+' : '') + target;
            clearInterval(interval);
        }
    }, 50); // adjust speed here
});
</script>

</body>
</html>
