<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get export type
$export_type = isset($_GET['type']) ? $_GET['type'] : 'csv';

// Get filter parameters (same as transactions page)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['type_filter']) ? $_GET['type_filter'] : '';
$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$filter_payment_method = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
$start_date = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$end_date = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$amount_min = isset($_GET['amount_min']) ? $_GET['amount_min'] : '';
$amount_max = isset($_GET['amount_max']) ? $_GET['amount_max'] : '';

// Build query with filters
$base_from = "FROM transactions t
              LEFT JOIN categories c ON t.category_id = c.category_id
              LEFT JOIN payment_methods pm ON t.payment_method_id = pm.payment_method_id";

$where_clause = "WHERE t.user_id = ?";
$bind_params = [$user_id];

if (!empty($search)) {
    $where_clause .= " AND (t.description LIKE ? OR t.notes LIKE ? OR c.category_name LIKE ? OR pm.method_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $bind_params[] = $search_term;
    $bind_params[] = $search_term;
    $bind_params[] = $search_term;
    $bind_params[] = $search_term;
}

if (!empty($filter_type)) {
    $where_clause .= " AND t.transaction_type = ?";
    $bind_params[] = $filter_type;
}

if (!empty($filter_category)) {
    $where_clause .= " AND t.category_id = ?";
    $bind_params[] = $filter_category;
}

if (!empty($filter_payment_method)) {
    $where_clause .= " AND t.payment_method_id = ?";
    $bind_params[] = $filter_payment_method;
}

if (!empty($start_date)) {
    $where_clause .= " AND t.transaction_date >= ?";
    $bind_params[] = $start_date;
}

if (!empty($end_date)) {
    $where_clause .= " AND t.transaction_date <= ?";
    $bind_params[] = $end_date;
}

if (!empty($amount_min) && is_numeric($amount_min)) {
    $where_clause .= " AND t.amount >= ?";
    $bind_params[] = floatval($amount_min);
}

if (!empty($amount_max) && is_numeric($amount_max)) {
    $where_clause .= " AND t.amount <= ?";
    $bind_params[] = floatval($amount_max);
}

// Get transactions
$query = "SELECT t.transaction_date,
                 t.description,
                 t.amount,
                 t.transaction_type,
                 c.category_name,
                 pm.method_name,
                 t.notes
          " . $base_from . " " . $where_clause . "
          ORDER BY t.transaction_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($bind_params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// CSV EXPORT
// ============================================
if ($export_type === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add CSV headers
    fputcsv($output, ['Date', 'Description', 'Amount', 'Type', 'Category', 'Payment Method', 'Notes']);
    
    // Add data rows
    foreach ($transactions as $transaction) {
        fputcsv($output, [
            date('d/m/Y', strtotime($transaction['transaction_date'])),
            $transaction['description'],
            '£' . number_format($transaction['amount'], 2),
            ucfirst($transaction['transaction_type']),
            $transaction['category_name'] ?? 'N/A',
            $transaction['method_name'] ?? 'N/A',
            $transaction['notes'] ?? ''
        ]);
    }
    
    fclose($output);
    exit();
}

// ============================================
// PRINT VIEW
// ============================================
if ($export_type === 'print') {
    // Calculate totals
    $total_income = 0;
    $total_expense = 0;
    foreach ($transactions as $t) {
        if ($t['transaction_type'] == 'income') {
            $total_income += $t['amount'];
        } else {
            $total_expense += $t['amount'];
        }
    }
    $balance = $total_income - $total_expense;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Transactions Report - <?php echo date('d/m/Y'); ?></title>
        <style>
            @media print {
                @page { margin: 1cm; }
                body { margin: 0; }
                .no-print { display: none; }
            }
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: Arial, sans-serif;
                padding: 20px;
                color: #333;
            }
            
            .header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #667eea;
            }
            
            .header h1 {
                color: #667eea;
                margin-bottom: 10px;
            }
            
            .header p {
                color: #666;
                font-size: 14px;
            }
            
            .summary {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .summary-box {
                padding: 15px;
                border-radius: 8px;
                text-align: center;
            }
            
            .summary-box.income {
                background: #e8f5e9;
                border-left: 4px solid #4caf50;
            }
            
            .summary-box.expense {
                background: #ffebee;
                border-left: 4px solid #f44336;
            }
            
            .summary-box.balance {
                background: #e3f2fd;
                border-left: 4px solid #2196f3;
            }
            
            .summary-box h3 {
                font-size: 12px;
                color: #666;
                margin-bottom: 8px;
                text-transform: uppercase;
            }
            
            .summary-box .amount {
                font-size: 24px;
                font-weight: bold;
            }
            
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            
            thead {
                background: #667eea;
                color: white;
            }
            
            th, td {
                padding: 10px;
                text-align: left;
                border-bottom: 1px solid #ddd;
                font-size: 12px;
            }
            
            tbody tr:hover {
                background: #f5f5f5;
            }
            
            .income-row {
                color: #4caf50;
                font-weight: 600;
            }
            
            .expense-row {
                color: #f44336;
                font-weight: 600;
            }
            
            .print-btn {
                position: fixed;
                bottom: 30px;
                right: 30px;
                padding: 15px 30px;
                background: #667eea;
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            }
            
            .print-btn:hover {
                background: #5568d3;
            }
            
            .footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 2px solid #ddd;
                color: #666;
                font-size: 12px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>📊 Transactions Report</h1>
            <p>Generated on <?php echo date('l, d F Y \a\t H:i'); ?></p>
            <?php if (!empty($start_date) || !empty($end_date)): ?>
                <p><strong>Period:</strong> 
                    <?php echo !empty($start_date) ? date('d/m/Y', strtotime($start_date)) : 'Beginning'; ?> - 
                    <?php echo !empty($end_date) ? date('d/m/Y', strtotime($end_date)) : 'Now'; ?>
                </p>
            <?php endif; ?>
        </div>
        
        <div class="summary">
            <div class="summary-box income">
                <h3>Total Income</h3>
                <div class="amount">£<?php echo number_format($total_income, 2); ?></div>
            </div>
            <div class="summary-box expense">
                <h3>Total Expenses</h3>
                <div class="amount">£<?php echo number_format($total_expense, 2); ?></div>
            </div>
            <div class="summary-box balance">
                <h3>Net Balance</h3>
                <div class="amount">£<?php echo number_format($balance, 2); ?></div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Payment Method</th>
                    <th>Type</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo date('d/m/Y', strtotime($t['transaction_date'])); ?></td>
                    <td><?php echo htmlspecialchars($t['description']); ?></td>
                    <td><?php echo htmlspecialchars($t['category_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($t['method_name'] ?? 'N/A'); ?></td>
                    <td><?php echo ucfirst($t['transaction_type']); ?></td>
                    <td style="text-align: right;" class="<?php echo $t['transaction_type']; ?>-row">
                        £<?php echo number_format($t['amount'], 2); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Transactions: <?php echo count($transactions); ?></p>
            <p>Expense Tracker - Your Financial Management System</p>
        </div>
        
        <button class="print-btn no-print" onclick="window.print()">🖨️ Print Report</button>
    </body>
    </html>
    <?php
    exit();
}
?>
