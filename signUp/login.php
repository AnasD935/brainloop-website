<?php
global $conn;
require 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, name FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $hashed_password, $name);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;

            header("Location: /web-fall-project/pricing/pricing.html");
            exit;
        } else {
            echo "Wrong password.";
        }
    } else {
        echo "Email not found.";
    }
}
?>
