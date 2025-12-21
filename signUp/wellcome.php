<?php
session_start();
$errorMessage = "";
if (isset($_GET['error'])) {
    $errorMessage = "Incorrect email or password";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">
<title>Welcome - Brain Loop</title>
<link rel="icon" type="image/png" href="../favicon-96x96.png" sizes="200x200" />
<link rel="icon" type="image/svg+xml" href="../favicon.svg" />
<link rel="shortcut icon" href="../favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
</head>
<body>
<div class="container" id="container">

    <!-- SIGN UP FORM -->
   <div class="form-container sign-up-container">
        <form action="signup.php" method="POST" class="back">
            <img src="../img/logo.png" height="150" width="150" class="glow-img">
            <h1 class="black">Create Account</h1>

            <input type="text" name="name" placeholder="Name" required />
            <input type="email" name="email" placeholder="Email" required />
            <input type="password" name="password" placeholder="Password" required />

            <button type="submit">Sign Up</button>
        </form>
    </div>

    <!-- SIGN IN FORM -->
    <div class="form-container sign-in-container">
        <form method="POST" action="login.php" class="back">
            <img src="../img/logo.png" height="150" width="150" class="glow-img">
            <h1 class="black">Sign In</h1>

            <input type="email" name="login_email" placeholder="Email" value="<?php echo isset($_POST['login_email'])?htmlspecialchars($_POST['login_email']):''; ?>" required />
            
            <?php if(!empty($errorMessage)): ?>
                <div style="color:#FF6B6B;font-size:12px;margin-top:2px;font-weight:600;">
                    <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>

            <input type="password" name="login_password" placeholder="Password" required />

            <a href="requst_otp.php" style="color: #00e098;">Forgot your password?</a>
            <button type="submit" name="login">Sign In</button>
        </form>
    </div>

    <!-- SLIDER UI -->
    <div class="overlay-container">
        <div class="overlay">
            <div class="overlay-panel overlay-left">
                <h1>Welcome Back!</h1>
                <p>To keep connected with us please login with your personal info</p>
                <button class="ghost" id="signIn">Sign In</button>
            </div>
            <div class="overlay-panel overlay-right">
                <h1>Welcome to Brain Loop!</h1>
                <p>Enter your personal details and start your journey with us</p>
                <button class="ghost" id="signUp">Sign Up</button>
            </div>
        </div>
    </div>
</div>

<script>

    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const signupStatus = urlParams.get('signup');

        if(signupStatus === 'success') {
            showPopup("Account created successfully! You can now login");
        } else if(signupStatus === 'exist') {
            showPopup("Account already exists! Try to login.");
        }

        // Remove query param from URL
        if(signupStatus) {
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });

    function showPopup(message) {
        const popup = document.createElement('div');
        popup.innerText = message;
        popup.style.position = "fixed";
        popup.style.top = "-100px";
        popup.style.left = "50%";
        popup.style.transform = "translateX(-50%)";
        popup.style.backgroundColor = "#00e098";
        popup.style.color = "#FFF";
        popup.style.padding = "15px 25px";
        popup.style.borderRadius = "10px";
        popup.style.boxShadow = "0 5px 15px rgba(0,0,0,0.3)";
        popup.style.fontSize = "16px";
        popup.style.zIndex = "9999";
        popup.style.transition = "top 0.5s ease";
        document.body.appendChild(popup);

        setTimeout(() => { popup.style.top = "20px"; }, 100);
        setTimeout(() => { popup.style.top = "-100px"; }, 3100);
        setTimeout(() => { popup.remove(); }, 3600);
    }
</script>

<script src="signUp.js"></script>
</body>
</html>
