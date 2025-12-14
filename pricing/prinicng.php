<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$plan   = $_GET['plan'] ?? null;
$amount = $_GET['amount'] ?? null;

if (!$plan || !$amount) die("No plan selected.");

// Duration mapping
$duration_map = ["monthly"=>1,"yearly"=>12];
$duration = $duration_map[$plan] ?? null;
if ($duration === null) die("Invalid plan.");

// Handle form submission: this runs only after JS validated the card and called form.submit()
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Insert payment
    $stmt = $conn->prepare("INSERT INTO payment (user_id, amount, duration_months) VALUES (?, ?, ?)");
    $stmt->bind_param("idi", $user_id, $amount, $duration);
<<<<<<< HEAD

    if ($stmt->execute()) {
        $stmt->close();

        // Update subscriber status
        $update = $conn->prepare("UPDATE users SET is_subscriber = 1 WHERE id = ?");
        $update->bind_param("i", $user_id);
        $update->execute();
        $update->close();

        $_SESSION['is_subscriber'] = 1;
        header("Location: /web-fall-project/main/main.php");
        exit();

=======
        if ($stmt->execute()) {
        // Update user's subscription status
        $updateStmt = $conn->prepare("UPDATE users SET is_subscriber = 1 WHERE id = ?");
        $updateStmt->bind_param("i", $user_id);
        if ($updateStmt->execute()) {
            header("Location: success_payment.php");
            exit();
        } else {
            $error = "Payment processed but failed to update subscription status: " . $conn->error;
        }
        $updateStmt->close();
>>>>>>> 274ff9a199eaa30623def0e64f4ef9ada249a1fc
    } else {
        $error = "Payment processing failed: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment</title>
<link rel="stylesheet" href="visa.css">
</head>
<body>

<div class="layout">
    <div class="left">
        <div class="billing-header">
            <div><div class="bh-label">PLAN</div><div class="bh-value"><?= strtoupper($plan) ?></div></div>
            <div><div class="bh-label">AMOUNT</div><div class="bh-value">$<?= $amount ?></div></div>
        </div>
        <div class="credit-card">
            <div class="front card-face">
                <div class="chip"></div>
                <div class="card-number-display">#### #### #### ####</div>
                <div class="card-holder"><label>Card Holder</label><div class="card-holder-name">FULL NAME</div></div>
                <div class="card-exp"><label>Expires</label><div class="exp-date">MM/YY</div></div>
            </div>
            <div class="back card-face">
                <div class="stripe"></div>
                <div class="cvv-box">***</div>
            </div>
        </div>
    </div>

    <form id="paymentForm" method="post">
        <?php if(!empty($error)) echo "<div id='error'>$error</div>"; ?>
        <label>Name on Card</label>
        <input type="text" id="name" name="card_name" placeholder="John Doe" required>
        <label>Card Number</label>
        <input type="text" id="cardnumber" name="card_number" maxlength="19" placeholder="1234 5678 9012 3456" required>
        <label>Expiration (MM/YY)</label>
        <input type="text" id="exp" name="exp" maxlength="5" placeholder="10/27" required>
        <label>CVV</label>
        <input type="password" id="cvv" name="cvv" maxlength="3" placeholder="123" required>
        <button type="submit">Confirm Payment</button>
        <p id="error"></p>
        <p id="success"></p>
    </form>
</div>

<script>
    // YOUR EXISTING JS VALIDATION + LUHN CHECK
    const card = document.querySelector(".credit-card");
    const cardNumDisplay = document.querySelector(".card-number-display");
    const nameDisplay = document.querySelector(".card-holder-name");
    const expDisplay = document.querySelector(".exp-date");
    const cvvBox = document.querySelector(".cvv-box");

    const nameInput = document.getElementById("name");
    const cardInput = document.getElementById("cardnumber");
    const expInput = document.getElementById("exp");
    const cvvInput = document.getElementById("cvv");
    let form = document.getElementById("paymentForm");
    const error = document.getElementById("error");
    const success = document.getElementById("success");

    // Card formatting + visual update
    cardInput.addEventListener("input", e => {
        let val = e.target.value.replace(/\D/g,"").match(/.{1,4}/g);
        val = val ? val.join(" ") : "";
        e.target.value = val;
        cardNumDisplay.innerText = val || "#### #### #### ####";
    });
    nameInput.addEventListener("input", e => nameDisplay.innerText = e.target.value || "FULL NAME");
    expInput.addEventListener("input", e => {
        let v = e.target.value.replace(/\D/g,"");
        if (v.length>=3) v=v.slice(0,2)+"/"+v.slice(2,4);
        e.target.value=v;
        expDisplay.innerText=v || "MM/YY";
    });
    cvvInput.addEventListener("focus",()=>card.classList.add("active"));
    cvvInput.addEventListener("blur",()=>card.classList.remove("active"));
    cvvInput.addEventListener("input", e=>cvvBox.innerText=e.target.value || "***");

    // Luhn Check
    function isValidCard(num){
        num=num.replace(/\s/g,"");
        let sum=0,alt=false;
        for(let i=num.length-1;i>=0;i--){
            let digit=parseInt(num[i]);
            if(alt){digit*=2;if(digit>9)digit-=9;}
            sum+=digit;alt=!alt;
        }
        return sum%10===0;
    }

    // Form submission
    form.addEventListener("submit", e => {
        e.preventDefault();
        error.innerText="";
        success.innerText="";

        const name = nameInput.value.trim();
        const cardNumber = cardInput.value.trim();
        const exp = expInput.value.trim();
        const cvv = cvvInput.value.trim();

        const cleanCard = cardNumber.replace(/\s/g,"");

        // Client-side validations
        if(name.length<3){ error.innerText="Invalid name"; return; }
        if(!cleanCard.startsWith("4") || cleanCard.length!==16){ error.innerText="Only Visa accepted"; return; }
        if(!isValidCard(cardNumber)){ error.innerText="Invalid card number"; return; }
        if(!/^\d{2}\/\d{2}$/.test(exp)){ error.innerText="Expiration must be MM/YY"; return; }
        const [m,y] = exp.split("/"); 
        const now=new Date(), cm=now.getMonth()+1, cy=now.getFullYear()%100;
        if(+m<1||+m>12){ error.innerText="Invalid month"; return; }
        if(+y<cy || (+y===cy && +m<cm)){ error.innerText="Card expired"; return; }
        if(cvv.length!==3 || !/^\d{3}$/.test(cvv)){ error.innerText="Invalid CVV"; return; }

        // Card accepted → submit form to PHP
        success.innerText = `Payment of $<?= $amount ?> accepted ✔️`;
        setTimeout(()=>{ form.submit(); }, 500);
    });
</script>
</body>
</html>
