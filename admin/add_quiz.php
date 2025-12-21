<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}
$error = '';
$success = '';
$questionId = isset($_GET['question_id']) ? (int)$_GET['question_id'] : 0;
$question = null;
$skillsData = [];


// Predefined skills
$allSkills = [
    'syntax_fundamentals',
    'control_flow_logic',
    'data_structures',
    'oop_design',
    'algorithms_complexity',
    'debugging_problem_solving'
];

// Fetch question and skills if editing
if ($questionId > 0) {
    $stmt = $conn->prepare("SELECT * FROM questions WHERE id = ?");
    $stmt->bind_param('i', $questionId);
    $stmt->execute();
    $question = $stmt->get_result()->fetch_assoc();

    if ($question) {
        $stmt = $conn->prepare("SELECT skill_name, weight FROM question_skill_map WHERE question_id = ?");
        $stmt->bind_param('i', $questionId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $skillsData[$row['skill_name']] = $row['weight'];
        }

        // Fetch answers
        $answersData = [];
        $stmt = $conn->prepare("SELECT answer_text, is_correct FROM answers WHERE question_id = ?");
        $stmt->bind_param('i', $questionId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $answersData[] = $row;
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn->autocommit(FALSE);
    try {
        $questionText = $_POST['questions'][0]['text'] ?? '';
        $questionType = $_POST['questions'][0]['type'] ?? 'msq';
        $questionIdPost = isset($_POST['questions'][0]['question_id']) ? (int)$_POST['questions'][0]['question_id'] : 0;

        if ($questionIdPost > 0) {
            // Update existing question
            $stmt = $conn->prepare("UPDATE questions SET question_text = ?, question_type = ? WHERE id = ?");
            $stmt->bind_param("ssi", $questionText, $questionType, $questionIdPost);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM question_skill_map WHERE question_id = ?");
            $stmt->bind_param("i", $questionIdPost);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM answers WHERE question_id = ?");
            $stmt->bind_param("i", $questionIdPost);
            $stmt->execute();

            $questionId = $questionIdPost;
        } else {
            // Insert new question
            $stmt = $conn->prepare("INSERT INTO questions (question_text, question_type) VALUES (?, ?)");
            $stmt->bind_param("ss", $questionText, $questionType);
            $stmt->execute();
            $questionId = $conn->insert_id;
        }

        // First, clear existing skills for this question
        $stmt = $conn->prepare("DELETE FROM question_skill_map WHERE question_id = ?");
        $stmt->bind_param("i", $questionId);
        $stmt->execute();
        
        // Insert new skills
        if (!empty($_POST['questions'][0]['skills'])) {
            // First, get the maximum ID to ensure we don't have duplicates
            $result = $conn->query("SELECT IFNULL(MAX(id), 0) as max_id FROM question_skill_map");
            $maxId = $result->fetch_assoc()['max_id'];
            $nextId = $maxId + 1;
            
            $stmt = $conn->prepare("INSERT INTO question_skill_map (id, question_id, skill_name, weight) VALUES (?, ?, ?, ?)");
            foreach ($_POST['questions'][0]['skills'] as $skillName => $isActive) {
                $weight = (int)($_POST['questions'][0]['skill_weights'][$skillName] ?? 1);
                if ($isActive && $weight > 0) {
                    $stmt->bind_param("iisi", $nextId, $questionId, $skillName, $weight);
                    if (!$stmt->execute()) {
                        // If there's a duplicate key error, try with the next ID
                        if ($conn->errno == 1062) { // Duplicate entry error
                            $nextId++;
                            $stmt->bind_param("iisi", $nextId, $questionId, $skillName, $weight);
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to insert skill: " . $stmt->error);
                            }
                        } else {
                            throw new Exception("Failed to insert skill: " . $stmt->error);
                        }
                    }
                    $nextId++; // Increment for next iteration
                }
            }
        }

        // Insert answers for MCQ
        if ($questionType === 'msq' && !empty($_POST['questions'][0]['answers'])) {
            $stmt = $conn->prepare("INSERT INTO answers (question_id, answer_text, is_correct) VALUES (?, ?, ?)");
            foreach ($_POST['questions'][0]['answers'] as $answer) {
                $answerText = $answer['text'] ?? '';
                $isCorrect = isset($answer['is_correct']) ? 1 : 0;
                $stmt->bind_param("isi", $questionId, $answerText, $isCorrect);
                $stmt->execute();
            }
        }

        $conn->commit();
        $success = 'Question ' . ($questionIdPost > 0 ? 'updated' : 'created') . ' successfully!';
        header("Location: add_quiz.php?question_id=" . $questionId);
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Error: ' . $e->getMessage();
    }
    $conn->autocommit(TRUE);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Quiz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .question-container { margin-bottom: 2rem; border: 1px solid #dee2e6; padding: 1rem; border-radius: 0.25rem; }
        .answer-item { margin-bottom: 0.5rem; }
    </style>
</head>
<body>
<div class="container mt-4">
    <h2>Create New Quiz</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" id="quizForm">
        <input type="hidden" name="questions[0][question_id]" value="<?php echo $questionId; ?>">

        <div id="questions-container"></div>

        <button type="button" class="btn btn-secondary mb-3" onclick="addQuestion()">
            <i class="bi bi-plus-circle"></i> Add Question
        </button>

        <div>
            <button type="submit" class="btn btn-primary">Save Quiz</button>
            <a href="admin.php" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>

<!-- Question Template -->
<template id="question-template">
    <div class="question-container card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="card-title mb-0">Question <span class="question-number">1</span></h5>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.question-container').remove(); updateQuestionNumbers()">
                    <i class="bi bi-trash"></i> Remove
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Question Text</label>
                <input type="text" class="form-control" name="questions[{qIndex}][text]" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Question Type</label>
                <select class="form-select question-type" name="questions[{qIndex}][type]">
                    <option value="msq" <?php echo (isset($question) && $question['question_type'] === 'msq') ? 'selected' : ''; ?>>Multiple Choice</option>
                    <option value="short" <?php echo (isset($question) && $question['question_type'] === 'short') ? 'selected' : ''; ?>>Short Answer</option>
                </select>
            </div>

            <!-- Skills -->
            <div class="card mt-3">
                <div class="card-header"><h6 class="mb-0">Skills Assessment</h6></div>
                <div class="card-body p-2">
                    <table class="table table-sm">
                        <tbody>
                        <?php foreach ($allSkills as $skillName): ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="questions[{qIndex}][skills][<?php echo $skillName; ?>]" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"
                                               name="questions[{qIndex}][skills][<?php echo $skillName; ?>]"
                                               id="skill_<?php echo $skillName; ?>_{qIndex}" value="1" onchange="updateSkillWeight(this)">
                                        <label class="form-check-label" for="skill_<?php echo $skillName; ?>_{qIndex}">
                                            <?php echo ucwords(str_replace('_',' ',$skillName)); ?>
                                        </label>
                                    </div>
                                </td>
                                <td class="w-25">
                                    <input type="number" class="form-control form-control-sm skill-weight"
                                           name="questions[{qIndex}][skill_weights][<?php echo $skillName; ?>]"
                                           min="0" max="10" value="0" disabled>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Answers -->
            <div class="answers-container mt-3">
                <label class="form-label">Answers</label>
                <div class="answers-list"></div>
                <button type="button" class="btn btn-sm btn-outline-primary add-answer" onclick="addAnswer(this)">
                    <i class="bi bi-plus-circle"></i> Add Answer
                </button>
            </div>
        </div>
    </div>
</template>

<!-- Answer Template -->
<template id="answer-template">
    <div class="answer-item d-flex align-items-center mb-2">
        <input type="text" class="form-control form-control-sm me-2" name="questions[{qIndex}][answers][{aIndex}][text]" placeholder="Answer text" required>
        <div class="form-check me-2">
            <input class="form-check-input" type="checkbox" name="questions[{qIndex}][answers][{aIndex}][is_correct]" value="1">
            <label class="form-check-label">Correct</label>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeAnswer(this)">
            <i class="bi bi-x"></i>
        </button>
    </div>
</template>

<script>
    let questionCount = 0;

    function addQuestion() {
        const container = document.getElementById('questions-container');
        const template = document.getElementById('question-template').innerHTML;
        const html = template.replace(/{qIndex}/g, questionCount);

        const div = document.createElement('div');
        div.innerHTML = html;
        container.appendChild(div);

        // Add first answer automatically
        const questionContainer = container.lastElementChild;
        const addButton = questionContainer.querySelector('.add-answer');
        addAnswer(addButton);

        questionCount++;
        updateQuestionNumbers();
    }

    function addAnswer(button) {
        const container = button.previousElementSibling;
        const questionContainer = button.closest('.question-container');
        const qIndex = Array.from(questionContainer.parentNode.children).indexOf(questionContainer);
        const aIndex = container.children.length;

        const template = document.getElementById('answer-template').innerHTML;
        const html = template.replace(/{qIndex}/g, qIndex).replace(/{aIndex}/g, aIndex);

        const div = document.createElement('div');
        div.innerHTML = html;
        container.appendChild(div);
    }

    function removeAnswer(button) { button.closest('.answer-item').remove(); }

    function updateQuestionNumbers() {
        const questions = document.querySelectorAll('.question-container');
        questions.forEach((q,index)=>{
            q.querySelector('.question-number').textContent = index+1;
            const inputs = q.querySelectorAll('input,select,textarea');
            inputs.forEach(input=>{
                input.name=input.name.replace(/questions\[\d+\]/,`questions[${index}]`);
                if(input.id) input.id=input.id.replace(/_\d+_/ , `_${index}_`);
            });
            const labels = q.querySelectorAll('label');
            labels.forEach(label=>{ if(label.htmlFor) label.htmlFor=label.htmlFor.replace(/_\d+_/ , `_${index}_`); });
        });
    }

    function updateSkillWeight(checkbox){
        const weightInput=checkbox.closest('tr').querySelector('.skill-weight');
        weightInput.disabled=!checkbox.checked;
        if(!checkbox.checked) weightInput.value='0';
        else if(weightInput.value==='0') weightInput.value='1';
    }

    document.addEventListener('DOMContentLoaded',function(){ 
        addQuestion(); 
        
        // If editing an existing question, set the question type
        <?php if ($question): ?>
            const questionType = '<?php echo $question['question_type'] ?? 'msq'; ?>';
            const typeSelect = document.querySelector('select[name="questions[0][type]"]');
            if (typeSelect) {
                typeSelect.value = questionType;
                // If it's a short answer question, hide the answers section
                if (questionType === 'short') {
                    const answersContainer = document.querySelector('.answers-container');
                    if (answersContainer) answersContainer.style.display = 'none';
                }
            }
        <?php endif; ?>
    });
</script>
</body>
</html>
