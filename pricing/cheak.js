// Initialize EmailJS with your public key
emailjs.init("uPAaZaPgRMm3c5amk");

// Function to send test email with default values
function sendTestEmail() {
    const email = "saeedenab87@gmail.com";
    const amount = "$96.00";
    const plan = "Yearly";
    const last4 = "0154";
    
    emailjs.send("service_joeltjp", "template_1bw4w7b", {
        email: email,
        from_name: "BrainLoop",
        billing_type: plan,
        plan_price: amount,
        invoice_amount: amount,
        card_last4: last4
    }).then(() => {
        alert("Email sent successfully to " + email);
        console.log("Email sent successfully!");
    }).catch(error => {
        alert("Failed to send email. Check console for details.");
        console.error("Email failed:", error);
    });
}