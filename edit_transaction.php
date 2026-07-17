<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'classes/Transaction.php';
require_once 'classes/Category.php';

$database = new Database();
$db = $database->getConnection();

$transaction = new Transaction($db);
$category = new Category($db);

$user_id = $_SESSION['user_id'];

// Get transaction ID from URL
if (!isset($_GET['id'])) {
    header("Location: transactions.php");
    exit();
}

$transaction_id = $_GET['id'];

// Get transaction details
$trans_data = $transaction->getById($transaction_id, $user_id);

if (!$trans_data) {
    header("Location: transactions.php");
    exit();
}

// Get categories based on transaction type
if ($trans_data['transaction_type'] == 'income') {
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
    $amount = trim($_POST['amount']);
    $category_id = $_POST['category_id'];
    $payment_method_id = $_POST['payment_method_id'];
    $transaction_date = $_POST['transaction_date'];
    $description = trim($_POST['description']);
    $notes = trim($_POST['notes']);
    $tags = trim($_POST['tags']);
    
    // Validation
    if (empty($amount)) {
        $errors[] = "Amount is required";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $errors[] = "Amount must be a positive number";
    }
    
    if (empty($category_id)) {
        $errors[] = "Category is required";
    }
    
    if (empty($payment_method_id)) {
        $errors[] = "Payment method is required";
    }
    
    if (empty($transaction_date)) {
        $errors[] = "Transaction date is required";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    
    // If no errors, update transaction
    if (empty($errors)) {
        $result = $transaction->update(
            $transaction_id,
            $user_id,
            $category_id,
            $payment_method_id,
            $amount,
            $trans_data['transaction_type'],
            $transaction_date,
            $description,
            !empty($notes) ? $notes : null,
            !empty($tags) ? $tags : null
        );
        
        if ($result['success']) {
            $success = "Transaction updated successfully!";
            header("refresh:2;url=transactions.php");
        } else {
            $errors[] = $result['message'];
        }
    }
} else {
    // Pre-fill form with existing data
    $_POST['amount'] = $trans_data['amount'];
    $_POST['category_id'] = $trans_data['category_id'];
    $_POST['payment_method_id'] = $trans_data['payment_method_id'];
    $_POST['transaction_date'] = $trans_data['transaction_date'];
    $_POST['description'] = $trans_data['description'];
    $_POST['notes'] = $trans_data['notes'];
    $_POST['tags'] = $trans_data['tags'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Edit Transaction - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>✏️ Edit <?php echo ucfirst($trans_data['transaction_type']); ?></h1>
            <p class="subtitle">Update transaction details</p>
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
            
            <form method="POST" action="" class="form-horizontal">
                <div class="form-group">
                    <label for="amount">Amount (£) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" 
                           value="<?php echo htmlspecialchars($_POST['amount']); ?>" 
                           required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>"
                                    <?php echo ($_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_method_id">Payment Method *</label>
                    <select id="payment_method_id" name="payment_method_id" required>
                        <option value="">-- Select Payment Method --</option>
                        <?php foreach ($payment_methods as $pm): ?>
                            <option value="<?php echo $pm['payment_method_id']; ?>"
                                    <?php echo ($_POST['payment_method_id'] == $pm['payment_method_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pm['method_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="transaction_date">Transaction Date *</label>
                    <input type="date" id="transaction_date" name="transaction_date" 
                           value="<?php echo htmlspecialchars($_POST['transaction_date']); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <input type="text" id="description" name="description" 
                           value="<?php echo htmlspecialchars($_POST['description']); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="tags">Tags (Optional)</label>
                    <input type="text" id="tags" name="tags" 
                           value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        💾 Update Transaction
                    </button>
                    <a href="transactions.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
