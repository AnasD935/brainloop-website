<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Get all users from the database
 */
function getAllUsers($conn) {
    $users = [];
    try {
        // Check connection
        if (!$conn || $conn->connect_error) {
            error_log("Database connection failed: " . ($conn ? $conn->connect_error : "No connection"));
            return $users;
        }

        // Check if users table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
        if ($tableCheck->num_rows === 0) {
            error_log("Users table does not exist");
            return $users;
        }

        // Get all users
        $sql = "SELECT * FROM users";
        error_log("Executing query: " . $sql);

        $result = $conn->query($sql);

        if ($result === false) {
            error_log("Query failed: " . $conn->error);
            return $users;
        }

        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            error_log("Found " . count($users) . " users in the database");
        } else {
            error_log("No users found in the database");
        }
    } catch (Exception $e) {
        error_log("Error in getAllUsers: " . $e->getMessage());
    }
    return $users;
}


function getTotalUsers($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int)$row['count'];
    }
    return 0;
}

// Get total courses count
function getTotalCourses($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM courses");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int)$row['count'];
    }
    return 0;
}

// Get total payment amount by summing all payments
function getTotalPayment($conn) {
    $total = 0;
    try {
        // Check connection
        if (!$conn || $conn->connect_error) {
            error_log("Database connection failed: " . ($conn ? $conn->connect_error : "No connection"));
            return $total;
        }

        // Direct SUM query
        $sql = "SELECT SUM(CAST(amount AS DECIMAL(10,2))) as total FROM payment";
        $result = $conn->query($sql);

        if ($result === false) {
            error_log("SUM query failed: " . $conn->error);

            // Fallback: Get all records and sum manually
            $sql = "SELECT amount FROM payment";
            $result = $conn->query($sql);

            if ($result === false) {
                error_log("Fallback query failed: " . $conn->error);
                return $total;
            }

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    if (isset($row['amount']) && is_numeric($row['amount'])) {
                        $total += (float)$row['amount'];
                    }
                }
            }
        } else {
            $row = $result->fetch_assoc();
            $total = (float)($row['total'] ?? 0);
        }
    } catch (Exception $e) {
        error_log("Error in getTotalPayment: " . $e->getMessage());
    }
    return $total;
}

// Get all subscribed users with their details
function getSubscribedUsers($conn) {
    $subscribedUsers = [];
    try {

        $sql = "SELECT u.id, u.name as username, u.email, u.is_subscriber, u.progress, u.role, u.has_certificate 
                FROM users u 
                WHERE u.is_subscriber = 1 
                ORDER BY u.name ASC";

        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $subscribedUsers[] = [
                    'id' => $row['id'],
                    'username' => $row['username'] ?? 'Unknown User',
                    'email' => $row['email'] ?? '',
                    'is_subscriber' => $row['is_subscriber'] ?? 0,
                    'progress' => $row['progress'] ?? 0,
                    'role' => $row['role'] ?? 'user',
                    'has_certificate' => $row['has_certificate'] ?? 0
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error in getSubscribedUsers: " . $e->getMessage());
    }
    return $subscribedUsers;
}
// Get all payments with user information
function getAllPayments($conn) {
    $payments = [];
    try {
        // Get payment records with user information
        $sql = "SELECT p.*, u.name as user_name, u.email 
                FROM payment p 
                LEFT JOIN users u ON p.user_id = u.id 
                ORDER BY p.id_payment DESC";

        $result = $conn->query($sql);

        if ($result === false) {
            error_log("Payment query failed: " . $conn->error);
            return $payments;
        }

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $payments[] = [
                    'id_payment' => $row['id_payment'],
                    'user_id' => $row['user_id'],
                    'user_name' => $row['user_name'] ?? 'Unknown User',
                    'email' => $row['email'] ?? '',
                    'amount' => $row['amount'],
                    'duration_months' => $row['duration_months']
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error in getAllPayments: " . $e->getMessage());
    }
    return $payments;
}

// Get total quizzes count
function getTotalQuizzes($conn) {
    // Check if quizzes table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'quizzes'");
    if ($tableCheck->num_rows === 0) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM quizzes");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int)$row['count'];
    }
    return 0;
}

// Add new user
function addUser($conn, $name, $email, $password, $role = 'user', $isSubscriber = 0) {
    try {
        // Validate input
        if (empty($name) || empty($email) || empty($password)) {
            throw new Exception("All fields are required");
        }

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            throw new Exception("Email already exists");
        }

        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_subscriber) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $name, $email, $hashedPassword, $role, $isSubscriber);

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'User added successfully',
                'userId' => $conn->insert_id
            ];
        } else {
            throw new Exception("Failed to add user: " . $conn->error);
        }
    } catch (Exception $e) {
        error_log("Error in addUser: " . $e->getMessage());
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

// Delete user

function deleteUser($conn, $userId) {
    $sql = "DELETE FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    return $stmt->execute();
}

/**
 * Get all promo codes
 */
function getAllPromoCodes($conn) {
    $promoCodes = [];
    try {
        $sql = "SELECT * FROM promo_codes ORDER BY created_at DESC";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $promoCodes[] = $row;
            }
        }
    } catch (Exception $e) {
        error_log("Error in getAllPromoCodes: " . $e->getMessage());
    }
    return $promoCodes;
}

/**
 * Add new promo code
 */
function addPromoCode($conn, $code, $discount, $discountType, $userLimit, $durationDays, $expiresAt, $isActive = true) {
    try {
        // Convert empty or invalid dates to NULL
        $expiresAtValue = (!empty($expiresAt) && $expiresAt !== '0000-00-00 00:00:00') ? $expiresAt : null;
        
        $sql = "INSERT INTO promo_codes (code, discount, discount_type, user_limit, duration_days, expires_at, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        // Change 's' to 's' for string but handle NULL properly
        $stmt->bind_param("sdsiiii", $code, $discount, $discountType, $userLimit, $durationDays, $expiresAtValue, $isActive);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error in addPromoCode: " . $e->getMessage() . " - Expires At: " . $expiresAt);
        return false;
    }
}

/**
 * Update promo code
 */
function updatePromoCode($conn, $id, $code, $discount, $discountType, $userLimit, $durationDays, $expiresAt, $isActive) {
    try {
        // Convert empty or invalid dates to NULL
        $expiresAtValue = (!empty($expiresAt) && $expiresAt !== '0000-00-00 00:00:00') ? $expiresAt : null;
        
        $sql = "UPDATE promo_codes 
                SET code = ?, discount = ?, discount_type = ?, user_limit = ?, 
                    duration_days = ?, expires_at = ?, is_active = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        // Change 's' to 's' for string but handle NULL properly
        $stmt->bind_param("sdsiiiii", $code, $discount, $discountType, $userLimit, $durationDays, $expiresAtValue, $isActive, $id);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error in updatePromoCode: " . $e->getMessage() . " - Expires At: " . $expiresAt);
        return false;
    }
}

/**
 * Delete promo code
 */
function deletePromoCode($conn, $id) {
    try {
        $sql = "DELETE FROM promo_codes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error in deletePromoCode: " . $e->getMessage());
        return false;
    }
}
