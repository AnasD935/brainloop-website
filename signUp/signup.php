<?php
global $conn;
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

    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {

        // Get newly created user ID
        $user_id = $stmt->insert_id;

        // Prepare course insert
        $courseStmt = $conn->prepare(
            "INSERT INTO user_courses (user_id, course_id, status, completed_at)
             VALUES (?, ?, ?, NULL)"
        );

        // Course 1 → in progress
        $course_id = 1;
        $status = 'in_progress';
        $courseStmt->bind_param("iis", $user_id, $course_id, $status);
        $courseStmt->execute();

        // Course 2 → locked
        $course_id = 2;
        $status = 'locked';
        $courseStmt->execute();

        // Course 3 → locked
        $course_id = 3;
        $status = 'locked';
        $courseStmt->execute();

        header("Location: wellcome.php?signup=success");
        exit();

    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
