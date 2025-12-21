<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();

session_start();

// Set content type header
header('Content-Type: application/json');

// Include database connection
require "../signUp/db.php";

function sendJsonResponse($data) {
    ob_clean(); // Clear any previous output
    echo json_encode($data);
    exit();
}

try {
    // Log initial request data
    error_log("=== New Promo Code Request ===");
    error_log("POST data: " . print_r($_POST, true));
    error_log("SESSION data: " . print_r($_SESSION, true));

    // Check if it's a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        sendJsonResponse(['success' => false, 'message' => 'Method not allowed']);
    }

    // Get and sanitize input
    $promoCode = trim($_POST['promoCode'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $userId = $_SESSION['user_id'] ?? null;

    // Validate input
    if (empty($promoCode)) {
        error_log("Error: Empty promo code");
        sendJsonResponse(['success' => false, 'message' => 'Promo code is required']);
    }

    if (!$userId) {
        error_log("Error: User not logged in");
        sendJsonResponse(['success' => false, 'message' => 'Please log in to use promo codes']);
    }

    // Check database connection
    if ($conn->connect_error) {
        error_log("Database connection failed: " . $conn->connect_error);
        sendJsonResponse(['success' => false, 'message' => 'Database connection error']);
    }

    // Initialize database tables
    initializeDatabase($conn);

    // Get promo code details
    $stmt = $conn->prepare("
        SELECT id, code, discount, discount_type, user_limit, 
               duration_days, expires_at, is_active
        FROM promo_codes 
        WHERE code = ? AND (expires_at IS NULL OR expires_at > NOW()) 
        AND is_active = 1
    ");

    if ($stmt === false) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $promoCode);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        // Debug: Check if code exists but is inactive/expired
        $checkCode = $conn->prepare("SELECT code, is_active, expires_at FROM promo_codes WHERE code = ?");
        $checkCode->bind_param("s", $promoCode);
        if ($checkCode->execute()) {
            $codeStatus = $checkCode->get_result()->fetch_assoc();
            if ($codeStatus) {
                error_log("Code found but not valid. Status: " . print_r($codeStatus, true));
            }
        }
        $checkCode->close();
        sendJsonResponse(['success' => false, 'message' => 'Invalid or expired promo code: ' . $promoCode]);
    }

    $promo = $result->fetch_assoc();
    $promoId = $promo['id'];
    $stmt->close();

    // Check user's usage
    $usageStmt = $conn->prepare("
        SELECT times_used 
        FROM user_promo_usage 
        WHERE user_id = ? AND promo_code_id = ?
    ");

    if ($usageStmt === false) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $usageStmt->bind_param("ii", $userId, $promoId);
    if (!$usageStmt->execute()) {
        throw new Exception("Execute failed: " . $usageStmt->error);
    }

    $usageResult = $usageStmt->get_result();
    $usageData = $usageResult->fetch_assoc();
    $timesUsed = $usageData['times_used'] ?? 0;

    if ($timesUsed >= $promo['user_limit']) {
        sendJsonResponse(['success' => false, 'message' => 'You have reached the maximum usage limit for this promo code']);
    }

    // Calculate discount based on total amount
    $discount = 0;
    if ($promo['discount_type'] === 'percentage') {
        // Apply percentage discount to the total amount
        $discount = ($amount * $promo['discount']) / 100;
    } else {
        // Apply fixed discount, but not more than the total amount
        $discount = min($promo['discount'], $amount);
    }
    
    // Calculate final amount after discount
    $finalAmount = max(0, $amount - $discount);
    
    // Ensure discount doesn't exceed total amount
    $discount = min($discount, $amount);

    // Update or insert usage record
    if (isset($usageData)) {
        $updateStmt = $conn->prepare("
            UPDATE user_promo_usage 
            SET times_used = times_used + 1, 
                last_used_at = NOW()
            WHERE user_id = ? AND promo_code_id = ?
        ");
    } else {
        $updateStmt = $conn->prepare("
            INSERT INTO user_promo_usage (user_id, promo_code_id, times_used)
            VALUES (?, ?, 1)
        ");
    }

    if ($updateStmt) {
        $updateStmt->bind_param("ii", $userId, $promoId);
        if (!$updateStmt->execute()) {
            error_log("Failed to update usage: " . $updateStmt->error);
        }
        $updateStmt->close();
    }

    // Return success response
    sendJsonResponse([
        'success' => true,
        'message' => 'Promo code applied successfully',
        'originalAmount' => $amount,
        'discount' => $discount,
        'finalAmount' => $finalAmount,
        'promoDetails' => [
            'code' => $promo['code'],
            'type' => $promo['discount_type'],
            'discountValue' => $promo['discount'],
            'remainingUses' => max(0, $promo['user_limit'] - ($timesUsed + 1))
        ]
    ]);

} catch (Exception $e) {
    error_log("Error in promo code validation: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'An error occurred while processing your request',
        'error' => $e->getMessage()
    ]);
} finally {
    // Close connections
    if (isset($stmt)) $stmt->close();
    if (isset($usageStmt)) $usageStmt->close();
    if (isset($checkCode)) $checkCode->close();
    if (isset($updateStmt)) $updateStmt->close();
    if (isset($conn)) $conn->close();
    ob_end_flush();
}

function initializeDatabase($conn) {
    // Create promo_codes table if not exists
    $createPromoCodesTable = "CREATE TABLE IF NOT EXISTS promo_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) NOT NULL UNIQUE,
        discount DECIMAL(10,2) NOT NULL,
        discount_type ENUM('percentage', 'fixed') NOT NULL,
        user_limit INT DEFAULT 1,
        duration_days INT DEFAULT 30,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NULL,
        is_active BOOLEAN DEFAULT TRUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($createPromoCodesTable)) {
        throw new Exception("Failed to create promo_codes table: " . $conn->error);
    }

    // Create user_promo_usage table if not exists
    $createUsageTable = "CREATE TABLE IF NOT EXISTS user_promo_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        promo_code_id INT NOT NULL,
        times_used INT DEFAULT 0,
        first_used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_used_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE CASCADE,
        UNIQUE KEY user_promo (user_id, promo_code_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($createUsageTable)) {
        throw new Exception("Failed to create user_promo_usage table: " . $conn->error);
    }

    // Delete existing promo codes to avoid duplicates
    $conn->query("DELETE FROM promo_codes WHERE code IN ('WELCOME10', 'SAVE20', 'HALFOFF', 'FLAT10')");
    
    // Insert sample promo codes with updated expiration
    $sampleCodes = [
        ['WELCOME10', 10, 'percentage', 100, 30],
        ['SAVE20', 20, 'percentage', 50, 30],
        ['HALFOFF', 50, 'percentage', 100, 30], // 50% off, 100 uses, 30 days
        ['FLAT10', 10, 'fixed', 20, 30]
    ];

    // Update the table structure if needed
    $conn->query("ALTER TABLE promo_codes MODIFY COLUMN expires_at DATETIME DEFAULT NULL");

    // First, ensure the promo codes are inserted
    $stmt = $conn->prepare("INSERT IGNORE INTO promo_codes 
        (code, discount, discount_type, user_limit, duration_days, expires_at) 
        VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))");

    if ($stmt === false) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Insert each promo code with proper expiration
    foreach ($sampleCodes as $code) {
        $code[] = $code[4]; // Add duration_days again for the expires_at calculation
        if (!$stmt->bind_param("sdsiii", ...$code)) {
            error_log("Bind failed for code {$code[0]}: " . $stmt->error);
            continue;
        }
        if (!$stmt->execute()) {
            error_log("Failed to insert promo code {$code[0]}: " . $stmt->error);
        } else {
            error_log("Successfully inserted promo code: {$code[0]}");
        }
    }
    $stmt->close();
}