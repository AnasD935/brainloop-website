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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $finalAmount = floatval($_POST['finalAmount'] ?? $amount);

    // Insert payment
    $stmt = $conn->prepare("INSERT INTO payment (user_id, amount, duration_months) VALUES (?, ?, ?)");
    $stmt->bind_param("idi", $user_id, $finalAmount, $duration);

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
    <link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="200x200" />
<link rel="icon" type="image/svg+xml" href="../favicon.svg" />
<link rel="shortcut icon" href="../favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
</head>
<body>

<div class="layout">
    <div class="left">
        <div class="billing-header">
            <div><div class="bh-label">PLAN</div><div class="bh-value"><?= strtoupper($plan) ?></div></div>
            <div><div class="bh-label">AMOUNT</div><div class="bh-value" id="amountValue">$<?= number_format($amount,2) ?></div></div>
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

        <!-- Promo Code -->
        <label>Promo Code</label>
        <input type="text" id="promoInput" placeholder="Enter promo code">
        <button type="button" id="promoBtn">Check Promo</button>
        <p id="promoMsg"></p>

        <button type="submit">Confirm Payment</button>
        <p id="error"></p>
        <p id="success"></p>

        <!-- Hidden finalAmount field -->
        <input type="hidden" name="finalAmount" id="finalAmount" value="<?= $amount ?>">
    </form>
</div>

<script>
    const card = document.querySelector(".credit-card");
    const cardNumDisplay = document.querySelector(".card-number-display");
    const nameDisplay = document.querySelector(".card-holder-name");
    const expDisplay = document.querySelector(".exp-date");
    const cvvBox = document.querySelector(".cvv-box");

    const nameInput = document.getElementById("name");
    const cardInput = document.getElementById("cardnumber");
    const expInput = document.getElementById("exp");
    const cvvInput = document.getElementById("cvv");
    const form = document.getElementById("paymentForm");

    const error = document.getElementById("error");
    const success = document.getElementById("success");

    const promoInput = document.getElementById("promoInput");
    const promoBtn = document.getElementById("promoBtn");
    const promoMsg = document.getElementById("promoMsg");
    const finalAmountInput = document.getElementById("finalAmount");
    const amountDisplay = document.getElementById("amountValue");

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

        success.innerText = `Payment of $${finalAmountInput.value} accepted ✔️`;
        setTimeout(()=>{ form.submit(); }, 500);
    });

    // Promo code check
    promoBtn.addEventListener('click', async () => {
        const promoCode = promoInput.value.trim();
        if (!promoCode) {
            promoMsg.textContent = 'Please enter a promo code';
            promoMsg.style.color = 'red';
            return;
        }

        try {
            const response = await fetch('cehackPromoCode.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `promoCode=${encodeURIComponent(promoCode)}&amount=<?= $amount ?>`
            });
            const data = await response.json();

            if (data.success) {
                promoMsg.textContent = `✅ ${data.message}: $${data.discount.toFixed(2)} discount applied!`;
                promoMsg.style.color = 'green';

                // Update amount display
                amountDisplay.innerHTML = `
                <span style="text-decoration: line-through; opacity: 0.7;">$<?= number_format($amount,2) ?></span>
                <span> $${data.finalAmount.toFixed(2)}</span>
                <div style="color: green; font-size: 0.8em;">Saved: $${data.discount.toFixed(2)}</div>
            `;

                // Update hidden field
                finalAmountInput.value = data.finalAmount;
            } else {
                promoMsg.textContent = `❌ ${data.message}`;
                promoMsg.style.color = 'red';
            }

        } catch (err) {
            console.error(err);
            promoMsg.textContent = 'Error checking promo code';
            promoMsg.style.color = 'red';
        }
    });
</script>

</body>
</html>
