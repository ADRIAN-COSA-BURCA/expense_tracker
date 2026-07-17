<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'classes/Transaction.php';
require_once 'classes/Category.php';
require_once 'classes/CSRF.php';

$database = new Database();
$db = $database->getConnection();

$transaction = new Transaction($db);
$category = new Category($db);

$user_id = $_SESSION['user_id'];

// Determine transaction type from URL parameter
$transaction_type = isset($_GET['type']) && $_GET['type'] == 'income' ? 'income' : 'expense';

// Get categories based on type
if ($transaction_type == 'income') {
    $categories = $category->getIncomeCategories($user_id);
} else {
    $categories = $category->getExpenseCategories($user_id);
}

// Get payment methods
$query = "SELECT * FROM payment_methods WHERE user_id IS NULL OR user_id = :user_id ORDER BY method_name ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = array();
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection - Verify token first
    CSRF::verify();
    
    $amount = trim($_POST['amount']);
    $category_id = $_POST['category_id'];
    $payment_method_id = $_POST['payment_method_id'];
    $transaction_date = $_POST['transaction_date'];
    $description = trim($_POST['description']);
    $notes = trim($_POST['notes']);
    $tags = trim($_POST['tags']);
    
    // Enhanced Validation
    if (empty($amount)) {
        $errors[] = "Amount is required";
    } elseif (!is_numeric($amount)) {
        $errors[] = "Amount must be a valid number";
    } elseif ($amount <= 0) {
        $errors[] = "Amount must be greater than zero";
    } elseif ($amount > 999999.99) {
        $errors[] = "Amount cannot exceed £999,999.99";
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $amount)) {
        $errors[] = "Amount can only have up to 2 decimal places";
    }
    
    if (empty($category_id)) {
        $errors[] = "Category is required";
    } elseif (!is_numeric($category_id) || $category_id <= 0) {
        $errors[] = "Invalid category selected";
    } else {
        // Verify category belongs to user and matches transaction type
        $verify_query = "SELECT category_id FROM categories 
                        WHERE category_id = :category_id 
                        AND (user_id = :user_id OR user_id IS NULL)
                        AND category_type = :transaction_type
                        AND is_active = 1";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':category_id', $category_id);
        $verify_stmt->bindParam(':user_id', $user_id);
        $verify_stmt->bindParam(':transaction_type', $transaction_type);
        $verify_stmt->execute();
        
        if ($verify_stmt->rowCount() == 0) {
            $errors[] = "Invalid category selected or category does not match transaction type";
        }
    }
    
    if (empty($payment_method_id)) {
        $errors[] = "Payment method is required";
    } elseif (!is_numeric($payment_method_id) || $payment_method_id <= 0) {
        $errors[] = "Invalid payment method selected";
    } else {
        // Verify payment method exists and belongs to user
        $verify_pm_query = "SELECT payment_method_id FROM payment_methods 
                           WHERE payment_method_id = :payment_method_id 
                           AND (user_id = :user_id OR user_id IS NULL)";
        $verify_pm_stmt = $db->prepare($verify_pm_query);
        $verify_pm_stmt->bindParam(':payment_method_id', $payment_method_id);
        $verify_pm_stmt->bindParam(':user_id', $user_id);
        $verify_pm_stmt->execute();
        
        if ($verify_pm_stmt->rowCount() == 0) {
            $errors[] = "Invalid payment method selected";
        }
    }
    
    if (empty($transaction_date)) {
        $errors[] = "Transaction date is required";
    } else {
        // Validate date format
        $date_obj = DateTime::createFromFormat('Y-m-d', $transaction_date);
        if (!$date_obj || $date_obj->format('Y-m-d') !== $transaction_date) {
            $errors[] = "Invalid date format";
        } else {
            // Check if date is not too far in the past (e.g., not before 1900)
            if ($date_obj < new DateTime('1900-01-01')) {
                $errors[] = "Transaction date cannot be before January 1, 1900";
            }
            // Check if date is not in the future (allow today)
            if ($date_obj > new DateTime('tomorrow')) {
                $errors[] = "Transaction date cannot be in the future";
            }
        }
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    } elseif (strlen($description) < 3) {
        $errors[] = "Description must be at least 3 characters";
    } elseif (strlen($description) > 255) {
        $errors[] = "Description must not exceed 255 characters";
    } elseif (!preg_match('/^[a-zA-Z0-9\s\-\.,!?()\']+$/', $description)) {
        $errors[] = "Description contains invalid characters";
    }
    
    // Validate notes (optional)
    if (!empty($notes)) {
        if (strlen($notes) > 1000) {
            $errors[] = "Notes must not exceed 1000 characters";
        }
    }
    
    // Validate tags (optional)
    if (!empty($tags)) {
        if (strlen($tags) > 255) {
            $errors[] = "Tags must not exceed 255 characters";
        } elseif (!preg_match('/^[a-zA-Z0-9\s,\-]+$/', $tags)) {
            $errors[] = "Tags can only contain letters, numbers, spaces, commas, and hyphens";
        }
    }
    
    // If no errors, add transaction
    if (empty($errors)) {
        $result = $transaction->create(
            $user_id,
            $category_id,
            $payment_method_id,
            $amount,
            $transaction_type,
            $transaction_date,
            $description,
            !empty($notes) ? $notes : null,
            !empty($tags) ? $tags : null
        );
        
        if ($result['success']) {
            $success = ucfirst($transaction_type) . " added successfully!";
            
            // Log transaction creation
            logTransactionActivity($user_id, $_SESSION['email'], 'CREATE_TRANSACTION', 
                                  $transaction_type, $amount, $description);
            
            // Redirect to transactions page after 2 seconds
            header("refresh:2;url=transactions.php");
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Function to log transaction activity
function logTransactionActivity($user_id, $email, $action, $transaction_type, $amount, $description) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | Type: $transaction_type | Amount: £$amount | Description: $description | IP: $ip_address\n";
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Add <?php echo ucfirst($transaction_type); ?> - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1><?php echo $transaction_type == 'income' ? '➕' : '➖'; ?> Add <?php echo ucfirst($transaction_type); ?></h1>
            <p class="subtitle">Record a new <?php echo $transaction_type; ?> transaction</p>
        </div>
        
        <div class="content-box">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p><?php echo $success; ?></p>
                    <p>Redirecting to transactions page...</p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="form-horizontal" id="transactionForm">
                <?php echo CSRF::tokenField(); ?>
                
                <div class="form-group">
                    <label for="amount">Amount (£) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" max="999999.99"
                           value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>" 
                           required autofocus>
                    <small>Enter the amount in pounds (e.g., 50.00). Maximum: £999,999.99</small>
                </div>
                
                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>"
                                    <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Choose the category that best describes this <?php echo $transaction_type; ?></small>
                </div>
                
                <div class="form-group">
                    <label for="payment_method_id">Payment Method *</label>
                    <select id="payment_method_id" name="payment_method_id" required>
                        <option value="">-- Select Payment Method --</option>
                        <?php foreach ($payment_methods as $pm): ?>
                            <option value="<?php echo $pm['payment_method_id']; ?>"
                                    <?php echo (isset($_POST['payment_method_id']) && $_POST['payment_method_id'] == $pm['payment_method_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pm['method_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>How was this transaction paid?</small>
                </div>
                
                <div class="form-group">
                    <label for="transaction_date">Transaction Date *</label>
                    <input type="date" id="transaction_date" name="transaction_date" 
                           min="1900-01-01" max="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo isset($_POST['transaction_date']) ? htmlspecialchars($_POST['transaction_date']) : date('Y-m-d'); ?>" 
                           required>
                    <small>Date cannot be in the future</small>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <input type="text" id="description" name="description" 
                           placeholder="e.g., Grocery Shopping, Monthly Salary" 
                           minlength="3" maxlength="255"
                           value="<?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?>" 
                           required>
                    <small>Brief description of the transaction (3-255 characters)</small>
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000"
                              placeholder="Additional details about this transaction..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                    <small>Optional additional details (max 1000 characters)</small>
                </div>
                
                <div class="form-group">
                    <label for="tags">Tags (Optional)</label>
                    <input type="text" id="tags" name="tags" maxlength="255"
                           placeholder="e.g., urgent, recurring, business" 
                           value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>">
                    <small>Separate multiple tags with commas (max 255 characters)</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn <?php echo $transaction_type == 'income' ? 'btn-success' : 'btn-danger'; ?>">
                        💾 Save <?php echo ucfirst($transaction_type); ?>
                    </button>
                    <a href="transactions.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
