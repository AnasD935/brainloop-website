/* ----------------- GET PLAN + AMOUNT ----------------- */
const params = new URLSearchParams(window.location.search);
const plan = params.get("plan");
const amount = params.get("amount");

/* If user came empty page or manipulated URL */
if (!plan || !amount || isNaN(amount)) {
    document.getElementById("selected-plan").innerText = "⚠️ No plan selected";
    document.getElementById("selected-amount").innerText = "";
} else {
    document.getElementById("selected-plan").innerText = "Chosen Plan: " + plan.toUpperCase();
    document.getElementById("selected-amount").innerText = "Amount: $" + amount;
}

/* ----------------- CREDIT CARD UI ----------------- */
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

// Card number formatting
cardInput.addEventListener("input", e => {
    let val = e.target.value.replace(/\D/g, "");
    val = val.match(/.{1,4}/g)?.join(" ") || "";
    e.target.value = val;
    cardNumDisplay.innerText = val || "#### #### #### ####";
});

// Name visual update
nameInput.addEventListener("input", e => {
    nameDisplay.innerText = e.target.value || "FULL NAME";
});

// Expiration formatting
expInput.addEventListener("input", e => {
    let v = e.target.value.replace(/\D/g, "");
    if (v.length >= 3) v = v.slice(0,2) + "/" + v.slice(2,4);
    e.target.value = v;
    expDisplay.innerText = v || "MM/YY";
});

// CVV flip animation
cvvInput.addEventListener("focus", () => card.classList.add("active"));
cvvInput.addEventListener("blur", () => card.classList.remove("active"));
cvvInput.addEventListener("input", e => {
    cvvBox.innerText = e.target.value || "***";
});

/* ----------------- LUHN CHECK ----------------- */
function isValidCard(num) {
    num = num.replace(/\s/g, "");
    let sum = 0;
    let alt = false;
    for (let i = num.length - 1; i >= 0; i--) {
        let digit = parseInt(num[i]);
        if (alt) {
            digit *= 2;
            if (digit > 9) digit -= 9;
        }
        sum += digit;
        alt = !alt;
    }
    return sum % 10 === 0;
}

/* ----------------- FORM VALIDATION + SUBMIT ----------------- */
form.addEventListener("submit", e => {
    e.preventDefault();
    error.innerText = "";
    success.innerText = "";

    const name = nameInput.value.trim();
    const cardNumber = cardInput.value.trim();
    const exp = expInput.value.trim();
    const cvv = cvvInput.value.trim();

    // Validation
    if (name.length < 3) {
        error.innerText = "Invalid name.";
        return;
    }

    const cleanCard = cardNumber.replace(/\s/g,"");
    if (!cleanCard.startsWith("4") || cleanCard.length !== 16) {
        error.innerText = "Only Visa accepted.";
        return;
    }

    if (!isValidCard(cardNumber)) {
        error.innerText = "Invalid card number.";
        return;
    }

    if (!/^\d{2}\/\d{2}$/.test(exp)) {
        error.innerText = "Expiration must be MM/YY.";
        return;
    }

    const [m, y] = exp.split("/");
    const now = new Date();
    const cm = now.getMonth() + 1;
    const cy = now.getFullYear() % 100;

    if (+m < 1 || +m > 12) {
        error.innerText = "Invalid month.";
        return;
    }

    if (+y < cy || (+y === cy && +m < cm)) {
        error.innerText = "Card expired.";
        return;
    }

    if (cvv.length !== 3 || !/^\d{3}$/.test(cvv)) {
        error.innerText = "Invalid CVV.";
        return;
    }

    /* ---------- SUCCESS: show message, send email, then SUBMIT ---------- */
    success.innerText = `Payment of $${amount} accepted ✔️`;

    const last4 = cleanCard.slice(-4);

    // Send invoice email
    emailjs.send("service_joeltjp", "template_1bw4w7b", {
        email: "saeedenab87@gmail.com",
        from_name: "BrainLoop",
        billing_type: "Visa",
        plan_price: amount,
        invoice_amount: amount,
        card_last4: last4
    }).then(() => {
        console.log("Invoice sent ✔️");
    }).catch(err => {
        console.error("Email failed:", err);
    });

    // Submit form to PHP after a small delay
    setTimeout(() => {
        form.submit();
    }, 800);
});
