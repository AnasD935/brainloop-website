<?php
global $conn;
session_start();
require __DIR__ . '/../signUp/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug: show POST
echo "<pre>";
print_r($_POST);
echo "</pre>";

// PROTECT PAGE
if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

// Handle only POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $plan   = $_POST['plan']   ?? null;
    $amount = $_POST['amount'] ?? null;

    if (!$plan || !$amount) {
        die("Missing plan or amount.");
    }

    $userId = (int) $_SESSION['user_id'];
    $amount = (float) $amount;

    $duration = ($plan === 'monthly') ? 1 : (($plan === 'yearly') ? 12 : 0);

    // SAFER: check for errors
    $stmt = $conn->prepare(
        "INSERT INTO payment (user_id, amount, duration_months) VALUES (?, ?, ?)"
    );
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    if (!$stmt->bind_param("idi", $userId, $amount, $duration)) {
        die("Bind failed: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    echo "<h2 style='color:green'>Payment saved successfully.</h2>";
    // you can redirect instead:
    // header("Location: /web-fall-project/dashboard.php"); exit();
} else {
    echo "No form submitted.";
}
