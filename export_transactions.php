<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'classes/Transaction.php';

// Check if export is requested
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $database = new Database();
    $db = $database->getConnection();
    $transaction = new Transaction($db);
    
    $user_id = $_SESSION['user_id'];
    
    // Get date range filters (optional)
    $start_date = isset($_GET['start_date']) && !empty($_GET['start_date']) ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && !empty($_GET['end_date']) ? $_GET['end_date'] : null;
    
    // Get all transactions
    $transactions = $transaction->getAllByUser($user_id);
    
    // Filter by date if provided
    if ($start_date && $end_date) {
        $transactions = array_filter($transactions, function($t) use ($start_date, $end_date) {
            return $t['transaction_date'] >= $start_date && $t['transaction_date'] <= $end_date;
        });
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=transactions_export_' . date('Y-m-d') . '.csv');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write CSV headers
    fputcsv($output, [
        'Date',
        'Description',
        'Amount',
        'Type',
        'Category',
        'Payment Method',
        'Notes'
    ]);
    
    // Write data rows
    foreach ($transactions as $t) {
        fputcsv($output, [
            $t['transaction_date'],
            $t['description'],
            number_format($t['amount'], 2, '.', ''),
            $t['transaction_type'],
            $t['category_name'] ?? 'Uncategorized',
            $t['method_name'] ?? 'Other',
            $t['notes'] ?? ''
        ]);
    }
    
    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Transactions - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
    .export-container {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
    }
    
    .export-box {
        background: white;
        padding: 40px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        text-align: center;
        margin-bottom: 30px;
    }
    
    .export-icon {
        font-size: 64px;
        margin-bottom: 20px;
    }
    
    .filter-box {
        background: #f5f5f5;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
        text-align: left;
    }
    
    .filter-box h3 {
        margin-top: 0;
        margin-bottom: 20px;
    }
    
    .date-filters {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .date-filter {
        flex: 1;
        min-width: 200px;
    }
    
    .date-filter label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }
    
    .date-filter input[type="date"] {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }
    
    .export-options {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
    
    .export-options h3 {
        margin-top: 0;
        margin-bottom: 20px;
    }
    
    .export-option {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 15px;
        border: 2px solid transparent;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .export-option:hover {
        border-color: #2196f3;
        background: #e3f2fd;
    }
    
    .export-option h4 {
        margin: 0 0 10px 0;
        color: #2196f3;
    }
    
    .export-option p {
        margin: 0;
        color: #666;
        font-size: 14px;
    }
    
    .info-box {
        background: #e3f2fd;
        padding: 20px;
        border-radius: 8px;
        border-left: 4px solid #2196f3;
        margin-top: 20px;
    }
    
    .info-box h4 {
        margin-top: 0;
        color: #1976d2;
    }
    
    .info-box ul {
        margin: 10px 0;
        padding-left: 20px;
    }
    
    .info-box li {
        margin-bottom: 8px;
        color: #555;
    }
    
    @media screen and (max-width: 768px) {
        .export-container {
            padding: 10px;
        }
        
        .export-box {
            padding: 20px;
        }
        
        .date-filters {
            flex-direction: column;
        }
    }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="export-container">
        <h1>📥 Export Transactions to CSV</h1>
        <p>Download your transaction history in CSV format for backup or analysis.</p>
        
        <!-- Export Box -->
        <div class="export-box">
            <div class="export-icon">📊</div>
            <h2>Ready to Export</h2>
            <p style="margin-bottom: 30px; color: #666;">Choose your export options below and download your data.</p>
            
            <form method="GET" action="export_transactions.php" style="text-align: center;">
                <input type="hidden" name="action" value="download">
                
                <!-- Date Range Filter -->
                <div class="filter-box">
                    <h3>📅 Date Range (Optional)</h3>
                    <p style="color: #666; margin-bottom: 20px;">Leave blank to export all transactions</p>
                    
                    <div class="date-filters">
                        <div class="date-filter">
                            <label>Start Date:</label>
                            <input type="date" name="start_date" id="start_date">
                        </div>
                        
                        <div class="date-filter">
                            <label>End Date:</label>
                            <input type="date" name="end_date" id="end_date">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                        <button type="button" class="btn btn-secondary" onclick="setDateRange('this_month')">This Month</button>
                        <button type="button" class="btn btn-secondary" onclick="setDateRange('last_month')">Last Month</button>
                        <button type="button" class="btn btn-secondary" onclick="setDateRange('this_year')">This Year</button>
                        <button type="button" class="btn btn-secondary" onclick="setDateRange('all')">All Time</button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="font-size: 18px; padding: 15px 40px;">
                    📥 Download CSV File
                </button>
            </form>
        </div>
        
        <!-- Export Info -->
        <div class="info-box">
            <h4>📋 What's Included in the Export?</h4>
            <ul>
                <li><strong>Date:</strong> Transaction date (YYYY-MM-DD format)</li>
                <li><strong>Description:</strong> Transaction description</li>
                <li><strong>Amount:</strong> Transaction amount (decimal format)</li>
                <li><strong>Type:</strong> Income or Expense</li>
                <li><strong>Category:</strong> Transaction category name</li>
                <li><strong>Payment Method:</strong> How payment was made</li>
                <li><strong>Notes:</strong> Additional notes (if any)</li>
            </ul>
            
            <p style="margin-top: 15px; color: #555;">
                <strong>💡 Tip:</strong> You can open the CSV file in Excel, Google Sheets, or import it back into the system later!
            </p>
        </div>
        
        <!-- Quick Stats -->
        <?php
        $database = new Database();
        $db = $database->getConnection();
        $transaction = new Transaction($db);
        $user_id = $_SESSION['user_id'];
        
        $total_count = $transaction->getTransactionCount($user_id);
        $total_income = $transaction->getTotalIncome($user_id);
        $total_expenses = $transaction->getTotalExpenses($user_id);
        ?>
        
        <div class="export-options">
            <h3>📊 Your Transaction Summary</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div style="text-align: center; padding: 20px; background: #e8f5e9; border-radius: 8px;">
                    <h4 style="margin: 0; color: #4caf50; font-size: 32px;"><?php echo $total_count; ?></h4>
                    <p style="margin: 5px 0 0 0; color: #666;">Total Transactions</p>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #e3f2fd; border-radius: 8px;">
                    <h4 style="margin: 0; color: #2196f3; font-size: 32px;">£<?php echo number_format($total_income, 2); ?></h4>
                    <p style="margin: 5px 0 0 0; color: #666;">Total Income</p>
                </div>
                
                <div style="text-align: center; padding: 20px; background: #ffebee; border-radius: 8px;">
                    <h4 style="margin: 0; color: #f44336; font-size: 32px;">£<?php echo number_format($total_expenses, 2); ?></h4>
                    <p style="margin: 5px 0 0 0; color: #666;">Total Expenses</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function setDateRange(range) {
        const today = new Date();
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        let startDate, endDate;
        
        switch(range) {
            case 'this_month':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = today;
                break;
                
            case 'last_month':
                startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                endDate = new Date(today.getFullYear(), today.getMonth(), 0);
                break;
                
            case 'this_year':
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = today;
                break;
                
            case 'all':
                startDateInput.value = '';
                endDateInput.value = '';
                return;
        }
        
        startDateInput.value = startDate.toISOString().split('T')[0];
        endDateInput.value = endDate.toISOString().split('T')[0];
    }
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
