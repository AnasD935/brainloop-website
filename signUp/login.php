<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

$loginError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email    = trim($_POST['login_email'] ?? '');
    $password = $_POST['login_password'] ?? '';

    if ($email === '' || $password === '') {
        header("Location: wellcome.php?error=1");
        exit;
    }

    $stmt = $conn->prepare("
         SELECT id, password, name, is_subscriber, role
        FROM users
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    // ❌ Email not found
    if ($stmt->num_rows !== 1) {
        header("Location: wellcome.php?error=1");
        exit;
    }

    $stmt->bind_result($id, $hashed_password, $name, $is_subscriber,$role);
    $stmt->fetch();

    // ❌ Wrong password
    if (!password_verify($password, $hashed_password)) {
        header("Location: wellcome.php?error=1");
        exit;
    }

    // ✅ LOGIN SUCCESS
    $_SESSION['user_id']       = $id;
    $_SESSION['name']          = $name;
    $_SESSION['is_subscriber'] = (int)$is_subscriber;
    $_SESSION['role']          = $role;


    if($role === 'admin') {
        header("Location: /web-fall-project/admin/admin.php");
    }
    // ✅ ROUTING LOGIC (ALL HERE)
    elseif ((int)$is_subscriber === 1) {
        header("Location: /web-fall-project/main/main.php");
    } else {
        header("Location: /web-fall-project/pricing/pricing.html");
    }
    exit;
}
?>