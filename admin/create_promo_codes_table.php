<?php
require_once 'db.php';

$sql = "CREATE TABLE IF NOT EXISTS promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount DECIMAL(10,2) NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    user_limit INT DEFAULT NULL,
    duration_days INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    use_count INT DEFAULT 0
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'promo_codes' created successfully or already exists\n";
    
    // Check if the table is empty and add a sample promo code
    $check = $conn->query("SELECT COUNT(*) as count FROM promo_codes");
    $row = $check->fetch_assoc();
    
    if ($row['count'] == 0) {
        $sample_code = "WELCOME10";
        $expiry_date = date('Y-m-d H:i:s', strtotime('+30 days'));
        $insert_sql = "INSERT INTO promo_codes (code, discount, discount_type, user_limit, duration_days, expires_at) 
                      VALUES ('$sample_code', 10.00, 'percentage', 100, 30, '$expiry_date')";
        
        if ($conn->query($insert_sql) === TRUE) {
            echo "Sample promo code added: $sample_code (10% off, expires in 30 days)\n";
        } else {
            echo "Error adding sample promo code: " . $conn->error . "\n";
        }
    }
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

$conn->close();
?>
