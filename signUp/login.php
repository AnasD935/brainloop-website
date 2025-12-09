<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
global $conn;
require 'db.php';
session_start();

$emailError = "";
$passwordError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check if email exists
    $stmt = $conn->prepare("SELECT id, password, name FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        // Email exists, check password
        $stmt->bind_result($id, $hashed_password, $name);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            // Login success
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;
            header("Location: /web-fall-project/pricing/pricing.html");
            exit;
        } else {
            // Password incorrect
            $passwordError = "Incorrect password.";
        }
    } else {
        // Email not found
        $emailError = "Email not found.";
    }
}
?>
