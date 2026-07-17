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

// Handle DELETE request FIRST (before any queries)
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $transaction_id = $_GET['id'];
    $result = $transaction->delete($transaction_id, $user_id);
    
    if ($result['success']) {
        $success = "Transaction deleted successfully!";
        header("Location: transactions.php" . (isset($_GET['type']) ? "?type=" . $_GET['type'] : ""));
        exit;
    } else {
        $error = $result['message'];
    }
}

// ============================================
// GET FILTER PARAMETERS
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$filter_payment_method = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
$start_date = isset($_GET['date_from']) ? $_GET['date_from'] : (isset($_GET['start_date']) ? $_GET['start_date'] : '');
$end_date = isset($_GET['date_to']) ? $_GET['date_to'] : (isset($_GET['end_date']) ? $_GET['end_date'] : '');
$amount_min = isset($_GET['amount_min']) && $_GET['amount_min'] !== '' ? $_GET['amount_min'] : '';
$amount_max = isset($_GET['amount_max']) && $_GET['amount_max'] !== '' ? $_GET['amount_max'] : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 20;
$offset = ($page - 1) * $records_per_page;

// ============================================
// BUILD BASE QUERY AND WHERE CLAUSE
// ============================================
$base_from = "FROM transactions t
              LEFT JOIN categories c ON t.category_id = c.category_id
              LEFT JOIN payment_methods pm ON t.payment_method_id = pm.payment_method_id";

$where_clause = "WHERE t.user_id = ?";
$bind_params = [$user_id];

// Add filters to where clause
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

if ($amount_min !== '' && is_numeric($amount_min)) {
    $where_clause .= " AND t.amount >= ?";
    $bind_params[] = floatval($amount_min);
}

if ($amount_max !== '' && is_numeric($amount_max)) {
    $where_clause .= " AND t.amount <= ?";
    $bind_params[] = floatval($amount_max);
}

// ============================================
// COUNT QUERY
// ============================================
$count_query = "SELECT COUNT(*) as total " . $base_from . " " . $where_clause;
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($bind_params);
$total_count = $count_stmt->fetch(PDO::FETCH_ASSOC);
$total_transactions = isset($total_count['total']) ? (int)$total_count['total'] : 0;
$total_pages = ceil($total_transactions / $records_per_page);

// ============================================
// MAIN QUERY WITH PAGINATION
// ============================================
$query = "SELECT t.*, 
                 c.category_name, c.category_type, c.color,
                 pm.method_name
          " . $base_from . " " . $where_clause . "
          ORDER BY t.transaction_date DESC, t.created_at DESC
          LIMIT ? OFFSET ?";

$stmt = $db->prepare($query);
$main_params = array_merge($bind_params, [$records_per_page, $offset]);
$stmt->execute($main_params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// TOTALS QUERY
// ============================================
$totals_query = "SELECT t.transaction_type, SUM(t.amount) as total
                 " . $base_from . " " . $where_clause . "
                 GROUP BY t.transaction_type";

$total_income_filtered = 0;
$total_expense_filtered = 0;

try {
    $totals_stmt = $db->prepare($totals_query);
    $totals_stmt->execute($bind_params);
    $totals_result = $totals_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($totals_result as $row) {
        if ($row['transaction_type'] == 'income') {
            $total_income_filtered = floatval($row['total'] ?? 0);
        } else {
            $total_expense_filtered = floatval($row['total'] ?? 0);
        }
    }
} catch (PDOException $e) {
    $total_income_filtered = 0;
    $total_expense_filtered = 0;
    error_log("Totals error: " . $e->getMessage());
}

$balance_filtered = $total_income_filtered - $total_expense_filtered;
$total_results = $total_transactions;

// ============================================
// GET CATEGORIES FOR FILTER DROPDOWN
// ============================================
$income_categories = $category->getIncomeCategories($user_id);
$expense_categories = $category->getExpenseCategories($user_id);
$all_categories = array_merge($income_categories, $expense_categories);

// ============================================
// BUILD QUERY STRING FOR PAGINATION
// ============================================
$query_string = '';
if (!empty($search)) $query_string .= '&search=' . urlencode($search);
if (!empty($filter_type)) $query_string .= '&type=' . urlencode($filter_type);
if (!empty($filter_category)) $query_string .= '&category=' . urlencode($filter_category);
if (!empty($filter_payment_method)) $query_string .= '&payment_method=' . urlencode($filter_payment_method);
if (!empty($start_date)) {
    $query_string .= '&date_from=' . urlencode($start_date);
    $query_string .= '&start_date=' . urlencode($start_date);
}
if (!empty($end_date)) {
    $query_string .= '&date_to=' . urlencode($end_date);
    $query_string .= '&end_date=' . urlencode($end_date);
}
if ($amount_min !== '') $query_string .= '&amount_min=' . urlencode($amount_min);
if ($amount_max !== '') $query_string .= '&amount_max=' . urlencode($amount_max);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Transactions - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            border: 2px solid #e0e0e0;
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 14px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        
        .pagination a:hover {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination .active {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .action-icons {
            display: flex;
            gap: 10px;
        }
        
        .action-icons a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .action-icons a:hover {
            text-decoration: underline;
        }
        
        .action-icons .delete {
            color: #f44336;
        }
		
		/* Bulk Actions Bar */
.bulk-actions-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff3cd;
    border: 2px solid #ffc107;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.bulk-actions-left {
    font-weight: 600;
    color: #856404;
    font-size: 15px;
}

.bulk-actions-left #selectedCount {
    background: #ffc107;
    padding: 2px 10px;
    border-radius: 12px;
    color: #000;
    font-weight: 700;
}

.bulk-actions-right {
    display: flex;
    gap: 10px;
}

/* Additional Actions */
.additional-actions {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    justify-content: flex-end;
}

.btn-danger-dark {
    background: #8b0000;
    color: white;
    border: none;
}

.btn-danger-dark:hover {
    background: #a00000;
}

/* Checkbox styling */
.transaction-checkbox,
#selectAll {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

/* Make actions column wider */
.transactions-table th:first-child,
.transactions-table td:first-child {
    width: 40px;
    text-align: center;
}

/* Table Column Widths */
.transactions-table th:nth-child(1),
.transactions-table td:nth-child(1) {
    width: 40px;
    text-align: center;
}

.transactions-table th:nth-child(2),
.transactions-table td:nth-child(2) {
    width: 100px; /* Date */
}

.transactions-table th:nth-child(3),
.transactions-table td:nth-child(3) {
    min-width: 150px; /* Description */
}

.transactions-table th:nth-child(4),
.transactions-table td:nth-child(4) {
    width: 100px; /* Amount */
    text-align: right;
}

.transactions-table th:nth-child(5),
.transactions-table td:nth-child(5) {
    width: 90px; /* Type */
    text-align: center;
}

.transactions-table th:nth-child(6),
.transactions-table td:nth-child(6) {
    width: 120px; /* Category */
}

.transactions-table th:nth-child(7),
.transactions-table td:nth-child(7) {
    width: 130px; /* Payment Method */
}

.transactions-table th:nth-child(8),
.transactions-table td:nth-child(8) {
    min-width: 150px; /* Notes */
    max-width: 200px;
}

.transactions-table th:nth-child(9),
.transactions-table td:nth-child(9) {
    width: 120px; /* Actions */
    text-align: center;
}

/* Notes cell - truncate long text */
.notes-cell {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 200px;
}

/* Action buttons in one line */
.actions {
    white-space: nowrap;
}

.actions .btn {
    margin: 0 2px;
    padding: 4px 8px;
}


/* ========== SEARCH & FILTER STYLING ========== */
.search-filter-container {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

/* Search Bar */
.search-bar-wrapper {
    position: relative;
    margin-bottom: 20px;
}

.search-input {
    width: 100%;
    padding: 15px 45px 15px 20px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s;
}

.search-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.clear-search {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: #f44336;
    color: white;
    border: none;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s;
}

.clear-search:hover {
    background: #d32f2f;
    transform: translateY(-50%) scale(1.1);
}

/* Filters Row */
.filters-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.filter-group label {
    font-size: 12px;
    font-weight: 600;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-select,
.filter-date,
.filter-number {
    padding: 10px 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.2s;
    background: white;
}

.filter-select:hover,
.filter-date:hover,
.filter-number:hover {
    border-color: #bbb;
}

.filter-select:focus,
.filter-date:focus,
.filter-number:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Filter Actions */
.filter-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-top: 15px;
    border-top: 1px solid #e0e0e0;
}

.quick-filters {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.quick-filter-label {
    font-size: 13px;
    font-weight: 600;
    color: #666;
}

.quick-filter-btn {
    padding: 6px 14px;
    background: #f5f5f5;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}

.quick-filter-btn:hover {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

.filter-buttons {
    display: flex;
    gap: 10px;
}

.btn-apply-filter,
.btn-reset-filter {
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-apply-filter {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}

.btn-apply-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.btn-reset-filter {
    background: #f5f5f5;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-reset-filter:hover {
    background: #ff5252;
    color: white;
    border-color: #ff5252;
}

/* Active Filters */
.active-filters {
    margin-top: 15px;
    padding: 12px 15px;
    background: #fff3e0;
    border-left: 4px solid #ff9800;
    border-radius: 6px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13px;
}

.filter-badge {
    background: white;
    padding: 4px 10px;
    border-radius: 12px;
    font-weight: 600;
    color: #333;
    border: 1px solid #e0e0e0;
}

.filter-count {
    color: #666;
    font-style: italic;
    margin-left: 5px;
}

/* Results Info */
.results-info {
    padding: 12px 20px;
    background: #e3f2fd;
    border-left: 4px solid #2196f3;
    border-radius: 6px;
    margin-bottom: 15px;
    font-size: 14px;
}

.results-count {
    color: #1565c0;
}

/* Responsive */
@media screen and (max-width: 768px) {
    .search-filter-container {
        padding: 15px;
    }
    
    .filters-row {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .quick-filters {
        justify-content: center;
    }
    
    .filter-buttons {
        width: 100%;
    }
    
    .btn-apply-filter,
    .btn-reset-filter {
        flex: 1;
        justify-content: center;
    }
}


/* Export Buttons */
.export-buttons {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.export-buttons h3 {
    margin: 0 0 15px 0;
    font-size: 16px;
    color: #333;
}

.export-btn-group {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.export-btn {
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    cursor: pointer;
}

.export-btn.csv-btn {
    background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
    color: white;
}

.export-btn.csv-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.4);
}

.export-btn.print-btn {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
    color: white;
}

.export-btn.print-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4);
}

@media screen and (max-width: 768px) {
    .export-btn-group {
        flex-direction: column;
    }
    
    .export-btn {
        width: 100%;
        justify-content: center;
    }
}


    </style>
	
</head>

<body>
    <?php include 'includes/header.php'; ?>
	<!-- Success/Error Messages -->
<?php if (isset($_SESSION['success_message'])): ?>
<div class="alert alert-success">
    <?php 
    echo $_SESSION['success_message']; 
    unset($_SESSION['success_message']);
    ?>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
<div class="alert alert-danger">
    <?php 
    echo $_SESSION['error_message']; 
    unset($_SESSION['error_message']);
    ?>
</div>
<?php endif; ?>

    
    <div class="dashboard-container">
        <!-- Dynamic Welcome Section Based on Filters -->
        <div class="welcome-section">
            <?php if (!empty($filter_type)): ?>
                <h1>
                    <?php if ($filter_type == 'income'): ?>
                        📈 Income Transactions
                    <?php else: ?>
                        📉 Expense Transactions
                    <?php endif; ?>
                </h1>
                <p class="subtitle">
                    Viewing all <?php echo $filter_type; ?> transactions 
                    <?php if (!empty($start_date) && !empty($end_date)): ?>
                        from <?php echo date('d M Y', strtotime($start_date)); ?> to <?php echo date('d M Y', strtotime($end_date)); ?>
                    <?php elseif (!empty($start_date)): ?>
                        from <?php echo date('d M Y', strtotime($start_date)); ?>
                    <?php elseif (!empty($end_date)): ?>
                        until <?php echo date('d M Y', strtotime($end_date)); ?>
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <h1>All Transactions</h1>
                <p class="subtitle">View, search, and manage your income and expenses</p>
            <?php endif; ?>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <p><?php echo $success; ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if (!empty($filter_type) || !empty($filter_category) || !empty($search) || !empty($start_date) || !empty($end_date)): ?>
                <a href="dashboard.php" class="btn btn-secondary">
                    ⬅️ Back to Dashboard
                </a>
                <a href="transactions.php" class="btn btn-secondary">
                    🔄 Clear All Filters
                </a>
            <?php endif; ?>
            
            <a href="add_transaction.php?type=income" class="btn btn-success">
                ➕ Add Income
            </a>
            <a href="add_transaction.php?type=expense" class="btn btn-danger">
                ➖ Add Expense
            </a>
            
            <?php if (empty($filter_type) && empty($filter_category) && empty($search) && empty($start_date) && empty($end_date)): ?>
                <a href="dashboard.php" class="btn btn-secondary">
                    ⬅️ Back to Dashboard
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Filters Summary (shows when filters are active) -->
        <?php if (!empty($filter_type) || !empty($filter_category) || !empty($search) || !empty($start_date) || !empty($end_date)): ?>
            <div class="content-box" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                <h2 style="color: white; border-bottom-color: rgba(255,255,255,0.3);">
                    📊 Filtered Results Summary
                </h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                    <?php if ($filter_type != 'expense'): ?>
                    <div>
                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Total Income</div>
                        <div style="font-size: 28px; font-weight: 700;">£<?php echo number_format($total_income_filtered, 2); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($filter_type != 'income'): ?>
                    <div>
                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Total Expenses</div>
                        <div style="font-size: 28px; font-weight: 700;">£<?php echo number_format($total_expense_filtered, 2); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (empty($filter_type)): ?>
                    <div>
                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Net Balance</div>
                        <div style="font-size: 28px; font-weight: 700;">
                            <?php echo $balance_filtered >= 0 ? '+' : ''; ?>£<?php echo number_format($balance_filtered, 2); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Transactions Found</div>
                        <div style="font-size: 28px; font-weight: 700;"><?php echo $total_transactions; ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
                
        <!-- Transactions Table -->
        <div class="content-box">
            <h2>Transactions (<?php echo $total_transactions; ?> total)</h2>
            
            <?php if (count($transactions) > 0): ?>
                
				<!-- Bulk Actions Bar -->
<div class="bulk-actions-bar" id="bulkActionsBar" style="display: none;">
    <div class="bulk-actions-left">
        <span id="selectedCount">0</span> transaction(s) selected
    </div>
    <div class="bulk-actions-right">
        <button type="button" class="btn btn-danger btn-sm" onclick="deleteSelected()">
            🗑️ Delete Selected
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="deselectAll()">
            ✖️ Deselect All
        </button>
    </div>
</div>

<!-- Additional Bulk Actions -->
<div class="additional-actions">
    <button type="button" class="btn btn-warning btn-sm" onclick="deleteAllOnPage()">
        ⚠️ Delete All on This Page
    </button>
    <button type="button" class="btn btn-danger-dark btn-sm" onclick="deleteAllTransactions()">
        💣 Delete All Transactions
    </button>
</div>

<!-- ========== SEARCH & FILTER SECTION ========== -->
<div class="search-filter-container">
    <form method="GET" action="transactions.php" class="search-filter-form" id="filterForm">
        
        <!-- Search Bar -->
        <div class="search-bar-wrapper">
            <input type="text" 
                   name="search" 
                   id="searchInput" 
                   class="search-input" 
                   placeholder="🔍 Search transactions (description, merchant, notes...)"
                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <?php if (isset($_GET['search']) && !empty($_GET['search'])): ?>
                <button type="button" class="clear-search" onclick="clearSearch()">✖</button>
            <?php endif; ?>
        </div>
        
        <!-- Filter Row -->
        <div class="filters-row">
            
            <!-- Category Filter -->
            <div class="filter-group">
                <label for="categoryFilter">Category</label>
                <select name="category" id="categoryFilter" class="filter-select">
                    <option value="">All Categories</option>
                    <?php
                    // Get all categories for filter
                    $categories_query = "SELECT category_id, category_name FROM categories WHERE user_id = ? ORDER BY category_name";
                    $categories_stmt = $db->prepare($categories_query);
                    $categories_stmt->execute([$user_id]);
                    $categories_list = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($categories_list as $cat):
                        $selected = (isset($_GET['category']) && $_GET['category'] == $cat['category_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Type Filter -->
            <div class="filter-group">
                <label for="typeFilter">Type</label>
                <select name="type" id="typeFilter" class="filter-select">
                    <option value="">All Types</option>
                    <option value="income" <?php echo (isset($_GET['type']) && $_GET['type'] == 'income') ? 'selected' : ''; ?>>Income</option>
                    <option value="expense" <?php echo (isset($_GET['type']) && $_GET['type'] == 'expense') ? 'selected' : ''; ?>>Expense</option>
                </select>
            </div>
            
            <!-- Payment Method Filter -->
            <div class="filter-group">
                <label for="paymentFilter">Payment Method</label>
                <select name="payment_method" id="paymentFilter" class="filter-select">
                    <option value="">All Methods</option>
                    <?php
                    // Get all payment methods for filter
                    $payment_query = "SELECT payment_method_id, method_name FROM payment_methods WHERE user_id = ? ORDER BY method_name";
                    $payment_stmt = $db->prepare($payment_query);
                    $payment_stmt->execute([$user_id]);
                    $payment_methods_list = $payment_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($payment_methods_list as $pm):
                        $selected = (isset($_GET['payment_method']) && $_GET['payment_method'] == $pm['payment_method_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $pm['payment_method_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($pm['method_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Date Range -->
            <div class="filter-group">
                <label for="dateFrom">From Date</label>
                <input type="date" 
                       name="date_from" 
                       id="dateFrom" 
                       class="filter-date"
                       value="<?php echo isset($_GET['date_from']) ? $_GET['date_from'] : ''; ?>">
            </div>
            
            <div class="filter-group">
                <label for="dateTo">To Date</label>
                <input type="date" 
                       name="date_to" 
                       id="dateTo" 
                       class="filter-date"
                       value="<?php echo isset($_GET['date_to']) ? $_GET['date_to'] : ''; ?>">
            </div>
            
            <!-- Amount Range -->
            <div class="filter-group">
                <label for="amountMin">Min Amount (£)</label>
                <input type="number" 
                       name="amount_min" 
                       id="amountMin" 
                       class="filter-number"
                       step="0.01"
                       placeholder="0.00"
                       value="<?php echo isset($_GET['amount_min']) ? $_GET['amount_min'] : ''; ?>">
            </div>
            
            <div class="filter-group">
                <label for="amountMax">Max Amount (£)</label>
                <input type="number" 
                       name="amount_max" 
                       id="amountMax" 
                       class="filter-number"
                       step="0.01"
                       placeholder="1000.00"
                       value="<?php echo isset($_GET['amount_max']) ? $_GET['amount_max'] : ''; ?>">
            </div>
            
        </div>
        
        <!-- Quick Filters & Action Buttons -->
        <div class="filter-actions">
            <div class="quick-filters">
                <span class="quick-filter-label">Quick Filters:</span>
                <button type="button" class="quick-filter-btn" onclick="setQuickFilter('today')">Today</button>
                <button type="button" class="quick-filter-btn" onclick="setQuickFilter('week')">This Week</button>
                <button type="button" class="quick-filter-btn" onclick="setQuickFilter('month')">This Month</button>
                <button type="button" class="quick-filter-btn" onclick="setQuickFilter('over100')">Over £100</button>
            </div>
            
            <div class="filter-buttons">
                <button type="submit" class="btn-apply-filter">🔍 Apply Filters</button>
                <?php if (!empty($_GET['search']) || !empty($_GET['category']) || !empty($_GET['type']) || 
                          !empty($_GET['payment_method']) || !empty($_GET['date_from']) || !empty($_GET['date_to']) ||
                          !empty($_GET['amount_min']) || !empty($_GET['amount_max'])): ?>
                    <a href="transactions.php" class="btn-reset-filter">✖ Clear All</a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Active Filters Display -->
        <?php
        $active_filters = [];
        if (!empty($_GET['search'])) $active_filters[] = "Search: '" . htmlspecialchars($_GET['search']) . "'";
        if (!empty($_GET['category'])) {
            foreach ($categories_list as $cat) {
                if ($cat['category_id'] == $_GET['category']) {
                    $active_filters[] = "Category: " . $cat['category_name'];
                }
            }
        }
        if (!empty($_GET['type'])) $active_filters[] = "Type: " . ucfirst($_GET['type']);
        if (!empty($_GET['payment_method'])) {
            foreach ($payment_methods_list as $pm) {
                if ($pm['payment_method_id'] == $_GET['payment_method']) {
                    $active_filters[] = "Payment: " . $pm['method_name'];
                }
            }
        }
        if (!empty($_GET['date_from'])) $active_filters[] = "From: " . date('d/m/Y', strtotime($_GET['date_from']));
        if (!empty($_GET['date_to'])) $active_filters[] = "To: " . date('d/m/Y', strtotime($_GET['date_to']));
        if (!empty($_GET['amount_min'])) $active_filters[] = "Min: £" . number_format($_GET['amount_min'], 2);
        if (!empty($_GET['amount_max'])) $active_filters[] = "Max: £" . number_format($_GET['amount_max'], 2);
        
        if (count($active_filters) > 0):
        ?>
        <div class="active-filters">
            <strong>Active Filters:</strong>
            <?php foreach ($active_filters as $filter): ?>
                <span class="filter-badge"><?php echo $filter; ?></span>
            <?php endforeach; ?>
            <span class="filter-count">(<?php echo count($active_filters); ?> filter<?php echo count($active_filters) > 1 ? 's' : ''; ?> applied)</span>
        </div>
        <?php endif; ?>
        
    </form>
</div>
<!-- ========== END SEARCH & FILTER ========== -->



<!-- Export Buttons -->
<div class="export-buttons">
    <h3>📊 Export Options</h3>
    <div class="export-btn-group">
        <a href="export.php?type=csv<?php echo $query_string; ?>" class="export-btn csv-btn">
            📥 Export to CSV
        </a>
        <a href="export.php?type=print<?php echo $query_string; ?>" class="export-btn print-btn" target="_blank">
            🖨️ Print Report
        </a>
    </div>
</div>



<!-- Results Counter -->
<div class="results-info">
    <span class="results-count">
        Found <strong><?php echo $total_results; ?></strong> transaction<?php echo $total_results != 1 ? 's' : ''; ?>
    </span>
</div>



				<table class="transactions-table">
                    <thead>
    <tr>
        <th style="width: 40px;">
            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
        </th>
        <th>Date</th>
        <th>Description</th>
        <th>Amount</th>
        <th>Type</th>
        <th>Category</th>
        <th>Payment Method</th>
        <th>Notes</th>
        <th>Actions</th>
    </tr>
</thead>

                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
<tr>
    <!-- Checkbox Column -->
    <td style="text-align: center;">
        <input type="checkbox" class="transaction-checkbox" 
               value="<?php echo $transaction['transaction_id']; ?>" 
               onchange="updateBulkActions()">
    </td>
    
    <!-- Date Column -->
    <td><?php echo date('d/m/Y', strtotime($transaction['transaction_date'])); ?></td>
    
    <!-- Description Column -->
    <td><?php echo htmlspecialchars($transaction['description']); ?></td>
    
    <!-- Amount Column -->
    <td class="amount <?php echo $transaction['transaction_type']; ?>">
        £<?php echo number_format($transaction['amount'], 2); ?>
    </td>
    
    <!-- Type Column -->
    <td>
        <span class="badge badge-<?php echo $transaction['transaction_type']; ?>">
            <?php echo ucfirst($transaction['transaction_type']); ?>
        </span>
    </td>
    
    <!-- Category Column -->
    <td>
        <span class="category-badge" style="background-color: <?php echo $transaction['color'] ?? '#6c757d'; ?>;">
            <?php echo htmlspecialchars($transaction['category_name']); ?>
        </span>
    </td>
    
    <!-- Payment Method Column -->
    <td><?php echo htmlspecialchars($transaction['method_name'] ?? 'N/A'); ?></td>
    
    <!-- Notes Column -->
    <td class="notes-cell">
        <?php 
        $notes = htmlspecialchars($transaction['notes'] ?? '');
        echo strlen($notes) > 30 ? substr($notes, 0, 30) . '...' : $notes;
        ?>
    </td>
    
    <!-- Actions Column -->
    <td class="actions">
        <a href="edit_transaction.php?id=<?php echo $transaction['transaction_id']; ?>" 
           class="btn btn-sm btn-primary" title="Edit">✏️</a>
        <a href="delete_transaction.php?id=<?php echo $transaction['transaction_id']; ?>" 
           class="btn btn-sm btn-danger" 
           onclick="return confirm('Are you sure you want to delete this transaction?');" 
           title="Delete">🗑️</a>
    </td>
</tr>
<?php endforeach; ?>


                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $query_string; ?>">← Previous</a>
                        <?php endif; ?>
                        
                        <?php 
                        // Smart pagination - show max 7 pages
                        $start_page = max(1, $page - 3);
                        $end_page = min($total_pages, $page + 3);
                        
                        if ($start_page > 1): ?>
                            <a href="?page=1<?php echo $query_string; ?>">1</a>
                            <?php if ($start_page > 2): ?>
                                <span>...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?><?php echo $query_string; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($end_page < $total_pages): ?>
                            <?php if ($end_page < $total_pages - 1): ?>
                                <span>...</span>
                            <?php endif; ?>
                            <a href="?page=<?php echo $total_pages; ?><?php echo $query_string; ?>"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $query_string; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">📭</p>
                    <p style="font-size: 18px; font-weight: 600; margin: 15px 0;">No transactions found</p>
                    <?php if (!empty($filter_type) || !empty($filter_category) || !empty($search) || !empty($start_date) || !empty($end_date)): ?>
                        <p style="color: #888;">No transactions match your current filters.</p>
                        <a href="transactions.php" class="btn btn-primary" style="margin-top: 15px;">
                            Clear Filters
                        </a>
                    <?php else: ?>
                        <p style="color: #888;">Start by adding your first income or expense!</p>
                        <a href="add_transaction.php?type=expense" class="btn btn-primary" style="margin-top: 15px;">
                            Add Your First Transaction
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
	<script>
// Toggle select all checkboxes
function toggleSelectAll(source) {
    const checkboxes = document.querySelectorAll('.transaction-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = source.checked;
    });
    updateBulkActions();
}

// Update bulk actions bar visibility
function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.transaction-checkbox:checked');
    const count = checkboxes.length;
    const bulkBar = document.getElementById('bulkActionsBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    
    if (count > 0) {
        bulkBar.style.display = 'flex';
        selectedCountSpan.textContent = count;
    } else {
        bulkBar.style.display = 'none';
        document.getElementById('selectAll').checked = false;
    }
}

// Deselect all
function deselectAll() {
    const checkboxes = document.querySelectorAll('.transaction-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    document.getElementById('selectAll').checked = false;
    updateBulkActions();
}

// Delete selected transactions
function deleteSelected() {
    const checkboxes = document.querySelectorAll('.transaction-checkbox:checked');
    const ids = Array.from(checkboxes).map(cb => cb.value);
    
    if (ids.length === 0) {
        alert('Please select transactions to delete.');
        return;
    }
    
    const confirmMsg = `Are you sure you want to delete ${ids.length} transaction(s)?\n\nThis action cannot be undone!`;
    
    if (confirm(confirmMsg)) {
        // Send delete request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'bulk_delete.php';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'transaction_ids';
        input.value = JSON.stringify(ids);
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

// Delete all transactions on current page
function deleteAllOnPage() {
    const checkboxes = document.querySelectorAll('.transaction-checkbox');
    const ids = Array.from(checkboxes).map(cb => cb.value);
    
    if (ids.length === 0) {
        alert('No transactions on this page to delete.');
        return;
    }
    
    const confirmMsg = `⚠️ WARNING!\n\nYou are about to delete ALL ${ids.length} transaction(s) on this page.\n\nThis action CANNOT be undone!\n\nAre you absolutely sure?`;
    
    if (confirm(confirmMsg)) {
        const doubleConfirm = confirm('FINAL CONFIRMATION:\n\nDelete all transactions on this page?');
        if (doubleConfirm) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'bulk_delete.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'transaction_ids';
            input.value = JSON.stringify(ids);
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
}

// Delete ALL transactions (entire database)
function deleteAllTransactions() {
    const confirmMsg = `🚨 DANGER ZONE! 🚨\n\nYou are about to DELETE ALL TRANSACTIONS from your entire database!\n\nThis will remove:\n• All income records\n• All expense records\n• ALL transaction history\n\nThis action is PERMANENT and CANNOT be undone!\n\nType "DELETE ALL" to confirm:`;
    
    const userInput = prompt(confirmMsg);
    
    if (userInput === 'DELETE ALL') {
        const finalConfirm = confirm('⚠️ FINAL WARNING ⚠️\n\nYou typed "DELETE ALL".\n\nThis will permanently erase your entire transaction history.\n\nProceed with deletion?');
        
        if (finalConfirm) {
            window.location.href = 'bulk_delete.php?action=delete_all';
        }
    } else if (userInput !== null) {
        alert('❌ Incorrect confirmation text. Deletion cancelled for your safety.');
    }
}
</script>

<script>
// Clear search
function clearSearch() {
    document.getElementById('searchInput').value = '';
    document.getElementById('filterForm').submit();
}

// Quick filter functions
function setQuickFilter(type) {
    const form = document.getElementById('filterForm');
    const dateFrom = document.getElementById('dateFrom');
    const dateTo = document.getElementById('dateTo');
    const amountMin = document.getElementById('amountMin');
    const amountMax = document.getElementById('amountMax');
    
    // Clear existing filters
    dateFrom.value = '';
    dateTo.value = '';
    amountMin.value = '';
    amountMax.value = '';
    
    const today = new Date();
    
    if (type === 'today') {
        const todayStr = today.toISOString().split('T')[0];
        dateFrom.value = todayStr;
        dateTo.value = todayStr;
    } else if (type === 'week') {
        const weekAgo = new Date(today);
        weekAgo.setDate(today.getDate() - 7);
        dateFrom.value = weekAgo.toISOString().split('T')[0];
        dateTo.value = today.toISOString().split('T')[0];
    } else if (type === 'month') {
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        dateFrom.value = firstDay.toISOString().split('T')[0];
        dateTo.value = today.toISOString().split('T')[0];
    } else if (type === 'over100') {
        amountMin.value = '100.00';
    }
    
    form.submit();
}

// Auto-submit on select change (optional - remove if you want manual apply)
document.querySelectorAll('.filter-select').forEach(select => {
    select.addEventListener('change', function() {
        // Uncomment next line if you want auto-submit on dropdown change
        // document.getElementById('filterForm').submit();
    });
});
</script>




</body>
</html>
