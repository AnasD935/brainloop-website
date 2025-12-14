<?php
session_start();
require_once 'db.php';

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $otp = $_POST['otp'] ?? '';
    $response = ['success' => false, 'error' => ''];

    if ($email) {
        // Check if email exists in database
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $response['error'] = 'No account found with this email address';
        } else {
            // Generate OTP
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expires = time() + (10 * 60); // 10 minutes from now

            // Store in session
            $_SESSION['reset_data'] = [
                'email' => $email,
                'otp' => $otp,
                'expires' => $expires
            ];

            $response = [
                'success' => true,
                'otp' => $otp // For testing, remove in production
            ];
        }
        $stmt->close();
    } else {
        $response['error'] = 'Invalid email address';
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset</title>
    <script src="https://cdn.jsdelivr.net/npm/emailjs-com@3/dist/email.min.js"></script>
    <style>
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
        h3 {
            margin-top: 0;
            color: #333;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        input[type="email"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
        }
        input[type="email"]:focus {
            outline: none;
            border-color: #5b7fff;
            box-shadow: 0 0 0 2px rgba(91, 127, 255, 0.2);
        }
        button, .button {
            background-color: #5b7fff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            width: 100%;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin: 5px 0;
            box-sizing: border-box;
        }
        button:hover, .button:hover {
            background-color: #4a67db;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .otp-display {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 6px;
            margin: 15px 0;
            font-family: monospace;
            font-size: 18px;
            word-break: break-all;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #5b7fff;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        #otpSection {
            display: none;
        }
    </style>
</head>
<body>
<div class="container">
    <h3>Reset Your Password</h3>
    <div id="errorMessage" class="message error" style="display: none;"></div>

    <form id="resetForm">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                required
            >
        </div>
        <button type="submit" id="submitBtn">Send Verification Code</button>
    </form>

    <div id="otpSection">
        <div class="message success">
            We've sent a verification code to your email. Please check your inbox.
        </div>
        <a href="verify_otp.php" class="button">Proceed to Verify OTP</a>
    </div>

    <a href="login.php" class="back-link">Back to Login</a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('resetForm');
        const emailInput = document.getElementById('email');
        const submitBtn = document.getElementById('submitBtn');
        const otpSection = document.getElementById('otpSection');
        const otpDisplay = document.getElementById('otpDisplay');
        const errorMessage = document.getElementById('errorMessage');

        // Initialize EmailJS with your public key
        emailjs.init("uPAaZaPgRMm3c5amk");

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = emailInput.value.trim();

            if (!email) {
                showError('Please enter your email address');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
            errorMessage.style.display = 'none';

            try {
                // First, save the OTP on the server
                const response = await fetch('requst_otp.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `email=${encodeURIComponent(email)}`
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();

                if (data.success) {
                    // Now send the email with the OTP from the server
                    await emailjs.send("service_joeltjp", "template_zimypjp", {
                        to_email: email,
                        code: data.otp,
                        time: new Date().toLocaleString(),
                    });

                    // Show success message and proceed button
                    otpSection.style.display = 'block';
                    form.style.display = 'none';
                } else {
                    throw new Error(data.error || 'Failed to generate OTP');
                }
            } catch (error) {
                console.error('Error:', error);
                showError(error.message || 'Error sending verification code. Please try again.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Verification Code';
            }
        });

        function showError(message) {
            errorMessage.textContent = message;
            errorMessage.style.display = 'block';
        }
    });
</script>
</body>
</html>