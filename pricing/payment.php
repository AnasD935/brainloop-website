<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ======================
   GET: DISPLAY PAGE
   ====================== */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    if (!isset($_GET['plan'], $_GET['amount'])) {
        die("No plan selected.");
    }

    $_SESSION['plan'] = $_GET['plan'];
    $_SESSION['original_amount'] = floatval($_GET['amount']);
}

/* ======================
   POST: SAVE PAYMENT
   ====================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_POST['finalAmount'])) {
        die("finalAmount missing");
    }

    if (!isset($_SESSION['plan'])) {
        die("Plan missing");
    }

    $plan = $_SESSION['plan'];
    $finalAmount = floatval($_POST['finalAmount']);

    $duration_map = [
            "monthly" => 1,
            "yearly"  => 12
    ];

    if (!isset($duration_map[$plan])) {
        die("Invalid plan");
    }

    $duration = $duration_map[$plan];

    $stmt = $conn->prepare(
            "INSERT INTO payment (user_id, amount, duration_months)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param("idi", $user_id, $finalAmount, $duration);

    if (!$stmt->execute()) {
        die("DB error: " . $stmt->error);
    }

    $stmt->close();

    $update = $conn->prepare("UPDATE users SET is_subscriber = 1 WHERE id = ?");
    $update->bind_param("i", $user_id);
    $update->execute();
    $update->close();

    $_SESSION['is_subscriber'] = 1;

    header("Location: /web-fall-project/main/main.php");
    exit();
}

/* ======================
   VALUES FOR HTML
   ====================== */
$plan = $_SESSION['plan'];
$amount = $_SESSION['original_amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment</title>
<<<<<<< HEAD
    <link rel="stylesheet" href="visa.css">
    <link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="200x200" />
<link rel="icon" type="image/svg+xml" href="../favicon.svg" />
<link rel="shortcut icon" href="../favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
=======
>>>>>>> ab11e0784025e6603373837ca86e8fa037632669
</head>
<body>

<h3>Plan: <?= strtoupper($plan) ?></h3>
<h3>Total: <span id="price">$<?= number_format($amount, 2) ?></span></h3>

<form id="paymentForm">
    <input type="text" id="promo" placeholder="Promo code">
    <button type="button" id="applyPromo">Apply</button>

    <input type="hidden" name="finalAmount" id="finalAmount" value="<?= $amount ?>">

    <br><br>
    <button type="submit">Confirm Payment</button>
</form>

<script>
    const originalAmount = <?= $amount ?>;
    let finalAmount = originalAmount;

    const priceEl = document.getElementById("price");
    const finalInput = document.getElementById("finalAmount");

    document.getElementById("applyPromo").addEventListener("click", async () => {
        const code = document.getElementById("promo").value.trim();
        if (!code) return;

        const res = await fetch("cehackPromoCode.php", {
            method: "POST",
            headers: {"Content-Type":"application/x-www-form-urlencoded"},
            body: `promoCode=${encodeURIComponent(code)}&amount=${originalAmount}`
        });

        const data = await res.json();

        if (data.success) {
            finalAmount = Math.max(0, originalAmount - data.discount);
            finalInput.value = finalAmount;
            priceEl.textContent = "$" + finalAmount.toFixed(2);
        } else {
            alert("Invalid promo");
        }
    });

    document.getElementById("paymentForm").addEventListener("submit", e => {
        e.preventDefault();

        const fd = new FormData(e.target);

        fetch("payment.php", {
            method: "POST",
            body: fd
        }).then(res => {
            if (res.redirected) {
                window.location.href = res.url;
            }
        });
    });
</script>

</body>
</html>
