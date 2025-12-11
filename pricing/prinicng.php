<?php
session_start();

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}


// Get plan + amount from URL
$plan   = $_GET['plan']  ?? null;
$amount = $_GET['amount'] ?? null;

if (!$plan || !$amount) {
    die("No plan selected.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Card Form</title>
    <link rel="stylesheet" href="visa.css">
</head>
<body>

<div class="layout">

    <h3>Chosen Plan: <?php echo htmlspecialchars(strtoupper($plan)); ?></h3>
    <h2>Amount: $<?php echo htmlspecialchars($amount); ?></h2>

    <form id="paymentForm" action="/web-fall-project/pricing/pricing.php" method="post">
        <!-- send plan & amount to PHP -->

        <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan); ?>">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">

        <!-- give fields NAMES so PHP can see them if needed -->
        <label>Name on Card</label>
        <input type="text" id="name" name="card_name" placeholder="John Doe" required>

        <label>Card Number</label>
        <input type="text" id="cardnumber" name="card_number" maxlength="19" placeholder="1234 5678 9012 3456" required>

        <label>Expiration (MM/YY)</label>
        <input type="text" id="exp" name="exp" maxlength="5" placeholder="10/27" required>

        <label>CVV</label>
        <input type="password" id="cvv" name="cvv" maxlength="3" placeholder="123" required>

        <button type="submit">Confirm Payment</button>

        <p id="error" style="color:red;"></p>
        <p id="success" style="color:green;"></p>
    </form>

</div>

</body>
</html>

