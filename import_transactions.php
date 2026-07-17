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
$success_message = '';
$error_message = '';
$import_results = [];

// Handle CSV upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_message = 'File upload error. Please try again.';
    } elseif ($file['size'] > 5000000) { // 5MB limit
        $error_message = 'File too large. Maximum size is 5MB.';
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $error_message = 'Invalid file type. Please upload a CSV file.';
    } else {
        // Process CSV
        $result = importCSV($file['tmp_name'], $user_id, $transaction, $category, $db);
        $import_results = $result;
        
        if ($result['success'] > 0) {
            $success_message = "Successfully imported {$result['success']} transactions!";
        }
        if ($result['errors'] > 0) {
            $error_message = "Failed to import {$result['errors']} transactions. Check details below.";
        }
    }
}

// Get user's categories for reference
$user_categories = $category->getByUser($user_id);

/**
 * Import CSV file and process transactions
 */
function importCSV($file_path, $user_id, $transaction, $category, $db) {
    $results = [
        'success' => 0,
        'errors' => 0,
        'details' => []
    ];
    
    // Get user's categories
    $categories = $category->getByUser($user_id);
    $category_map = [];
    foreach ($categories as $cat) {
        $category_map[strtolower(trim($cat['category_name']))] = $cat['category_id'];
    }
    
    // Open CSV file
    if (($handle = fopen($file_path, 'r')) !== FALSE) {
        $row_number = 0;
        $headers = [];
        
        while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
            $row_number++;
            
            // First row = headers
            if ($row_number === 1) {
                $headers = array_map('trim', array_map('strtolower', $data));
                
                // Validate required columns
                $required = ['date', 'description', 'amount', 'type', 'category'];
                $missing = array_diff($required, $headers);
                if (!empty($missing)) {
                    $results['errors']++;
                    $results['details'][] = [
                        'row' => 1,
                        'error' => 'Missing required columns: ' . implode(', ', $missing)
                    ];
                    break;
                }
                continue;
            }
            
            // Create associative array from row
            $row = array_combine($headers, $data);
            
            // Validate and clean data
            $validation = validateRow($row, $category_map, $row_number);
            
            if ($validation['valid']) {
                // Insert transaction
                try {
                    // Get or create payment method ID
                    $payment_method_name = $validation['data']['payment_method'] ?? 'Other';
                    $payment_method_id = getPaymentMethodId($payment_method_name, $user_id, $db);
                    
                    // Create transaction with CORRECT parameter order
                    $created = $transaction->create(
                        $user_id,                                    // 1. user_id
                        $validation['data']['category_id'],          // 2. category_id
                        $payment_method_id,                          // 3. payment_method_id
                        $validation['data']['amount'],               // 4. amount
                        $validation['data']['type'],                 // 5. transaction_type
                        $validation['data']['date'],                 // 6. transaction_date
                        $validation['data']['description'],          // 7. description
                        $validation['data']['notes'] ?? null,        // 8. notes
                        null                                         // 9. tags
                    );
                    
                    if ($created && isset($created['success']) && $created['success']) {
                        $results['success']++;
                    } else {
                        $results['errors']++;
                        $results['details'][] = [
                            'row' => $row_number,
                            'error' => 'Database error: ' . (isset($created['message']) ? $created['message'] : 'Failed to insert')
                        ];
                    }
                } catch (Exception $e) {
                    $results['errors']++;
                    $results['details'][] = [
                        'row' => $row_number,
                        'error' => 'Exception: ' . $e->getMessage()
                    ];
                }
            } else {
                $results['errors']++;
                $results['details'][] = [
                    'row' => $row_number,
                    'error' => $validation['error']
                ];
            }
        }
        
        fclose($handle);
    } else {
        $results['errors']++;
        $results['details'][] = [
            'row' => 0,
            'error' => 'Could not open CSV file'
        ];
    }
    
    return $results;
}

/**
 * Validate CSV row data
 */
function validateRow($row, $category_map, $row_number) {
    $result = ['valid' => false, 'error' => '', 'data' => []];
    
    // Validate date
    if (empty($row['date'])) {
        $result['error'] = 'Date is required';
        return $result;
    }
    $date = date('Y-m-d', strtotime($row['date']));
    if (!$date || $date === '1970-01-01') {
        $result['error'] = "Invalid date format: {$row['date']}";
        return $result;
    }
    
    // Validate description
    if (empty($row['description']) || strlen(trim($row['description'])) === 0) {
        $result['error'] = 'Description is required';
        return $result;
    }
    
    // Validate amount
    if (!isset($row['amount']) || !is_numeric($row['amount']) || floatval($row['amount']) <= 0) {
        $result['error'] = "Invalid amount: {$row['amount']}";
        return $result;
    }
    
    // Validate type
    $type = strtolower(trim($row['type']));
    if ($type !== 'income' && $type !== 'expense') {
        $result['error'] = "Invalid type: {$row['type']} (must be 'income' or 'expense')";
        return $result;
    }
    
    // Validate category
    $category_name = strtolower(trim($row['category']));
    if (!isset($category_map[$category_name])) {
        $result['error'] = "Category not found: {$row['category']}";
        return $result;
    }
    
    // All validations passed
    $result['valid'] = true;
    $result['data'] = [
        'date' => $date,
        'description' => htmlspecialchars(trim($row['description']), ENT_QUOTES, 'UTF-8'),
        'amount' => floatval($row['amount']),
        'type' => $type,
        'category_id' => $category_map[$category_name],
        'payment_method' => isset($row['payment_method']) ? htmlspecialchars(trim($row['payment_method']), ENT_QUOTES, 'UTF-8') : 'Other',
        'notes' => isset($row['notes']) ? htmlspecialchars(trim($row['notes']), ENT_QUOTES, 'UTF-8') : ''
    ];
    
    return $result;
}

/**
 * Get payment method ID by name, or create if doesn't exist
 */
function getPaymentMethodId($payment_method_name, $user_id, $db) {
    // Normalize payment method name
    $payment_method_name = trim($payment_method_name);
    
    // Check if payment method exists (case-insensitive)
    $query = "SELECT payment_method_id FROM payment_methods 
              WHERE user_id = ? AND LOWER(method_name) = LOWER(?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id, $payment_method_name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        return $result['payment_method_id'];
    }
    
    // If not found, create it with appropriate method_type
    $method_type = mapPaymentMethodType($payment_method_name);
    
    $insert_query = "INSERT INTO payment_methods (user_id, method_name, method_type, is_active) 
                     VALUES (?, ?, ?, 1)";
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->execute([$user_id, $payment_method_name, $method_type]);
    
    return $db->lastInsertId();
}

/**
 * Map payment method name to method_type ENUM
 */
function mapPaymentMethodType($payment_method_name) {
    $name_lower = strtolower(trim($payment_method_name));
    
    // Map common names to ENUM values
    $mapping = [
        'cash' => 'cash',
        'card' => 'card',
        'credit card' => 'card',
        'debit card' => 'card',
        'credit' => 'card',
        'debit' => 'card',
        'bank transfer' => 'bank_transfer',
        'bank' => 'bank_transfer',
        'transfer' => 'bank_transfer',
        'direct debit' => 'bank_transfer',
        'paypal' => 'digital_wallet',
        'apple pay' => 'digital_wallet',
        'google pay' => 'digital_wallet',
    ];
    
    // Check if we have a direct mapping
    if (isset($mapping[$name_lower])) {
        return $mapping[$name_lower];
    }
    
    // Check if the name contains keywords
    foreach ($mapping as $keyword => $type) {
        if (strpos($name_lower, $keyword) !== false) {
            return $type;
        }
    }
    
    // Default to 'other'
    return 'other';
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Transactions - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
    .import-container {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
    }
    
    .upload-box {
        background: white;
        padding: 40px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        text-align: center;
        border: 2px dashed #ddd;
        margin-bottom: 30px;
    }
    
    .upload-box:hover {
        border-color: #2196f3;
    }
    
    .file-input-wrapper {
        position: relative;
        overflow: hidden;
        display: inline-block;
        margin: 20px 0;
    }
    
    .file-input-wrapper input[type=file] {
        font-size: 100px;
        position: absolute;
        left: 0;
        top: 0;
        opacity: 0;
        cursor: pointer;
    }
    
    .file-input-wrapper .btn {
        padding: 12px 30px;
        font-size: 16px;
    }
    
    .format-example {
        background: #f5f5f5;
        padding: 20px;
        border-radius: 8px;
        text-align: left;
        margin: 20px 0;
    }
    
    .format-example pre {
        background: white;
        padding: 15px;
        border-radius: 5px;
        overflow-x: auto;
        font-size: 13px;
    }
    
    .category-list {
        background: #fff3cd;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
        text-align: left;
    }
    
    .category-list h4 {
        margin-top: 0;
        color: #856404;
    }
    
    .category-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    
    .category-tag {
        background: white;
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 13px;
        border: 1px solid #ffc107;
    }
    
    .import-results {
        background: white;
        padding: 20px;
        border-radius: 8px;
        margin-top: 20px;
    }
    
    .result-success {
        color: #4caf50;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }
    
    .result-errors {
        color: #f44336;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }
    
    .error-details {
        margin-top: 15px;
        max-height: 300px;
        overflow-y: auto;
    }
    
    .error-item {
        background: #ffebee;
        padding: 10px;
        border-left: 3px solid #f44336;
        margin-bottom: 8px;
        font-size: 14px;
    }
    
    @media screen and (max-width: 768px) {
        .import-container {
            padding: 10px;
        }
        
        .upload-box {
            padding: 20px;
        }
        
        .format-example pre {
            font-size: 11px;
        }
    }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="import-container">
        <h1>📥 Import Transactions from CSV</h1>
        <p>Upload a CSV file containing your transactions. The file must include columns for date, description, amount, type, and category.</p>
        
        <?php if ($success_message): ?>
        <div class="alert alert-success">
            <strong>✅ Success!</strong> <?php echo $success_message; ?>
            <a href="transactions.php" class="btn btn-primary" style="margin-left: 15px;">View Transactions</a>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <strong>❌ Error!</strong> <?php echo $error_message; ?>
        </div>
        <?php endif; ?>
        
        <!-- Upload Form -->
        <div class="upload-box">
            <h2>📄 Select CSV File</h2>
            <p style="color: #666;">Maximum file size: 5MB</p>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="file-input-wrapper">
                    <button class="btn btn-primary">Choose File</button>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" required onchange="showFileName(this)">
                </div>
                <p id="file-name" style="margin: 10px 0; font-weight: bold; color: #2196f3;"></p>
                <button type="submit" class="btn btn-success" style="margin-top: 15px;">
                    ⬆️ Upload and Import
                </button>
            </form>
        </div>
        
        <!-- Your Categories -->
        <div class="category-list">
            <h4>📋 Your Available Categories</h4>
            <p style="margin: 5px 0; font-size: 14px; color: #856404;">Make sure your CSV uses these exact category names:</p>
            <div class="category-tags">
                <?php foreach ($user_categories as $cat): ?>
                <span class="category-tag"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Format Example -->
        <div class="format-example">
            <h3>📊 CSV Format Example</h3>
            <p><strong>Required columns:</strong> date, description, amount, type, category</p>
            <p><strong>Optional columns:</strong> payment_method, notes</p>
            
            <pre>date,description,amount,type,category
2026-02-01,Grocery Shopping,45.50,expense,Food & Dining
2026-02-02,Salary Payment,2000.00,income,Salary
2026-02-03,Rent Payment,670.00,expense,Housing
2026-02-05,Bus Ticket,2.50,expense,Transport</pre>
            
            <p style="margin-top: 15px;"><strong>Rules:</strong></p>
            <ul style="font-size: 14px;">
                <li>Date format: YYYY-MM-DD (e.g., 2026-02-01)</li>
                <li>Amount: Positive numbers only (e.g., 45.50)</li>
                <li>Type: Must be either "income" or "expense"</li>
                <li>Category: Must match one of your categories exactly</li>
                <li>First row must be the header row</li>
            </ul>
            
            <a href="sample_transactions.csv" class="btn btn-secondary" download style="margin-top: 10px;">
                📥 Download Sample CSV
            </a>
        </div>
        
        <!-- Import Results -->
        <?php if (!empty($import_results['details'])): ?>
        <div class="import-results">
            <h3>Import Results</h3>
            
            <?php if ($import_results['success'] > 0): ?>
            <div class="result-success">
                ✅ Successfully imported: <?php echo $import_results['success']; ?> transactions
            </div>
            <?php endif; ?>
            
            <?php if ($import_results['errors'] > 0): ?>
            <div class="result-errors">
                ❌ Failed to import: <?php echo $import_results['errors']; ?> rows
            </div>
            
            <div class="error-details">
                <h4>Error Details:</h4>
                <?php foreach ($import_results['details'] as $detail): ?>
                <div class="error-item">
                    <strong>Row <?php echo $detail['row']; ?>:</strong> <?php echo htmlspecialchars($detail['error']); ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    function showFileName(input) {
        const fileName = input.files[0]?.name;
        const fileNameDisplay = document.getElementById('file-name');
        if (fileName) {
            fileNameDisplay.textContent = '📄 Selected: ' + fileName;
        }
    }
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
