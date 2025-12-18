<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $rawPassword = $_POST['password'];

    if (empty($name) || empty($email) || empty($rawPassword)) {
        die("Please fill all fields.");
    }

    $password = password_hash($rawPassword, PASSWORD_DEFAULT);

    // Check if user exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        header("Location: wellcome.php?signup=exist");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $password);
        $stmt->execute();

        $user_id = $stmt->insert_id;

        // Insert user_courses
        $courseStmt = $conn->prepare(
            "INSERT INTO user_courses (user_id, course_id, status, completed_at) VALUES (?, ?, ?, NULL)"
        );

        // Course 1 → in progress
        $course_id = 1;
        $status = 'in_progress';
        $courseStmt->bind_param("iis", $user_id, $course_id, $status);
        $courseStmt->execute();

        // Course 2 → locked
        $course_id = 2;
        $status = 'locked';
        $courseStmt->bind_param("iis", $user_id, $course_id, $status);
        $courseStmt->execute();

        // Course 3 → locked
        $course_id = 3;
        $status = 'locked';
        $courseStmt->bind_param("iis", $user_id, $course_id, $status);
        $courseStmt->execute();

        // Insert user_matrix
        $matrixStmt = $conn->prepare("
            INSERT INTO user_matrix (
                user_id, 
                syntax_fundamentals, 
                control_flow_logic, 
                data_structures, 
                oop_design, 
                algorithms_complexity, 
                debugging_problem_solving
            ) VALUES (?, 0, 0, 0, 0, 0, 0)
        ");

        if (!$matrixStmt) {
            throw new Exception("Error preparing user_matrix statement: " . $conn->error);
        }

        $matrixStmt->bind_param("i", $user_id);
        if (!$matrixStmt->execute()) {
            throw new Exception("Error inserting into user_matrix: " . $matrixStmt->error);
        }

        // Commit transaction
        $conn->commit();

        header("Location: wellcome.php?signup=success");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        die("Registration failed: " . $e->getMessage());
    }
}
?>
