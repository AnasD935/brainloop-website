<?php
session_start();

// User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

// Get plan + amount from URL
$plan   = $_GET['plan']   ?? null;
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

    <!-- CREDIT CARD PREVIEW -->
    <div class="left">
   
        <div class="billing-header">
    <div>
        <div class="bh-label">PLAN</div>
        <div class="bh-value"><?php echo strtoupper($plan); ?></div>
    </div>

    <div>
        <div class="bh-label">AMOUNT</div>
        <div class="bh-value">$<?php echo $amount; ?></div>
    </div>
</div>
        
        <div class="credit-card">
            <div class="front card-face">
                <div class="chip"></div>
                <div class="card-number-display">#### #### #### ####</div>

                <div class="card-holder">
                    <label>Card Holder</label>
                    <div class="card-holder-name">FULL NAME</div>
                </div>

                <div class="card-exp">
                    <label>Expires</label>
                    <div class="exp-date">MM/YY</div>
                </div>
            </div>

            <div class="back card-face">
                <div class="stripe"></div>
                <div class="cvv-box">***</div>
            </div>
        </div>
    </div>

    <!-- PAYMENT FORM -->
    <form id="paymentForm" action="/web-fall-project/pricing/pricing.php" method="post">

        <!-- Hidden to send values -->
        <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan); ?>">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">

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



<!-- EMAIL JS FIXED COMMENT -->
<!-- <script src="https://cdn.jsdelivr.net/npm/emailjs-com@3/dist/email.min.js"></script> -->
<script>
    emailjs.init("uPAaZaPgRMm3c5amk");
</script>
<script src="cheak.js"></script>
</body>
</html>
