<?php
global $conn;
require 'signUp/db.php';
session_start();

// Show MySQL / PHP errors while debugging
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_SESSION['user_id'])) {
        die("User not logged in, no user_id in session.");
    }

    // Get values from POST
    $plan   = isset($_POST['plan']) ? $_POST['plan'] : null;
    $amount = isset($_POST['amount']) ? $_POST['amount'] : null;

    if ($plan === null || $amount === null) {
        die("Missing plan or amount in POST.");
    }

    // Decide duration based on plan
    if ($plan === 'monthly') {
        $duration = 1;
    } elseif ($plan === 'yearly') {
        $duration = 12;
    } else {
        $duration = 0; // basic / free / unknown
    }

    $userId   = (int) $_SESSION['user_id'];
    $amount   = (float) $amount;
    $duration = (int) $duration;

    // IMPORTANT: use the actual table name: payment OR payments
    $stmt = $conn->prepare(
        "INSERT INTO payment (user_id, amount, duration_months)
         VALUES (?, ?, ?)"
    );

    // i = int, d = double/float, i = int
    $stmt->bind_param("idi", $userId, $amount, $duration);

    $stmt->execute();

    echo "Payment saved successfully.";
    // header("Location: pricing.html"); exit; // if you want redirect
}
?>
