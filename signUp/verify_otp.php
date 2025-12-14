<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if (empty($_SESSION['reset_data'])) {
    header('Location: request_otp.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = $_POST['otp'] ?? '';
    $email = $_SESSION['reset_data']['email'] ?? '';
    $storedOtp = $_SESSION['reset_data']['otp'] ?? '';

    if (empty($otp)) {
        $error = 'Please enter the verification code';
    } elseif ($otp !== $storedOtp) {
        $error = 'Invalid verification code';
    } else {
        // OTP is valid, redirect to password reset
        $_SESSION['otp_verified'] = true;
        header('Location: reset_password.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <style>
        /* Same styles as request_otp.php */
        body {
            font-family: system-ui, sans-serif;
            background: #f3f5f6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 12px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
        }
        button {
            background-color: #5b7fff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
    </style>
</head>
<body>
<div class="container">
    <h3>Verify OTP</h3>

    <?php if (!empty($error)): ?>
        <div class="message error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="otp">Enter the 6-digit code sent to your email</label>
            <input
                type="text"
                id="otp"
                name="otp"
                placeholder="Enter OTP"
                required
                maxlength="6"
                pattern="\d{6}"
                title="Please enter a 6-digit number"
            >
        </div>
        <button type="submit">Verify Code</button>
    </form>

    <p style="margin-top: 20px;">
        <a href="request_otp.php">Resend code</a> |
        <a href="login.php">Back to Login</a>
    </p>
</div>
</body>
</html>