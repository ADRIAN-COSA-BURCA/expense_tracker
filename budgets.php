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

$today = new DateTime();
$default_view_month = (int)$today->format('n');
$default_view_year = (int)$today->format('Y');

$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'monthly';
if (!in_array($view_mode, ['monthly', 'yearly'], true)) {
    $view_mode = 'monthly';
}

$view_month = isset($_GET['view_month']) ? (int)$_GET['view_month'] : $default_view_month;
$view_year = isset($_GET['view_year']) ? (int)$_GET['view_year'] : $default_view_year;

if ($view_month < 1 || $view_month > 12) {
    $view_month = $default_view_month;
}

$min_view_year = (int)$today->format('Y') - 1;
$max_view_year = (int)$today->format('Y') + 5;

if ($view_year < $min_view_year || $view_year > $max_view_year) {
    $view_year = $default_view_year;
}

if ($view_mode === 'yearly') {
    $view_start = sprintf('%04d-01-01', $view_year);
    $view_end = sprintf('%04d-12-31', $view_year);
    $view_label = (string)$view_year;
    $period_label = 'year';
} else {
    $view_start = sprintf('%04d-%02d-01', $view_year, $view_month);
    $view_end = date('Y-m-t', strtotime($view_start));
    $view_label = date('F Y', strtotime($view_start));
    $period_label = 'month';
}

$current_month = $default_view_month;
$current_year = $default_view_year;

$expense_categories = $category->getExpenseCategories($user_id);

$errors = array();
$success = "";

// Helper function
function logBudgetActivity($user_id, $email, $action, $category_info, $amount, $period) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | Category: $category_info | Amount: £$amount | Period: $period | IP: $ip_address\n";

    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

// Handle budget creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_budget'])) {
    CSRF::verify();

    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $budget_amount = trim($_POST['budget_amount'] ?? '');
    $budget_month = isset($_POST['month']) ? (int)$_POST['month'] : $current_month;
    $budget_year = isset($_POST['year']) ? (int)$_POST['year'] : $current_year;
    $period_type = 'monthly';
    $budget_period = 'monthly';
    $month_year = sprintf('%04d-%02d', $budget_year, $budget_month);
    $start_date = sprintf('%04d-%02d-01', $budget_year, $budget_month);

    if (empty($category_id)) {
        $errors[] = "Category is required";
    } elseif ($category_id <= 0) {
        $errors[] = "Invalid category selected";
    } else {
        $verify_query = "SELECT category_id FROM categories 
                         WHERE category_id = :category_id 
                         AND (user_id = :user_id OR user_id IS NULL)
                         AND category_type = 'expense'
                         AND is_active = 1";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $verify_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $verify_stmt->execute();

        if ($verify_stmt->rowCount() === 0) {
            $errors[] = "Invalid category selected or category is not an expense category";
        }
    }

    if ($budget_amount === '') {
        $errors[] = "Budget amount is required";
    } elseif (!is_numeric($budget_amount)) {
        $errors[] = "Budget amount must be a valid number";
    } elseif ((float)$budget_amount <= 0) {
        $errors[] = "Budget amount must be greater than zero";
    } elseif ((float)$budget_amount > 999999.99) {
        $errors[] = "Budget amount cannot exceed £999,999.99";
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $budget_amount)) {
        $errors[] = "Budget amount can only have up to 2 decimal places";
    }

    if ($budget_month < 1 || $budget_month > 12) {
        $errors[] = "Invalid month selected";
    }

    if ($budget_year < $min_view_year || $budget_year > $max_view_year) {
        $errors[] = "Year must be between $min_view_year and $max_view_year";
    }

    if (empty($month_year)) {
        $errors[] = "Budget month is required";
    }

    if (empty($errors)) {
        $check_query = "SELECT budget_id FROM budgets
                        WHERE user_id = :user_id
                        AND category_id = :category_id
                        AND period_type = :period_type
                        AND month = :month
                        AND year = :year
                        LIMIT 1";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $check_stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        $check_stmt->bindParam(':period_type', $period_type);
        $check_stmt->bindParam(':month', $budget_month, PDO::PARAM_INT);
        $check_stmt->bindParam(':year', $budget_year, PDO::PARAM_INT);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $month_name = date('F Y', mktime(0, 0, 0, $budget_month, 1, $budget_year));
            $errors[] = "Budget already exists for this category in " . $month_name . ". Please delete it first.";
        }
    }

    if (empty($errors)) {
        try {
            $query = "INSERT INTO budgets (
                        user_id,
                        category_id,
                        budget_amount,
                        budget_period,
                        start_date,
                        month_year,
                        period_type,
                        month,
                        year,
                        is_active
                      ) VALUES (
                        :user_id,
                        :category_id,
                        :budget_amount,
                        :budget_period,
                        :start_date,
                        :month_year,
                        :period_type,
                        :month,
                        :year,
                        1
                      )";

            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
            $stmt->bindParam(':budget_amount', $budget_amount);
            $stmt->bindParam(':budget_period', $budget_period);
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':month_year', $month_year);
            $stmt->bindParam(':period_type', $period_type);
            $stmt->bindParam(':month', $budget_month, PDO::PARAM_INT);
            $stmt->bindParam(':year', $budget_year, PDO::PARAM_INT);

            $stmt->execute();

            $month_name = date('F Y', mktime(0, 0, 0, $budget_month, 1, $budget_year));
            $success = "Budget created successfully for " . $month_name . "!";

            logBudgetActivity($user_id, $_SESSION['email'], 'CREATE_BUDGET', $category_id, $budget_amount, $month_name);

            header("Location: budgets.php?view_mode=" . urlencode($view_mode) . "&view_month=" . $view_month . "&view_year=" . $view_year . "&success=1");
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $month_name = date('F Y', mktime(0, 0, 0, $budget_month, 1, $budget_year));
                $errors[] = "A budget already exists for this category in " . $month_name . ".";
            } else {
                $errors[] = "Failed to create budget. Please try again.";
            }
            error_log("Budget insert error: " . $e->getMessage());
        }
    }
}

// Handle budget deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_budget'])) {
    CSRF::verify();

    $budget_id = isset($_POST['budget_id']) ? (int)$_POST['budget_id'] : 0;

    $verify_query = "SELECT b.budget_id, c.category_name, b.budget_amount, b.month, b.year
                     FROM budgets b
                     INNER JOIN categories c ON b.category_id = c.category_id
                     WHERE b.budget_id = :budget_id AND b.user_id = :user_id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->bindParam(':budget_id', $budget_id, PDO::PARAM_INT);
    $verify_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $verify_stmt->execute();

    if ($verify_stmt->rowCount() > 0) {
        $budget_info = $verify_stmt->fetch(PDO::FETCH_ASSOC);

        $query = "DELETE FROM budgets WHERE budget_id = :budget_id AND user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':budget_id', $budget_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            $month_name = date('F Y', mktime(0, 0, 0, $budget_info['month'], 1, $budget_info['year']));
            logBudgetActivity(
                $user_id,
                $_SESSION['email'],
                'DELETE_BUDGET',
                $budget_info['category_name'],
                $budget_info['budget_amount'],
                $month_name
            );

            header("Location: budgets.php?view_mode=" . urlencode($view_mode) . "&view_month=" . $view_month . "&view_year=" . $view_year . "&deleted=1");
            exit;
        } else {
            $errors[] = "Failed to delete budget. Please try again.";
        }
    } else {
        $errors[] = "Budget not found or you don't have permission to delete it.";
    }
}

// Success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success = "Budget created successfully!";
}

if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $success = "Budget deleted successfully!";
}

// Get budgets for selected month/year or full year
if ($view_mode === 'yearly') {
    $query = "SELECT 
                b.budget_id, 
                b.user_id, 
                b.category_id, 
                b.budget_amount, 
                b.month, 
                b.year, 
                b.created_at,
                c.category_name, 
                c.color,
                COALESCE(SUM(t.amount), 0) as spent
              FROM budgets b
              INNER JOIN categories c ON b.category_id = c.category_id
              LEFT JOIN transactions t ON t.category_id = b.category_id 
                  AND t.user_id = b.user_id
                  AND t.transaction_type = 'expense'
                  AND MONTH(t.transaction_date) = b.month
                  AND YEAR(t.transaction_date) = b.year
              WHERE b.user_id = :user_id 
              AND b.year = :year
              AND b.is_active = 1
              GROUP BY b.budget_id, b.user_id, b.category_id, b.budget_amount, b.month, b.year, b.created_at, c.category_name, c.color
              ORDER BY b.month ASC, c.category_name ASC";
} else {
    $query = "SELECT 
                b.budget_id, 
                b.user_id, 
                b.category_id, 
                b.budget_amount, 
                b.month, 
                b.year, 
                b.created_at,
                c.category_name, 
                c.color,
                COALESCE(SUM(t.amount), 0) as spent
              FROM budgets b
              INNER JOIN categories c ON b.category_id = c.category_id
              LEFT JOIN transactions t ON t.category_id = b.category_id 
                  AND t.user_id = b.user_id
                  AND t.transaction_type = 'expense'
                  AND t.transaction_date BETWEEN :start_date AND :end_date
              WHERE b.user_id = :user_id 
              AND b.month = :month
              AND b.year = :year
              AND b.is_active = 1
              GROUP BY b.budget_id, b.user_id, b.category_id, b.budget_amount, b.month, b.year, b.created_at, c.category_name, c.color
              ORDER BY c.category_name ASC";
}

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':year', $view_year, PDO::PARAM_INT);

if ($view_mode !== 'yearly') {
    $stmt->bindParam(':month', $view_month, PDO::PARAM_INT);
    $stmt->bindParam(':start_date', $view_start);
    $stmt->bindParam(':end_date', $view_end);
}

$stmt->execute();
$budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$budget_data = array();
foreach ($budgets as $budget) {
    $remaining = $budget['budget_amount'] - $budget['spent'];
    $percentage = ($budget['budget_amount'] > 0) ? ($budget['spent'] / $budget['budget_amount']) * 100 : 0;

    $budget_data[] = array(
        'budget_id' => $budget['budget_id'],
        'category_id' => $budget['category_id'],
        'category_name' => $budget['category_name'],
        'color' => $budget['color'],
        'budget_amount' => $budget['budget_amount'],
        'spent' => $budget['spent'],
        'remaining' => $remaining,
        'percentage' => $percentage,
        'month' => $budget['month'],
        'year' => $budget['year']
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Budgets - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .budget-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }

        .budget-view-switch {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .budget-view-switch a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid #e0e0e0;
            background: white;
            color: #333;
            transition: all 0.2s ease;
        }

        .budget-view-switch a:hover {
            border-color: #667eea;
            color: #667eea;
        }

        .budget-view-switch a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .period-viewer {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: end;
        }

        .period-viewer .form-group {
            margin: 0;
            min-width: 140px;
        }

        .period-viewer select {
            min-height: 44px;
        }

        .period-viewer select:disabled {
            background: #f5f5f5;
            color: #999;
            cursor: not-allowed;
        }

        .budget-item {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .budget-item:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.15);
        }

        .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .budget-header .category-badge {
            flex: 0 1 auto;
            max-width: fit-content;
            padding: 10px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .budget-month-label {
            font-size: 13px;
            font-weight: 700;
            color: #555;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .budget-header .btn {
            flex-shrink: 0;
            white-space: nowrap;
            padding: 8px 16px;
            font-size: 14px;
            min-width: auto;
        }

        .budget-amounts {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .budget-amounts div {
            text-align: center;
        }

        .budget-amounts div strong {
            display: block;
            color: #666;
            font-size: 12px;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .budget-amounts div span {
            font-size: 20px;
            font-weight: 700;
        }

        .budget-progress {
            width: 100%;
            height: 28px;
            background-color: #f0f0f0;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #ddd;
            margin-top: 15px;
        }

        .budget-progress-fill {
            height: 100%;
            transition: width 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 13px;
            font-weight: 700;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }

        .status-good { background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%); }
        .status-warning { background: linear-gradient(135deg, #ff9800 0%, #ffa726 100%); }
        .status-danger { background: linear-gradient(135deg, #f44336 0%, #ef5350 100%); }
        .status-full { background: linear-gradient(135deg, #ff9800 0%, #ffa726 100%); }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        @media screen and (max-width: 768px) {
            .budget-toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .period-viewer {
                width: 100%;
            }

            .budget-item {
                padding: 15px;
            }

            .budget-header {
                gap: 12px;
            }

            .budget-header .category-badge {
                font-size: 15px;
                padding: 8px 16px;
            }

            .budget-amounts {
                gap: 15px;
            }

            .budget-amounts div span {
                font-size: 18px;
            }

            .budget-progress {
                height: 26px;
            }

            .budget-progress-fill {
                font-size: 12px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }

        @media screen and (max-width: 480px) {
            .budget-item {
                padding: 12px;
            }

            .budget-header {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .budget-header .category-badge {
                max-width: 100%;
                text-align: center;
                font-size: 14px;
                padding: 8px 12px;
            }

            .budget-header .btn {
                width: 100%;
                padding: 10px;
            }

            .budget-amounts {
                grid-template-columns: 1fr;
                gap: 12px;
                text-align: left;
            }

            .budget-amounts div {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px 0;
                border-bottom: 1px solid #f0f0f0;
                text-align: left;
            }

            .budget-amounts div:last-child {
                border-bottom: none;
            }

            .budget-amounts div strong {
                margin-bottom: 0;
                font-size: 12px;
                text-align: left;
            }

            .budget-amounts div span {
                font-size: 16px;
                text-align: right;
            }

            .budget-progress {
                height: 24px;
            }

            .budget-progress-fill {
                font-size: 11px;
            }

            .alert {
                padding: 10px;
                font-size: 13px;
            }

            .empty-state {
                padding: 30px 15px;
            }

            .empty-state p:first-child {
                font-size: 40px !important;
            }

            .empty-state p:nth-child(2) {
                font-size: 16px !important;
            }
        }

        @media screen and (max-width: 360px) {
            .budget-item {
                padding: 10px;
            }

            .budget-header .category-badge {
                font-size: 13px;
                padding: 6px 10px;
            }

            .budget-amounts div span {
                font-size: 15px;
            }

            .budget-progress {
                height: 22px;
            }

            .budget-progress-fill {
                font-size: 10px;
            }
        }

        @media (hover: none) and (pointer: coarse) {
            .budget-header .btn {
                min-height: 44px;
                padding: 12px;
            }

            .budget-item:hover {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>💰 Budget Management</h1>
            <p class="subtitle">Set and track your spending budgets for <?php echo htmlspecialchars($view_label); ?></p>
        </div>

        <div class="budget-view-switch">
            <a href="budgets.php?view_mode=monthly&view_month=<?php echo $view_month; ?>&view_year=<?php echo $view_year; ?>" class="<?php echo $view_mode === 'monthly' ? 'active' : ''; ?>">
                Monthly View
            </a>
            <a href="budgets.php?view_mode=yearly&view_year=<?php echo $view_year; ?>&view_month=<?php echo $view_month; ?>" class="<?php echo $view_mode === 'yearly' ? 'active' : ''; ?>">
                Yearly View
            </a>
        </div>

        <div class="budget-toolbar">
            <form method="GET" action="" class="period-viewer">
                <input type="hidden" name="view_mode" value="<?php echo htmlspecialchars($view_mode); ?>">

                <div class="form-group">
                    <label for="view_month">View Month</label>
                    <select name="view_month" id="view_month" <?php echo $view_mode === 'yearly' ? 'disabled' : ''; ?>>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo ($m === $view_month) ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <?php if ($view_mode === 'yearly'): ?>
                        <small>Month is used only in monthly view</small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="view_year">View Year</label>
                    <select name="view_year" id="view_year">
                        <?php for ($y = $min_view_year; $y <= $max_view_year; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo ($y === $view_year) ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">View Budgets</button>
                </div>
            </form>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <div class="content-box">
            <h2>➕ Create New Budget</h2>
            <form method="POST" action="" class="form-horizontal" id="budgetForm">
                <?php echo CSRF::tokenField(); ?>

                <div class="form-group">
                    <label for="category_id">Expense Category *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($expense_categories as $cat): ?>
                            <option value="<?php echo (int)$cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Choose the expense category for this budget</small>
                </div>

                <div class="form-group">
                    <label for="budget_amount">Monthly Budget Amount (£) *</label>
                    <input type="number" id="budget_amount" name="budget_amount" step="0.01" min="0.01" max="999999.99" placeholder="e.g., 500.00" required>
                    <small>Set your spending limit for this category (max £999,999.99)</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Month *</label>
                        <select id="month" name="month" required>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo ($m === $current_month) ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <small>Select budget month</small>
                    </div>

                    <div class="form-group">
                        <label for="year">Year *</label>
                        <select id="year" name="year" required>
                            <?php for ($y = $min_view_year; $y <= $max_view_year; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo ($y === $current_year) ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <small>Select budget year</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="create_budget" class="btn btn-primary">
                        💾 Create Budget
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <div class="content-box">
            <h2>📊 Budgets for <?php echo htmlspecialchars($view_label); ?> (<?php echo count($budget_data); ?>)</h2>

            <?php if (count($budget_data) > 0): ?>
                <?php foreach ($budget_data as $budget): ?>
                    <?php
                    if ($budget['percentage'] > 100) {
                        $status_class = 'status-danger';
                    } elseif ($budget['percentage'] == 100) {
                        $status_class = 'status-full';
                    } elseif ($budget['percentage'] >= 75) {
                        $status_class = 'status-warning';
                    } else {
                        $status_class = 'status-good';
                    }

                    $over_amount = $budget['spent'] - $budget['budget_amount'];
                    ?>
                    <div class="budget-item">
                        <div class="budget-header">
                            <div>
                                <span class="category-badge" style="background-color: <?php echo htmlspecialchars($budget['color']); ?>;">
                                    <?php echo htmlspecialchars($budget['category_name']); ?>
                                </span>
                                <?php if ($view_mode === 'yearly'): ?>
                                    <div class="budget-month-label">
                                        <?php echo date('F Y', mktime(0, 0, 0, (int)$budget['month'], 1, (int)$budget['year'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this budget? This action cannot be undone.');">
                                <?php echo CSRF::tokenField(); ?>
                                <input type="hidden" name="delete_budget" value="1">
                                <input type="hidden" name="budget_id" value="<?php echo (int)$budget['budget_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">🗑️ Delete</button>
                            </form>
                        </div>

                        <div class="budget-amounts">
                            <div>
                                <strong>Budget</strong>
                                <span style="color: #2196f3;">£<?php echo number_format($budget['budget_amount'], 2); ?></span>
                            </div>
                            <div>
                                <strong>Spent</strong>
                                <span style="color: #f44336;">£<?php echo number_format($budget['spent'], 2); ?></span>
                            </div>
                            <div>
                                <strong>Remaining</strong>
                                <span style="color: <?php echo $budget['remaining'] >= 0 ? '#4caf50' : '#f44336'; ?>;">
                                    £<?php echo number_format($budget['remaining'], 2); ?>
                                </span>
                            </div>
                        </div>

                        <div class="budget-progress">
                            <div class="budget-progress-fill <?php echo $status_class; ?>" style="width: <?php echo min($budget['percentage'], 100); ?>%;">
                                <?php echo number_format($budget['percentage'], 1); ?>% Used
                            </div>
                        </div>

                        <?php if ($budget['percentage'] > 100): ?>
                            <div class="alert alert-error" style="margin-top: 15px; padding: 12px; border-radius: 8px;">
                                ⚠️ <strong>Budget Exceeded!</strong> You're over by £<?php echo number_format($over_amount, 2); ?>
                            </div>
                        <?php elseif ($budget['percentage'] == 100): ?>
                            <div class="alert alert-warning" style="margin-top: 15px; padding: 12px; border-radius: 8px;">
                                ⚠️ <strong>Budget Fully Used!</strong> You've reached 100% of your budget.
                            </div>
                        <?php elseif ($budget['percentage'] >= 90): ?>
                            <div class="alert alert-warning" style="margin-top: 15px; padding: 12px; border-radius: 8px;">
                                ⚠️ <strong>Warning:</strong> You've used <?php echo number_format($budget['percentage'], 1); ?>% of your budget
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">📊</p>
                    <p style="font-size: 18px; font-weight: 600; margin: 15px 0;">No budgets set for <?php echo htmlspecialchars($view_label); ?></p>
                    <p style="color: #888;">Create a budget for this <?php echo htmlspecialchars($period_label); ?> above, or change the viewer settings.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>