<?php
session_start();

// Include database and functions
require_once 'db.php';
require_once 'admin_functions.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /web-fall-project/signUp/wellcome.php");
    exit();
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete' && isset($_POST['user_id'])) {
        $userId = (int)$_POST['user_id'];
        if (deleteUser($conn, $userId)) {
            $message = "User deleted successfully";
        } else {
            $error = "Error deleting user";
        }
    }
    // Handle promo code actions
    elseif (isset($_POST['action']) && strpos($_POST['action'], 'promo') !== false) {
        $action = $_POST['action'];

        if ($action === 'add_promo' || $action === 'update_promo') {
            $code = trim($_POST['code']);
            $discount = (float)$_POST['discount'];
            $discountType = $_POST['discount_type'];
            $userLimit = !empty($_POST['user_limit']) ? (int)$_POST['user_limit'] : 0;
            $durationDays = (int)$_POST['duration_days'];
            $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($action === 'add_promo') {
                if (addPromoCode($conn, $code, $discount, $discountType, $userLimit, $durationDays, $expiresAt, $isActive)) {
                    $message = "Promo code added successfully";
                } else {
                    $error = "Error adding promo code";
                }
            } else {
                $id = (int)$_POST['promo_id'];
                if (updatePromoCode($conn, $id, $code, $discount, $discountType, $userLimit, $durationDays, $expiresAt, $isActive)) {
                    $message = "Promo code updated successfully";
                } else {
                    $error = "Error updating promo code";
                }
            }

            // Redirect to prevent form resubmission
            header("Location: admin.php#promo-codes");
            exit();
        }
        elseif ($action === 'delete_promo' && isset($_POST['promo_id'])) {
            $id = (int)$_POST['promo_id'];
            if (deletePromoCode($conn, $id)) {
                $message = "Promo code deleted successfully";
            } else {
                $error = "Error deleting promo code";
            }
            // Redirect to prevent form resubmission
            header("Location: admin.php#promo-codes");
            exit();
        }
    }
}

// Get all data
$users = getAllUsers($conn);
$totalUsers = getTotalUsers($conn);
$totalCourses = getTotalCourses($conn);
$totalPayment = getTotalPayment($conn);
$payments = getAllPayments($conn);
$subscribedUsers = getSubscribedUsers($conn);

// Get all promo codes
$promoCodes = [];
try {
    $promoCodes = getAllPromoCodes($conn);
} catch (Exception $e) {
    error_log("Error getting promo codes: " . $e->getMessage());
}

// Get all quizzes with course information
$quizzes = []; // Initialize as empty array
$quizzesQuery = "
    SELECT q.*, c.title as course_title, 
           COUNT(qu.id) as question_count
    FROM quizzes q
    LEFT JOIN courses c ON q.course_id = c.id
    LEFT JOIN questions qu ON q.id = qu.quiz_id
    GROUP BY q.id
";
try {
    $quizzesResult = $conn->query($quizzesQuery);
    if ($quizzesResult && $quizzesResult->num_rows > 0) {
        while ($row = $quizzesResult->fetch_assoc()) {

            $quizzes[] = $row;
        }
    }
} catch (Exception $e) {
}

// Handle quiz deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_quiz' && isset($_POST['quiz_id'])) {
    $quizId = (int)$_POST['quiz_id'];
    try {
        // Start transaction
        $conn->begin_transaction();

        // Delete related records first (due to foreign key constraints)
        $conn->query("DELETE FROM question_skills WHERE question_id IN (SELECT id FROM questions WHERE quiz_id = $quizId)");
        $conn->query("DELETE FROM answers WHERE question_id IN (SELECT id FROM questions WHERE quiz_id = $quizId)");
        $conn->query("DELETE FROM questions WHERE quiz_id = $quizId");
        $conn->query("DELETE FROM quizzes WHERE id = $quizId");

        $conn->commit();
        $quizMessage = "Quiz deleted successfully";

        // Refresh the quiz list
        header("Location: admin.php#quizzes");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $quizError = "Error deleting quiz: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        window.jsPDF = window.jspdf.jsPDF;
    </script>
    <style>
        .sidebar { min-height: 100vh; background: #343a40; color: white; }
        .sidebar a { color: rgba(255,255,255,.8); text-decoration: none; padding: 10px 15px; display: block; }
        .sidebar a:hover { color: white; background: #495057; }
        .card { margin-bottom: 20px; border: none; box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15); }
        .card-header { font-weight: 600; background-color: #f8f9fc; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 px-0 sidebar">
            <div class="p-3"><h4>Admin Panel</h4></div>
            <div class="mt-3">
                <a href="#"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
                <a href="#users" class="active"><i class="bi bi-people me-2"></i> Users</a>
                <a href="#quizzes"><i class="bi bi-question-square me-2"></i> Quiz Management</a>
                <a href="#certificates"><i class="bi bi-award me-2"></i> Generate Certificates</a>
                <a href="#courses"><i class="bi bi-journal-bookmark me-2"></i> Courses</a>
                <a href="#settings"><i class="bi bi-gear me-2"></i> Settings</a>
                <a href="logout.php" class="mt-5 text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 p-4">
            <h2 class="mb-4">Dashboard</h2>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-4">
                    <div class="card bg-primary text-white h-100">
                        <div class="card-body">
                            <h6 class="card-title">Total Users</h6>
                            <h2 class="mb-0"><?php echo $totalUsers; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card bg-success text-white h-100">
                        <div class="card-body">
                            <h6 class="card-title">Total Courses</h6>
                            <h2 class="mb-0"><?php echo $totalCourses; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card bg-info text-white h-100">
                        <div class="card-body">
                            <h6 class="card-title">Total Payments</h6>
                            <h2 class="mb-0">$<?php echo number_format($totalPayment, 2); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">

            </div>

            <!-- Subscribed Users -->

            <!-- Users Table -->
            <div class="card mt-4" id="users">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="bi bi-people-fill me-2"></i>All Users
                    </h5>
                    <a href="add_user.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Add New User
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($message)): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Subscribed</th><th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                                <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $user['is_subscriber'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?>
                                        </td>
                                        <td>
                                            <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4">No users found</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quiz Management Section -->
            <!-- Payment History -->
            <div class="card mt-4" id="payments">
                <div class="card-header">
                    <h5 class="mb-0">Payment History</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($payments)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Amount</th>
                                        <th>Duration (Months)</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($payment['id_payment']); ?></td>
                                            <td><?php echo htmlspecialchars($payment['user_name'] ?? 'Unknown User'); ?></td>
                                            <td>$<?php echo number_format($payment['amount'] ?? 0, 2); ?></td>
                                            <td><?php echo htmlspecialchars($payment['duration_months'] ?? 'N/A'); ?></td>
                                            <td><?php echo !empty($payment['payment_date']) ? date('Y-m-d', strtotime($payment['payment_date'])) : 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="text-end fw-bold">Total:</td>
                                        <td colspan="3" class="fw-bold">$<?php echo number_format($totalPayment, 2); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">No payment records found.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quizzes Section -->
            <div class="card mt-4" id="quizzes">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Quiz Management</h5>
                    <a href="add_quiz.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add New Quiz</a>
                </div>
                <div class="card-body">
                    <?php if (isset($quizMessage)): ?>
                        <div class="alert alert-success"><?php echo $quizMessage; ?></div>
                    <?php endif; ?>
                    <?php if (isset($quizError)): ?>
                        <div class="alert alert-danger"><?php echo $quizError; ?></div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover">

                            <tbody>
                                <?php if (count($quizzes) > 0): ?>
                                    <?php foreach ($quizzes as $quiz): ?>
                                        <tr>
                                            <td><?php echo $quiz['id']; ?></td>
                                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                            <td><?php echo htmlspecialchars($quiz['course_title'] ?? 'N/A'); ?></td>
                                            <td><?php echo $quiz['question_count']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($quiz['created_at'])); ?></td>

                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>

                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Certificate Generation Section -->
            <div class="card mt-4" id="certificates">
                <div class="card-header"><h5 class="mb-0">Generate Certificate</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="studentName" class="form-label">Student Name</label>
                                <input type="text" class="form-control" id="studentName" placeholder="Enter student name">
                            </div>
                            <button id="generateBtn" class="btn btn-primary"><i class="bi bi-file-earmark-pdf"></i> Generate Certificate</button>
                            <div id="certificateStatus" class="mt-3"></div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Promo Codes Section -->
            <div class="card mt-4" id="promo-codes">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="bi bi-tag me-2"></i>Promo Codes
                    </h5>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPromoCodeModal">
                        <i class="bi bi-plus-lg"></i> Add Promo Code
                    </button>
                </div>
                <div class="card-body">
                    <?php if (!empty($promoCodes)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Discount</th>
                                        <th>Type</th>
                                        <th>Uses</th>
                                        <th>Expires</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($promoCodes as $promo): ?>
                                        <tr>
                                            <td><code><?php echo htmlspecialchars($promo['code']); ?></code></td>
                                            <td><?php echo $promo['discount'] . ($promo['discount_type'] === 'percentage' ? '%' : ' $'); ?></td>
                                            <td><?php echo ucfirst($promo['discount_type']); ?></td>
                                            <td><?php echo (isset($promo['use_count']) ? $promo['use_count'] : '0') . ($promo['user_limit'] ? ' / ' . $promo['user_limit'] : ''); ?></td>
                                            <td>
                                                <?php
                                                if (empty($promo['expires_at']) || $promo['expires_at'] === '0000-00-00 00:00:00') {
                                                    echo 'No Expiry';
                                                } else {
                                                    $expiryDate = strtotime($promo['expires_at']);
                                                    if ($expiryDate === false) {
                                                        echo 'Invalid Date';
                                                    } else {
                                                        echo date('M d, Y', $expiryDate);
                                                        if ($expiryDate < time()) {
                                                            echo ' <span class="text-danger">(Expired)</span>';
                                                        }
                                                    }
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $promo['is_active'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $promo['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary edit-promo"
                                                        data-id="<?php echo $promo['id']; ?>"
                                                        data-code="<?php echo htmlspecialchars($promo['code']); ?>"
                                                        data-discount="<?php echo $promo['discount']; ?>"
                                                        data-discount-type="<?php echo $promo['discount_type']; ?>"
                                                        data-user-limit="<?php echo $promo['user_limit']; ?>"
                                                        data-duration-days="<?php echo $promo['duration_days']; ?>"
                                                        data-expires-at="<?php echo date('Y-m-d\TH:i', strtotime($promo['expires_at'])); ?>"
                                                        data-is-active="<?php echo $promo['is_active']; ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger delete-promo" data-id="<?php echo $promo['id']; ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">No promo codes found.</div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- End Promo Codes Section -->
        </div>
    </div>
</div>

<!-- Add/Edit Promo Code Modal -->
<div class="modal fade" id="promoCodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="promoCodeForm" method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="promoCodeModalTitle">Add Promo Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="promoAction" value="add_promo">
                    <input type="hidden" name="promo_id" id="promoId">

                    <div class="mb-3">
                        <label for="code" class="form-label">Promo Code</label>
                        <input type="text" class="form-control" id="code" name="code" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="discount" class="form-label">Discount Value</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="discount" name="discount" step="0.01" min="0.01" required>
                                    <span class="input-group-text" id="discountTypeLabel">%</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="discount_type" class="form-label">Discount Type</label>
                                <select class="form-select" id="discount_type" name="discount_type" required>
                                    <option value="percentage">Percentage</option>
                                    <option value="fixed">Fixed Amount</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="user_limit" class="form-label">Usage Limit (0 for unlimited)</label>
                                <input type="number" class="form-control" id="user_limit" name="user_limit" min="0" value="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="duration_days" class="form-label">Duration (days)</label>
                                <input type="number" class="form-control" id="duration_days" name="duration_days" min="1" value="30" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="expires_at" class="form-label">Expiration Date</label>
                        <input type="datetime-local" class="form-control" id="expires_at" name="expires_at" required>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deletePromoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Promo Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this promo code? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form id="deletePromoForm" method="post">
                    <input type="hidden" name="action" value="delete_promo">
                    <input type="hidden" name="promo_id" id="deletePromoId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Helper: load images as Base64
    function loadImageAsBase64(url) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.onload = function () {
                const reader = new FileReader();
                reader.onloadend = () => resolve(reader.result);
                reader.readAsDataURL(xhr.response);
            };
            xhr.onerror = reject;
            xhr.responseType = "blob";
            xhr.open("GET", url, true);
            xhr.send();
        });
    }

    // Promo Code Functionality
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize date picker with current date + 30 days as default
        const defaultExpiry = new Date();
        defaultExpiry.setDate(defaultExpiry.getDate() + 30);
        document.getElementById('expires_at').value = defaultExpiry.toISOString().slice(0, 16);

        // Handle discount type change
        document.getElementById('discount_type').addEventListener('change', function() {
            const discountTypeLabel = document.getElementById('discountTypeLabel');
            discountTypeLabel.textContent = this.value === 'percentage' ? '%' : ' $';
        });

        // Function to update the discount type label
        function updateDiscountTypeLabel(type) {
            const label = document.getElementById('discountTypeLabel');
            label.textContent = type === 'percentage' ? '%' : '$';
        }

        // Update label when discount type changes
        document.getElementById('discount_type').addEventListener('change', function() {
            updateDiscountTypeLabel(this.value);
        });

        // Handle edit promo code button click
        document.querySelectorAll('.edit-promo').forEach(button => {
            button.addEventListener('click', function() {
                const modal = new bootstrap.Modal(document.getElementById('promoCodeModal'));
                
                // Set form title and action
                document.getElementById('promoCodeModalTitle').textContent = 'Edit Promo Code';
                document.getElementById('promoAction').value = 'update_promo';
                
                // Set form values from data attributes
                document.getElementById('promoId').value = this.dataset.id;
                document.getElementById('code').value = this.dataset.code;
                document.getElementById('discount').value = this.dataset.discount;
                
                // Handle discount type and update label
                const discountType = this.dataset.discounttype || 'percentage';
                document.getElementById('discount_type').value = discountType;
                updateDiscountTypeLabel(discountType);
                
                // Set other fields
                document.getElementById('user_limit').value = this.dataset.userlimit || '0';
                document.getElementById('duration_days').value = this.dataset.durationdays || '30';
                
                // Format the expiration date for datetime-local input
                if (this.dataset.expiresat) {
                    const expiresAt = new Date(this.dataset.expiresat);
                    const timezoneOffset = expiresAt.getTimezoneOffset() * 60000; // Convert minutes to milliseconds
                    const localISOTime = new Date(expiresAt - timezoneOffset).toISOString().slice(0, 16);
                    document.getElementById('expires_at').value = localISOTime;
                }
                
                // Set active status
                document.getElementById('is_active').checked = this.dataset.isactive === '1';

                modal.show();
            });
        });

        // Handle delete promo code button click
        document.querySelectorAll('.delete-promo').forEach(button => {
            button.addEventListener('click', function() {
                const modal = new bootstrap.Modal(document.getElementById('deletePromoModal'));
                document.getElementById('deletePromoId').value = this.dataset.id;
                modal.show();
            });
        });

        // Handle promo code form submission
        const promoCodeForm = document.getElementById('promoCodeForm');
        if (promoCodeForm) {
            promoCodeForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Format the date to MySQL datetime format (YYYY-MM-DD HH:MM:SS)
                const expiresAtInput = document.getElementById('expires_at');
                if (expiresAtInput && expiresAtInput.value) {
                    const date = new Date(expiresAtInput.value);
                    if (isNaN(date.getTime())) {  // Check if date is valid
                        alert('Please enter a valid date and time');
                        return;
                    }
                    // Format as YYYY-MM-DD HH:MM:SS
                    const year = date.getFullYear();
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const day = String(date.getDate()).padStart(2, '0');
                    const hours = String(date.getHours()).padStart(2, '0');
                    const minutes = String(date.getMinutes()).padStart(2, '0');
                    const seconds = '00'; // Set seconds to 00 for consistency
                    const formattedDate = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
                    expiresAtInput.value = formattedDate;
                }

                const formData = new FormData(this);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                        } else {
                            return response.text().then(text => {
                                throw new Error(text || 'Failed to save promo code');
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while saving the promo code: ' + error.message);
                    });
            });
        }
        // Handle delete promo code form submission
        const deletePromoForm = document.getElementById('deletePromoForm');
        if (deletePromoForm) {
            deletePromoForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else {
                        return response.text().then(text => {
                            throw new Error(text || 'Failed to delete promo code');
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the promo code: ' + error.message);
                });
            });
        }

        // Certificate generation
        const button = document.getElementById("generateBtn");
        if (button) {
            button.addEventListener("click", generateCertificate);
        }

        async function generateCertificate() {
            const {jsPDF} = window.jspdf;
            const doc = new jsPDF({orientation: "landscape", unit: "pt", format: "a4"});

            const name = document.getElementById("studentName").value.trim();
            if (!name) {
                alert("Please enter a student name!");
                return;
            }

            // === Load images with absolute paths ===
            const baseUrl = window.location.origin + '/web-fall-project';
            const logo = await loadImageAsBase64(`${baseUrl}/img/logo.png`);
            const presSig = await loadImageAsBase64(`${baseUrl}/img/president.png`);
            const ceoSig = await loadImageAsBase64(`${baseUrl}/img/ceo.png`);

            const pageWidth = doc.internal.pageSize.getWidth();
            const centerX = pageWidth / 2;

            // === Background ===
            doc.setFillColor(14, 16, 26); // deeper black tone
            doc.rect(0, 0, pageWidth, doc.internal.pageSize.getHeight(), "F");

            // === Logo (center top) ===
            const logoWidth = 120;
            const logoHeight = 120;
            const logoX = (pageWidth - logoWidth) / 2;
            const logoY = 60;
            doc.addImage(logo, "PNG", logoX, logoY, logoWidth, logoHeight);

            // === Certificate Title ===
            doc.setFont("helvetica", "bold");
            doc.setFontSize(30);
            doc.setTextColor(255, 255, 255);
            doc.text("Certificate of Completion", centerX, 230, {align: "center"});

            // === Subtitle ===
            doc.setFontSize(22);
            doc.setTextColor(0, 255, 200);
            doc.text("Python Programming Course", centerX, 270, {align: "center"});

            // === Body ===
            doc.setFont("helvetica", "normal");
            doc.setFontSize(18);
            doc.setTextColor(255, 255, 255);
            doc.text("This is to certify that", centerX, 320, {align: "center"});

            doc.setFont("helvetica", "bold");
            doc.setFontSize(26);
            doc.setTextColor(255, 220, 0);
            doc.text(name, centerX, 360, {align: "center"});

            const lineWidth = 250;
            doc.setDrawColor(255, 220, 0);
            doc.setLineWidth(1.5);
            doc.line(centerX - lineWidth / 2, 370, centerX + lineWidth / 2, 370);

            doc.setFont("helvetica", "normal");
            doc.setFontSize(16);
            doc.setTextColor(255, 255, 255);
            doc.text("has successfully completed the Python Programming Course.", centerX, 410, {align: "center"});

            // === Signatures section (bottom area) ===
            const baseY = 480; // position for names

            // President name/title
            doc.setFont("helvetica", "bold");
            doc.setFontSize(14);
            doc.setTextColor(255, 255, 255);
            doc.text("Enab. Mohammed Saeed ", 150, baseY, {align: "center"});
            doc.setFont("helvetica", "italic");
            doc.setFontSize(12);
            doc.setTextColor(180, 180, 180);
            doc.text("President", 150, baseY + 18, {align: "center"});

            // CEO name/title
            doc.setFont("helvetica", "bold");
            doc.setFontSize(14);
            doc.setTextColor(255, 255, 255);
            doc.text("Anas ", pageWidth - 150, baseY, {align: "center"});
            doc.setFont("helvetica", "italic");
            doc.setFontSize(12);
            doc.setTextColor(180, 180, 180);
            doc.text("Chief Executive Officer", pageWidth - 150, baseY + 18, {align: "center"});

            // === Signatures (under names) ===
            const sigWidth = 120;
            const sigHeight = 60;
            const sigY = baseY + 25;

            doc.addImage(presSig, "PNG", 90, sigY, sigWidth, sigHeight);
            doc.addImage(ceoSig, "PNG", pageWidth - 210, sigY, sigWidth, sigHeight);

            // === Gold lines under signatures ===
            doc.setDrawColor(255, 220, 0);
            doc.setLineWidth(0.8);
            doc.line(70, sigY + 65, 230, sigY + 65); // under President
            doc.line(pageWidth - 230, sigY + 65, pageWidth - 70, sigY + 65); // under CEO

            // === Footer date ===
            const date = new Date().toLocaleDateString();
            doc.setFont("helvetica", "italic");
            doc.setFontSize(12);
            doc.setTextColor(180, 180, 180);
            doc.text(`Issued by BrainLoop Academy | Date: ${date}`, centerX, 560, {align: "center"});

            // === Save ===
            doc.save(`${name}_Python_Certificate.pdf`);
        }
    });
</script>
</body>
</html>
}

