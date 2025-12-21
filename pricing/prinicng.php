<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$plan   = $_GET['plan'] ?? null;


$duration_map = ["monthly"=>1,"yearly"=>12];
$duration = $duration_map[$plan] ?? null;
if ($duration === null) die("Invalid plan.");

// Set amount based on plan
$amounts = [
    'monthly' => 19.99,
    'yearly' => 192.99  // Discounted price for annual subscription
];
$amount = $amounts[$plan] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the final amount (either discounted or original)
    $finalAmount = $_POST['amount'] ?? $amount;
    
    $stmt = $conn->prepare(
            "INSERT INTO payment (user_id, amount, duration_months) VALUES (?, ?, ?)"
    );
    $stmt->bind_param("idi", $user_id, $finalAmount, $duration);

    if ($stmt->execute()) {
        $stmt->close();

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
</head>
<body>

<div class="layout">
    <div class="left">
        <div class="billing-header">
            <div>
                <div class="bh-label">PLAN</div>
                <div class="bh-value"><?= strtoupper($plan) ?></div>
            </div>
            <div>
                <div class="bh-label">TOTAL</div>
                <div class="bh-value total-amount">$<?= $amount ?></div>
            </div>
        </div>
        <input type="hidden" id="originalAmount" value="<?= $amount ?>">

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

    <form id="paymentForm" method="post">
        <?php if(!empty($error)) echo "<div id='error'>$error</div>"; ?>

        <label>Name on Card</label>
        <input type="text" id="name" placeholder="John Doe" required>

        <label>Card Number</label>
        <input type="text" id="cardnumber" maxlength="19"
               placeholder="1234 5678 9012 3456" required>

        <label>Expiration (MM/YY)</label>
        <input type="text" id="exp" maxlength="5" placeholder="10/27" required>

        <label>CVV</label>
        <input type="password" id="cvv" maxlength="3" placeholder="123" required>

        <!-- PROMO CODE SECTION -->
        <label>Promo Code</label>
        <div style="display:flex; gap:8px;">
            <input type="text" id="promo" placeholder="Enter promo code">
            <button type="button" id="checkPromo">Check</button>
        </div>
        <p id="promoMessage"></p>

        <button type="submit">Confirm Payment</button>

        <p id="error"></p>
        <p id="success"></p>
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
    const promoInput = document.getElementById("promo");
    const promoBtn = document.getElementById("checkPromo");
    const promoMsg = document.getElementById("promoMessage");

    const form = document.getElementById("paymentForm");
    const error = document.getElementById("error");
    const success = document.getElementById("success");

    /* Card visuals */
    cardInput.addEventListener("input", e => {
        let val = e.target.value.replace(/\D/g,"").match(/.{1,4}/g);
        val = val ? val.join(" ") : "";
        e.target.value = val;
        cardNumDisplay.innerText = val || "#### #### #### ####";
    });
    nameInput.addEventListener("input", e => {
        nameDisplay.innerText = e.target.value || "FULL NAME";
    });
    expInput.addEventListener("input", e => {
        let v = e.target.value.replace(/\D/g,"");
        if (v.length >= 3) v = v.slice(0,2) + "/" + v.slice(2,4);
        e.target.value = v;
        expDisplay.innerText = v || "MM/YY";
    });
    cvvInput.addEventListener("focus", () => card.classList.add("active"));
    cvvInput.addEventListener("blur", () => card.classList.remove("active"));
    cvvInput.addEventListener("input", e => {
        cvvBox.innerText = e.target.value || "***";
    });


    promoBtn.addEventListener("click", () => {
        const code = promoInput.value.trim().toUpperCase();
        promoMsg.style.color = "red";

        if (!code) {
            promoMsg.innerText = "Enter a promo code first";
            return;
        }

        if (code === "SAVE10" || code === "STUDENT") {
            promoMsg.style.color = "green";
            promoMsg.innerText = "Promo code applied ✔️";
        } else {
            promoMsg.innerText = "Invalid promo code";
        }
    });

    /* Luhn */
    function isValidCard(num){
        num = num.replace(/\s/g,"");
        let sum = 0, alt = false;
        for(let i = num.length - 1; i >= 0; i--){
            let digit = parseInt(num[i]);
            if(alt){
                digit *= 2;
                if(digit > 9) digit -= 9;
            }
            sum += digit;
            alt = !alt;
        }
        return sum % 10 === 0;
    }

    /* Payment submit */
    form.addEventListener("submit", e => {
        e.preventDefault();
        error.innerText = "";
        success.innerText = "";

        const cardNumber = cardInput.value.replace(/\s/g,"");
        const exp = expInput.value.trim();
        const cvv = cvvInput.value.trim();

        if(!cardNumber.startsWith("4") || cardNumber.length !== 16){
            error.innerText = "Only Visa accepted";
            return;
        }
        if(!isValidCard(cardInput.value)){
            error.innerText = "Invalid card number";
            return;
        }
        if(!/^\d{2}\/\d{2}$/.test(exp)){
            error.innerText = "Expiration must be MM/YY";
            return;
        }
        if(!/^\d{3}$/.test(cvv)){
            error.innerText = "Invalid CVV";
            return;
        }

        // Get the final amount (discounted if promo code was applied)
        const finalAmountInput = document.querySelector('input[name="finalAmount"]');
        const finalAmount = finalAmountInput ? finalAmountInput.value : '<?= $amount ?>';

        if (!finalAmountInput) {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'finalAmount';
            hiddenInput.value = finalAmount;
            form.appendChild(hiddenInput);
        }

        success.innerText = "Payment accepted ✔️";

        const formData = new FormData(form);
        formData.set('amount', finalAmount);

        // Submit the form with the updated data
        fetch(form.action, {
            method: 'POST',
            body: formData
        }).then(response => {
            if (response.redirected) {
                window.location.href = response.url;
            }
        });
    });

    // Promo code validation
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
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `promoCode=${encodeURIComponent(promoCode)}&amount=<?= $amount ?>`
            });

            const data = await response.json();

            if (data.success) {
                promoMsg.textContent = `✅ ${data.message}: $${data.discount.toFixed(2)} discount applied!`;
                promoMsg.style.color = 'green';

                // Update the amount display in the UI
                const amountDisplay = document.querySelector('.total-amount');
                const originalAmount = parseFloat(document.getElementById('originalAmount').value);

                if (amountDisplay) {
                    // Show the original total with strikethrough and new total
                    const newTotal = Math.max(0, originalAmount - data.discount);
                    amountDisplay.innerHTML = `
                        <span style="text-decoration: line-through; opacity: 0.7;">$${originalAmount.toFixed(2)}</span>
                        <span> $${newTotal.toFixed(2)}</span>
                        <div style="color: green; font-size: 0.9em;">
                            (Saved: $${data.discount.toFixed(2)})
                        </div>
                    `;

                    // Update the hidden input with the final amount
                    let hiddenInput = document.querySelector('input[name="finalAmount"]');
                    if (!hiddenInput) {
                        hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'finalAmount';
                        form.appendChild(hiddenInput);
                    }
                    hiddenInput.value = newTotal;
                }

                // Add a hidden input to the form with the final amount
                let hiddenInput = document.querySelector('input[name="finalAmount"]');
                if (!hiddenInput) {
                    hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'finalAmount';
                    form.appendChild(hiddenInput);
                }
                hiddenInput.value = data.finalAmount;

            } else {
                promoMsg.textContent = `❌ ${data.message}`;
                promoMsg.style.color = 'red';
            }
        } catch (error) {
            console.error('Error:', error);
            promoMsg.textContent = 'An error occurred while validating the promo code';
            promoMsg.style.color = 'red';
        }
    });

    promoInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            promoBtn.click();
        }
    });


    form.addEventListener("submit", function(e) {
        e.preventDefault();

        // Get the final amount (discounted if promo was applied)
        const finalAmountInput = document.querySelector('input[name="finalAmount"]');
        const finalAmount = finalAmountInput ? finalAmountInput.value : '<?= $amount ?>';

        // Create form data with all fields
        const formData = new FormData();
        formData.append('amount', finalAmount);  // This is the discounted amount
        formData.append('plan', '<?= $plan ?>'); // Include the plan in the form data

        // Add other form fields
        formData.append('name', document.getElementById('name').value);
        formData.append('cardnumber', document.getElementById('cardnumber').value);
        formData.append('exp', document.getElementById('exp').value);
        formData.append('cvv', document.getElementById('cvv').value);

        // Submit the form
        fetch('payment.php', {
            method: 'POST',
            body: formData
        }).then(response => {
            if (response.redirected) {
                window.location.href = response.url;
            }
        }).catch(err => {
            console.error('Error:', err);
            document.getElementById('error').textContent = "An error occurred while processing your payment";
        });
    });
</script>

</body>
</html>
