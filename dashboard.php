<?php
session_start();
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Transaction.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/AiInsights.php';

$database = new Database();
$db = $database->getConnection();

$transaction = new Transaction($db);
$category = new Category($db);


$user_id = $_SESSION['user_id'];

require_once 'classes/AiInsights.php';

$aiInsightsData = null;

// ============================================
// DATE RANGE FILTER HANDLING
// ============================================
$filter_period = isset($_GET['period']) ? $_GET['period'] : 'this_month';
$custom_start = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$custom_end = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Calculate date ranges based on filter
switch($filter_period) {
    case 'today':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        $period_label = 'Today';
        break;
        
    case 'this_week':
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d');
        $period_label = 'This Week';
        break;
        
    case 'last_7_days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
        $period_label = 'Last 7 Days';
        break;
        
    case 'last_30_days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
        $period_label = 'Last 30 Days';
        break;
        
    case 'this_year':
        $start_date = date('Y-01-01');
        $end_date = date('Y-m-d');
        $period_label = 'This Year';
        break;
        
    case 'custom':
        if (!empty($custom_start) && !empty($custom_end)) {
            $start_date = $custom_start;
            $end_date = $custom_end;
            $period_label = 'Custom Range';
        } else {
            // Default to this month if custom dates not provided
            $start_date = date('Y-m-01');
            $end_date = date('Y-m-t');
            $period_label = 'This Month';
        }
        break;
        
    case 'this_month':
    default:
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        $period_label = 'This Month';
        break;
}


// ============================================
// YEAR-OVER-YEAR COMPARISON DATA
// ============================================

// Get current year and previous year
$current_year = date('Y'); // 2026
$previous_year = $current_year - 1; // 2025

// Current year data (full year or YTD)
$current_year_start = $current_year . '-01-01';
$current_year_end = date('Y-m-d'); // Today
$current_year_income = $transaction->getTotalIncome($user_id, $current_year_start, $current_year_end);
$current_year_expenses = $transaction->getTotalExpenses($user_id, $current_year_start, $current_year_end);

// Previous year FULL year data
$previous_year_start = $previous_year . '-01-01';
$previous_year_end = $previous_year . '-12-31';
$previous_year_income = $transaction->getTotalIncome($user_id, $previous_year_start, $previous_year_end);
$previous_year_expenses = $transaction->getTotalExpenses($user_id, $previous_year_start, $previous_year_end);

// Calculate changes
$income_change_yoy = $previous_year_income > 0 
    ? (($current_year_income - $previous_year_income) / $previous_year_income) * 100 
    : 0;
    
$expense_change_yoy = $previous_year_expenses > 0 
    ? (($current_year_expenses - $previous_year_expenses) / $previous_year_expenses) * 100 
    : 0;

// Calculate if current year is on pace
$days_into_year = date('z') + 1; // Day of year (1-366)
$days_in_year = date('L') ? 366 : 365; // Leap year check
$year_progress = ($days_into_year / $days_in_year) * 100;

// Expected values based on last year's pace
$expected_income = ($previous_year_income * $days_into_year) / $days_in_year;
$expected_expenses = ($previous_year_expenses * $days_into_year) / $days_in_year;


// ============================================
// CATEGORY SPENDING: YEAR-OVER-YEAR COMPARISON
// ============================================

// Get category spending for previous year (full year)
$prev_year_category_query = "
    SELECT 
        c.category_name,
        c.color,
        COALESCE(SUM(t.amount), 0) as total
    FROM categories c
    LEFT JOIN transactions t ON c.category_id = t.category_id 
        AND t.user_id = ? 
        AND t.transaction_type = 'expense'
        AND YEAR(t.transaction_date) = ?
    GROUP BY c.category_id, c.category_name, c.color
    HAVING total > 0
    ORDER BY total DESC
";

$prev_year_cat_stmt = $db->prepare($prev_year_category_query);
$prev_year_cat_stmt->execute([$user_id, $previous_year]);
$prev_year_categories = $prev_year_cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get category spending for current year (YTD)
$current_year_category_query = "
    SELECT 
        c.category_name,
        c.color,
        COALESCE(SUM(t.amount), 0) as total
    FROM categories c
    LEFT JOIN transactions t ON c.category_id = t.category_id 
        AND t.user_id = ? 
        AND t.transaction_type = 'expense'
        AND YEAR(t.transaction_date) = ?
    GROUP BY c.category_id, c.category_name, c.color
    HAVING total > 0
    ORDER BY total DESC
";

$current_year_cat_stmt = $db->prepare($current_year_category_query);
$current_year_cat_stmt->execute([$user_id, $current_year]);
$current_year_categories = $current_year_cat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Merge categories from both years (get all unique categories)
$all_categories = [];
$category_comparison = [];

// Add all previous year categories
foreach ($prev_year_categories as $cat) {
    $all_categories[$cat['category_name']] = [
        'name' => $cat['category_name'],
        'color' => $cat['color'],
        'prev_year' => floatval($cat['total']),
        'current_year' => 0
    ];
}

// Add/update with current year data
foreach ($current_year_categories as $cat) {
    if (isset($all_categories[$cat['category_name']])) {
        $all_categories[$cat['category_name']]['current_year'] = floatval($cat['total']);
    } else {
        $all_categories[$cat['category_name']] = [
            'name' => $cat['category_name'],
            'color' => $cat['color'],
            'prev_year' => 0,
            'current_year' => floatval($cat['total'])
        ];
    }
}

// Calculate changes and sort by total spending
foreach ($all_categories as $name => $data) {
    $change = $data['current_year'] - $data['prev_year'];
    $change_percent = $data['prev_year'] > 0 
        ? (($change / $data['prev_year']) * 100) 
        : ($data['current_year'] > 0 ? 100 : 0);
    
    // Expected spending based on year progress
    $expected = ($data['prev_year'] * $days_into_year) / $days_in_year;
    $pace_diff = $data['current_year'] - $expected;
    
    $category_comparison[] = [
        'name' => $name,
        'color' => $data['color'],
        'prev_year' => $data['prev_year'],
        'current_year' => $data['current_year'],
        'change' => $change,
        'change_percent' => $change_percent,
        'expected' => $expected,
        'pace_diff' => $pace_diff,
        'total_both_years' => $data['prev_year'] + $data['current_year']
    ];
}

// Sort by total spending (both years combined)
usort($category_comparison, function($a, $b) {
    return $b['total_both_years'] - $a['total_both_years'];
});

// Limit to top 10 categories
$category_comparison = array_slice($category_comparison, 0, 10);



// ============================================
// MONTHLY TREND COMPARISON: 2025 VS 2026
// ============================================

// Get monthly spending for previous year (all 12 months)
$prev_year_monthly_query = "
    SELECT 
        MONTH(transaction_date) as month_num,
        DATE_FORMAT(transaction_date, '%b') as month_label,
        SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as expenses
    FROM transactions
    WHERE user_id = ? 
    AND YEAR(transaction_date) = ?
    GROUP BY MONTH(transaction_date), DATE_FORMAT(transaction_date, '%b')
    ORDER BY MONTH(transaction_date)
";

$prev_year_monthly_stmt = $db->prepare($prev_year_monthly_query);
$prev_year_monthly_stmt->execute([$user_id, $previous_year]);
$prev_year_monthly = $prev_year_monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly spending for current year (YTD)
$current_year_monthly_query = "
    SELECT 
        MONTH(transaction_date) as month_num,
        DATE_FORMAT(transaction_date, '%b') as month_label,
        SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as expenses
    FROM transactions
    WHERE user_id = ? 
    AND YEAR(transaction_date) = ?
    GROUP BY MONTH(transaction_date), DATE_FORMAT(transaction_date, '%b')
    ORDER BY MONTH(transaction_date)
";

$current_year_monthly_stmt = $db->prepare($current_year_monthly_query);
$current_year_monthly_stmt->execute([$user_id, $current_year]);
$current_year_monthly = $current_year_monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Create complete 12-month arrays (fill missing months with 0)
$all_months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$monthly_comparison = [];

// Initialize all months
for ($i = 1; $i <= 12; $i++) {
    $monthly_comparison[$i] = [
        'month' => $all_months[$i - 1],
        'prev_income' => 0,
        'prev_expenses' => 0,
        'current_income' => 0,
        'current_expenses' => 0
    ];
}

// Fill in previous year data
foreach ($prev_year_monthly as $month) {
    $month_num = intval($month['month_num']);
    $monthly_comparison[$month_num]['prev_income'] = floatval($month['income']);
    $monthly_comparison[$month_num]['prev_expenses'] = floatval($month['expenses']);
}

// Fill in current year data
foreach ($current_year_monthly as $month) {
    $month_num = intval($month['month_num']);
    $monthly_comparison[$month_num]['current_income'] = floatval($month['income']);
    $monthly_comparison[$month_num]['current_expenses'] = floatval($month['expenses']);
}

// Convert to indexed array
$monthly_comparison = array_values($monthly_comparison);

// Get current month number for highlighting
$current_month_num = intval(date('n'));






// ============================================
// FINANCIAL SUMMARY FOR SELECTED PERIOD
// ============================================
$total_income = $transaction->getTotalIncome($user_id, $start_date, $end_date);
$total_expenses = $transaction->getTotalExpenses($user_id, $start_date, $end_date);
$balance = $total_income - $total_expenses;

// ============================================
// COMPARISON WITH PREVIOUS PERIOD
// ============================================
// Calculate previous period dates
$days_diff = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
$prev_start = date('Y-m-d', strtotime($start_date . " -" . ($days_diff + 1) . " days"));
$prev_end = date('Y-m-d', strtotime($start_date . " -1 day"));

// Get previous period data
$prev_income = $transaction->getTotalIncome($user_id, $prev_start, $prev_end);
$prev_expenses = $transaction->getTotalExpenses($user_id, $prev_start, $prev_end);

// Calculate percentage changes
$income_change = 0;
if ($prev_income > 0) {
    $income_change = (($total_income - $prev_income) / $prev_income) * 100;
}

$expense_change = 0;
if ($prev_expenses > 0) {
    $expense_change = (($total_expenses - $prev_expenses) / $prev_expenses) * 100;
}

// ============================================
// TOP EXPENSES FOR PERIOD
// ============================================
$top_expenses_query = "
    SELECT 
        t.transaction_id,
        t.description,
        t.amount,
        t.transaction_date,
        c.category_name,
        c.color,
        pm.method_name
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.category_id
    LEFT JOIN payment_methods pm ON t.payment_method_id = pm.payment_method_id
    WHERE t.user_id = ?
        AND t.transaction_type = 'expense'
        AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.amount DESC
    LIMIT 10
";

$top_expenses_stmt = $db->prepare($top_expenses_query);
$top_expenses_stmt->execute([$user_id, $start_date, $end_date]);
$top_expenses = $top_expenses_stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// LARGEST SINGLE EXPENSE
// ============================================
$largest_expense = null;
if (count($top_expenses) > 0) {
    $largest_expense = $top_expenses[0];
}

// ============================================
// TRANSACTION COUNT FOR PERIOD
// ============================================
$period_count_query = "
    SELECT COUNT(*) as count
    FROM transactions
    WHERE user_id = ?
        AND transaction_date BETWEEN ? AND ?
";
$period_count_stmt = $db->prepare($period_count_query);
$period_count_stmt->execute([$user_id, $start_date, $end_date]);
$period_transaction_count = $period_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// ============================================
// RECENT TRANSACTIONS
// ============================================
$recent_transactions = $transaction->getRecentByUser($user_id, 5);

// ============================================
// TOTAL TRANSACTION COUNT (ALL TIME)
// ============================================
$transaction_count = $transaction->getTransactionCount($user_id);

// ============================================
// SPENDING BY CATEGORY FOR CHARTS
// ============================================
$spending_by_category = $transaction->getSpendingByCategory($user_id, $start_date, $end_date);

// ============================================
// BUDGET PROGRESS FOR CURRENT MONTH
// ============================================
$current_month = (int)date('n');
$current_year = (int)date('Y');

$budget_query = "
    SELECT 
        b.budget_id,
        b.category_id,
        b.budget_amount,
        b.month,
        b.year,
        c.category_name,
        c.color,
        COALESCE(
            (SELECT SUM(t.amount) 
             FROM transactions t 
             WHERE t.category_id = b.category_id 
             AND t.user_id = b.user_id
             AND t.transaction_type = 'expense'
             AND MONTH(t.transaction_date) = b.month
             AND YEAR(t.transaction_date) = b.year), 0
        ) as spent
    FROM budgets b
    INNER JOIN categories c ON b.category_id = c.category_id
    WHERE b.user_id = ?
        AND b.is_active = 1
        AND b.month = ?
        AND b.year = ?
    ORDER BY (spent / b.budget_amount) DESC
";

$budget_stmt = $db->prepare($budget_query);
$budget_stmt->execute([$user_id, $current_month, $current_year]);
$budgets_with_spending = $budget_stmt->fetchAll(PDO::FETCH_ASSOC);

/// ============================================
// CHART DATA - NOW USES FILTER DATES!
// ============================================

// Get trends for selected period (dynamic grouping)
$monthly_trends = $transaction->getMonthlyTrends($user_id, $start_date, $end_date);

// Get daily balance for selected period
$daily_balance = $transaction->getDailyBalance($user_id, $start_date, $end_date);


// ============================================
// AVERAGE DAILY SPENDING
// ============================================
$days_in_period = max(1, (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1);
$avg_daily_spending = $total_expenses / $days_in_period;

// ============================================
// SAVINGS RATE
// ============================================
$savings_rate = 0;
if ($total_income > 0) {
    $savings_rate = (($total_income - $total_expenses) / $total_income) * 100;
}


// ============================================
// AI INSIGHTS METRICS PREPARATION
// ============================================

// Build a simple per-category array for the current period (expense totals only)
$categoryTotals = [];

$category_spending_query = "
    SELECT 
        c.category_name,
        COALESCE(SUM(t.amount), 0) AS total
    FROM categories c
    LEFT JOIN transactions t 
        ON c.category_id = t.category_id
        AND t.user_id = :user_id
        AND t.transaction_type = 'expense'
        AND t.transaction_date BETWEEN :start_date AND :end_date
    GROUP BY c.category_id, c.category_name
    HAVING total > 0
    ORDER BY total DESC
";

$cat_stmt = $db->prepare($category_spending_query);
$cat_stmt->execute([
    ':user_id'    => $user_id,
    ':start_date' => $start_date,
    ':end_date'   => $end_date,
]);

while ($row = $cat_stmt->fetch(PDO::FETCH_ASSOC)) {
    $categoryTotals[$row['category_name']] = (float) $row['total'];
}

// Optional: simple budget summary for AI (only active budgets for the same month/year as the period start)
$budgetsSummary = [];

$ai_budget_query = "
    SELECT 
        b.budget_amount,
        b.spent_amount,
        c.category_name
    FROM budgets b
    INNER JOIN categories c ON b.category_id = c.category_id
    WHERE b.user_id = :user_id
      AND b.is_active = 1
      AND b.month = :month
      AND b.year = :year
";

$ai_budget_stmt = $db->prepare($ai_budget_query);
$ai_budget_stmt->execute([
    ':user_id' => $user_id,
    ':month'   => (int)date('n', strtotime($start_date)),
    ':year'    => (int)date('Y', strtotime($start_date)),
]);

while ($b = $ai_budget_stmt->fetch(PDO::FETCH_ASSOC)) {
    $budgetsSummary[] = [
        'category' => $b['category_name'],
        'budget'   => (float)$b['budget_amount'],
        'spent'    => (float)$b['spent_amount'],
    ];
}

// Prepare metrics for AI (extra fields for more personalised insights)
$metrics = [
    'period_label'      => $period_label,
    'total_income'      => $total_income ?? 0.0,
    'total_expenses'    => $total_expenses ?? 0.0,
    'net_balance'       => $balance ?? 0.0,
    'transaction_count' => $period_transaction_count ?? 0,
    'savings_rate'      => $savings_rate ?? 0.0,
    'avg_daily_spend'   => $avg_daily_spending ?? 0.0,
    'expense_change'    => $expense_change ?? 0.0,
    'income_change'     => $income_change ?? 0.0,
    'largest_expense'   => $largest_expense,   // may be null
    'categories'        => $categoryTotals,
    'budgets'           => $budgetsSummary,
];

try {
    $ai = new AiInsights();
    $aiInsightsData = $ai->generateDashboardInsights($metrics);
} catch (Throwable $e) {
    error_log('AI insights error: ' . $e->getMessage());
    $aiInsightsData = null;
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Dashboard - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <script src="js/chartmini.js"></script>

    <style>
    /* Mobile-First Chart Container */
    .chart-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        border: 2px solid #e0e0e0;
    }

    .chart-container h2 {
        margin-top: 0;
        margin-bottom: 20px;
        font-size: 20px;
        color: #333;
        text-align: center;
    }

    .chart-wrapper {
    position: relative;
    width: 100%;
    height: 350px;
    margin: 0 auto;
    padding: 0 20px; /* Add some breathing room */
}

/* Desktop: Larger chart - FULL WIDTH */
@media screen and (min-width: 769px) {
    .chart-wrapper {
        height: 450px;  /* Taller for better visibility */
        padding: 0 40px; /* More padding on desktop */
    }
}

/* Extra Large Screens */
@media screen and (min-width: 1400px) {
    .chart-wrapper {
        height: 500px;
        padding: 0 60px;
    }
}


    /* Tablet: Medium chart */
    @media screen and (max-width: 768px) {
        .chart-wrapper { height: 320px; }
        .chart-container { padding: 15px; }
        .chart-container h2 { font-size: 18px; }
    }

    /* Mobile: Compact */
    @media screen and (max-width: 480px) {
        .chart-wrapper { height: 280px; }
        .chart-container { padding: 12px; margin-bottom: 15px; }
        .chart-container h2 { font-size: 16px; margin-bottom: 15px; }
    }

    /* Very Small Mobile */
    @media screen and (max-width: 360px) {
        .chart-wrapper { height: 250px; }
        .chart-container { padding: 10px; }
    }

    /* Empty State */
    .chart-empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #888;
    }

    .chart-empty-state p:first-child {
        font-size: 48px;
        margin: 0 0 15px 0;
    }

    @media screen and (max-width: 480px) {
        .chart-empty-state { padding: 40px 15px; }
        .chart-empty-state p:first-child { font-size: 36px; }
    }
	
	
	/* ========== YEAR-OVER-YEAR SECTION ========== */
.yoy-section {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 20px;
}

.yoy-header {
    text-align: center;
    margin-bottom: 30px;
}

.yoy-header h2 {
    font-size: 28px;
    color: #333;
    margin-bottom: 8px;
}

.yoy-header p {
    color: #666;
    font-size: 16px;
}

/* Year Progress Bar */
.year-progress-bar {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 20px;
}

.progress-label {
    font-weight: 600;
    color: #555;
    font-size: 14px;
    white-space: nowrap;
}

.progress-bar-wrapper {
    flex: 1;
    height: 12px;
    background: #e0e0e0;
    border-radius: 10px;
    overflow: hidden;
}

.progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    transition: width 0.5s ease;
}

.progress-text {
    font-size: 13px;
    color: #666;
    white-space: nowrap;
}

/* Summary Cards */
.yoy-summary-cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-top: 25px;
}

.yoy-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    border-left: 4px solid;
}

.yoy-card.income-card {
    border-left-color: #4caf50;
    background: linear-gradient(135deg, #ffffff 0%, #f1f8f4 100%);
}

.yoy-card.expense-card {
    border-left-color: #f44336;
    background: linear-gradient(135deg, #ffffff 0%, #fef1f0 100%);
}

.yoy-card h4 {
    margin: 0 0 15px 0;
    font-size: 16px;
    color: #333;
}

.yoy-values {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 15px;
}

.year-value {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.year-label {
    font-size: 13px;
    color: #666;
    font-weight: 600;
}

.year-value .amount {
    font-size: 18px;
    font-weight: 700;
    color: #333;
}

.pace-indicator {
    padding: 10px;
    background: rgba(255, 255, 255, 0.8);
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    text-align: center;
}

.pace-good {
    color: #4caf50;
}

.pace-warning {
    color: #ff9800;
}

.pace-normal {
    color: #2196f3;
}

/* Responsive */
@media screen and (max-width: 768px) {
    .yoy-summary-cards {
        grid-template-columns: 1fr;
    }
    
    .year-progress-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .progress-label,
    .progress-text {
        text-align: center;
    }
}



/* Category Comparison Table */
.category-comparison-table {
    margin-top: 30px;
    background: white;
    padding: 20px;
    border-radius: 12px;
}

.table-responsive {
    overflow-x: auto;
}

.comparison-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.comparison-table thead {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.comparison-table th {
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.comparison-table tbody tr {
    border-bottom: 1px solid #e0e0e0;
    transition: background 0.2s;
}

.comparison-table tbody tr:hover {
    background: #f8f9fa;
}

.comparison-table td {
    padding: 12px 15px;
}

.category-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    margin-right: 8px;
}

/* Pace Badges */
.pace-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.pace-badge.on-pace {
    background: #e3f2fd;
    color: #2196f3;
}

.pace-badge.over-pace {
    background: #fff3e0;
    color: #ff9800;
}

.pace-badge.under-pace {
    background: #e8f5e9;
    color: #4caf50;
}

/* Change Badges */
.change-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.change-badge.increase {
    background: #ffebee;
    color: #f44336;
}

.change-badge.decrease {
    background: #e8f5e9;
    color: #4caf50;
}

.change-badge.neutral {
    background: #f5f5f5;
    color: #666;
}

/* Responsive Table */
@media screen and (max-width: 768px) {
    .comparison-table {
        font-size: 12px;
    }
    
    .comparison-table th,
    .comparison-table td {
        padding: 8px 10px;
    }
    
    .pace-badge,
    .change-badge {
        font-size: 11px;
        padding: 3px 8px;
    }
}



/* Chart Toggle Buttons */
.chart-toggle {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin: 20px 0;
}

.toggle-btn {
    padding: 10px 20px;
    border: 2px solid #e0e0e0;
    background: white;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.toggle-btn:hover {
    border-color: #667eea;
    background: #f8f9fa;
}

.toggle-btn.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-color: #667eea;
}

/* Monthly Stats Grid */
.monthly-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    border-left: 4px solid #667eea;
}

.stat-box h4 {
    margin: 0 0 15px 0;
    font-size: 14px;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-comparison {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.stat-year {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-year .year-label {
    font-size: 13px;
    color: #666;
    font-weight: 600;
}

.stat-year .stat-value {
    font-size: 16px;
    font-weight: 700;
    color: #333;
}

/* Responsive */
@media screen and (max-width: 768px) {
    .chart-toggle {
        flex-direction: column;
    }
    
    .toggle-btn {
        width: 100%;
    }
    
    .monthly-stats {
        grid-template-columns: 1fr;
    }
}


	
	
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
	
	
<!-- ========== DATE RANGE FILTER ========== -->
<div class="date-filter-container">
    <form method="GET" action="dashboard.php" class="date-filter-form">
        <div class="filter-group">
            <label for="period">📅 Period:</label>
            <select name="period" id="period" class="filter-select" onchange="toggleCustomDates()">
                <option value="today" <?php echo $filter_period === 'today' ? 'selected' : ''; ?>>Today</option>
                <option value="this_week" <?php echo $filter_period === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                <option value="last_7_days" <?php echo $filter_period === 'last_7_days' ? 'selected' : ''; ?>>Last 7 Days</option>
                <option value="this_month" <?php echo $filter_period === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                <option value="last_30_days" <?php echo $filter_period === 'last_30_days' ? 'selected' : ''; ?>>Last 30 Days</option>
                <option value="this_year" <?php echo $filter_period === 'this_year' ? 'selected' : ''; ?>>This Year</option>
                <option value="custom" <?php echo $filter_period === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
            </select>
        </div>
        
        <div id="custom-dates" class="custom-dates" style="<?php echo $filter_period === 'custom' ? 'display: flex;' : 'display: none;'; ?>">
            <div class="filter-group">
                <label for="start_date">From:</label>
                <input type="date" name="start_date" id="start_date" class="filter-date" 
                       value="<?php echo $filter_period === 'custom' ? $custom_start : ''; ?>">
            </div>
            
            <div class="filter-group">
                <label for="end_date">To:</label>
                <input type="date" name="end_date" id="end_date" class="filter-date" 
                       value="<?php echo $filter_period === 'custom' ? $custom_end : ''; ?>">
            </div>
        </div>
        
        <button type="submit" class="filter-btn">Apply Filter</button>
        
        <?php if ($filter_period !== 'this_month'): ?>
        <a href="dashboard.php" class="filter-reset">Reset</a>
        <?php endif; ?>
    </form>
</div>

<script>
function toggleCustomDates() {
    const periodSelect = document.getElementById('period');
    const customDates = document.getElementById('custom-dates');
    
    if (periodSelect.value === 'custom') {
        customDates.style.display = 'flex';
    } else {
        customDates.style.display = 'none';
    }
}
</script>

<style>
/* ========== DATE FILTER STYLING ========== */
.date-filter-container {
    max-width: 1400px;
    margin: 20px auto;
    padding: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.date-filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: flex-end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.filter-group label {
    font-size: 13px;
    font-weight: 600;
    color: #555;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-select,
.filter-date {
    padding: 10px 14px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #333;
    background: white;
    transition: all 0.2s;
    min-width: 180px;
}

.filter-select:hover,
.filter-date:hover {
    border-color: #2196f3;
}

.filter-select:focus,
.filter-date:focus {
    outline: none;
    border-color: #2196f3;
    box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
}

.custom-dates {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 24px;
    background: #2196f3;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-btn:hover {
    background: #1976d2;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
}

.filter-btn:active {
    transform: translateY(0);
}

.filter-reset {
    padding: 10px 20px;
    background: #f5f5f5;
    color: #666;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-reset:hover {
    background: #e0e0e0;
    border-color: #bdbdbd;
}

/* ========== RESPONSIVE DESIGN ========== */
@media screen and (max-width: 768px) {
    .date-filter-container {
        padding: 15px;
        margin: 10px;
    }
    
    .date-filter-form {
        gap: 12px;
    }
    
    .filter-select,
    .filter-date {
        min-width: 100%;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .custom-dates {
        width: 100%;
    }
    
    .filter-btn,
    .filter-reset {
        width: 100%;
        justify-content: center;
    }
}

@media screen and (max-width: 480px) {
    .date-filter-container {
        padding: 12px;
        margin: 8px;
    }
    
    .filter-group label {
        font-size: 12px;
    }
    
    .filter-select,
    .filter-date,
    .filter-btn,
    .filter-reset {
        font-size: 13px;
        padding: 8px 12px;
    }
}
</style>

<!-- ========== END: DATE FILTER ========== -->


    
    <div class="dashboard-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! 👋</h1>
            <p class="subtitle">Here's your financial overview for <?php echo date('F Y'); ?></p>
        </div>
        
        <!-- Summary Cards - Interactive and Clickable -->
        <div class="summary-cards">
            <a href="transactions.php?type=income" class="card card-income" style="text-decoration: none; color: inherit;">
                <div class="card-icon">📈</div>
                <div class="card-content">
                    <h3>Total Income</h3>
                    <p class="card-amount">£<?php echo number_format($total_income, 2); ?></p>
                    <span class="card-label">This month • Click to view details</span>
                </div>
            </a>
            
            <a href="transactions.php?type=expense" class="card card-expense" style="text-decoration: none; color: inherit;">
                <div class="card-icon">📉</div>
                <div class="card-content">
                    <h3>Total Expenses</h3>
                    <p class="card-amount">£<?php echo number_format($total_expenses, 2); ?></p>
                    <span class="card-label">
                        <?php if ($expense_change > 0): ?>
                            <span style="color: #f44336;">↑ <?php echo number_format($expense_change, 1); ?>% vs last month</span>
                        <?php elseif ($expense_change < 0): ?>
                            <span style="color: #4caf50;">↓ <?php echo number_format(abs($expense_change), 1); ?>% vs last month</span>
                        <?php else: ?>
                            Same as last month
                        <?php endif; ?>
                        • Click to view details
                    </span>
                </div>
            </a>
            
            <a href="transactions.php" class="card card-balance" style="text-decoration: none; color: inherit;">
                <div class="card-icon">💰</div>
                <div class="card-content">
                    <h3>Net Balance</h3>
                    <p class="card-amount" style="color: <?php echo $balance >= 0 ? '#4caf50' : '#f44336'; ?>">
                        £<?php echo number_format($balance, 2); ?>
                    </p>
                    <span class="card-label">Income - Expenses • Click to view all</span>
                </div>
            </a>
            
            <a href="transactions.php" class="card card-transactions" style="text-decoration: none; color: inherit;">
    <div class="card-icon">📊</div>
    <div class="card-content">
        <h3>Transactions</h3>
        <p class="card-amount"><?php echo $period_transaction_count; ?></p>
        <span class="card-label"><?php echo $period_transaction_count == 1 ? 'transaction' : 'transactions'; ?> this period • Click to manage</span>
    </div>
</a>

        </div>
		
		
		<!-- AI Insights Card -->
<?php
// Decide mood class based on balance and savings rate
$aiMoodClass = 'ai-insights--neutral';
if ($balance > 0 && $savings_rate >= 20) {
    $aiMoodClass = 'ai-insights--positive';
} elseif ($balance < 0 || $savings_rate < 0) {
    $aiMoodClass = 'ai-insights--danger';
} elseif ($savings_rate < 10) {
    $aiMoodClass = 'ai-insights--warning';
}
?>

<!-- AI Insights Card -->
<div style="margin-bottom: 20px;">
<div class="ai-insights-card-wrapper <?php echo $aiMoodClass; ?>">
    <?php if ($aiInsightsData): ?>
        <div class="card ai-insights-card">
            <div class="card-header">
                <h3>🧠 AI Financial Insights</h3>
                <?php if ($aiMoodClass === 'ai-insights--danger'): ?>
                    <span class="ai-badge ai-badge--danger">Overspending alert</span>
                <?php elseif ($aiMoodClass === 'ai-insights--warning'): ?>
                    <span class="ai-badge ai-badge--warning">Room for improvement</span>
                <?php elseif ($aiMoodClass === 'ai-insights--positive'): ?>
                    <span class="ai-badge ai-badge--positive">Excellent progress</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!empty($aiInsightsData['summary'])): ?>
                    <p class="ai-summary">
                        <strong><?php echo htmlspecialchars($aiInsightsData['summary']); ?></strong>
                    </p>
                <?php endif; ?>
                <?php if (!empty($aiInsightsData['bullets'])): ?>
                    <ul class="ai-insights-list">
                        <?php foreach ($aiInsightsData['bullets'] as $bullet): ?>
                            <li><?php echo htmlspecialchars($bullet); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">
                        AI did not return detailed suggestions for this period. Try changing the date range or adding more transactions.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card ai-insights-card ai-insights-card--empty">
            <div class="card-header">
                <h3>🧠 AI Financial Insights</h3>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    AI insights will appear here once there is enough data and the AI service is available.
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
</div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="add_transaction.php?type=income" class="btn btn-success">
                ➕ Add Income
            </a>
            <a href="add_transaction.php?type=expense" class="btn btn-danger">
                ➖ Add Expense
            </a>
            <a href="transactions.php" class="btn btn-primary">
                📋 View All Transactions
            </a>
        </div>
        
        
		
		<!-- ========== QUICK STATS CARDS ========== -->
<div class="stats-container">
    <h1>💰 Financial Dashboard - <?php echo htmlspecialchars($period_label); ?></h1>
    <p style="color: #666; margin-bottom: 30px;">
        <?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>
    </p>
    
    <div class="stats-grid">
        <!-- Card 1: Total Income -->
        <div class="stat-card stat-income">
            <div class="stat-icon">💵</div>
            <div class="stat-content">
                <h3>Total Income</h3>
                <p class="stat-value">£<?php echo number_format($total_income, 2); ?></p>
                <?php if ($income_change != 0): ?>
                    <p class="stat-change <?php echo $income_change >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $income_change >= 0 ? '↑' : '↓'; ?> 
                        <?php echo abs(number_format($income_change, 1)); ?>% 
                        vs previous period
                    </p>
                <?php else: ?>
                    <p class="stat-change neutral">No previous data</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Card 2: Total Expenses -->
        <div class="stat-card stat-expense">
            <div class="stat-icon">💸</div>
            <div class="stat-content">
                <h3>Total Expenses</h3>
                <p class="stat-value">£<?php echo number_format($total_expenses, 2); ?></p>
                <?php if ($expense_change != 0): ?>
                    <p class="stat-change <?php echo $expense_change <= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo $expense_change >= 0 ? '↑' : '↓'; ?> 
                        <?php echo abs(number_format($expense_change, 1)); ?>% 
                        vs previous period
                    </p>
                <?php else: ?>
                    <p class="stat-change neutral">No previous data</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Card 3: Net Balance -->
        <div class="stat-card stat-balance">
            <div class="stat-icon"><?php echo $balance >= 0 ? '✅' : '⚠️'; ?></div>
            <div class="stat-content">
                <h3>Net Balance</h3>
                <p class="stat-value <?php echo $balance >= 0 ? 'positive-balance' : 'negative-balance'; ?>">
                    £<?php echo number_format($balance, 2); ?>
                </p>
                <p class="stat-change neutral">
                    <?php echo $balance >= 0 ? 'Surplus' : 'Deficit'; ?>
                </p>
            </div>
        </div>
        
        <!-- Card 4: Largest Expense -->
        <div class="stat-card stat-largest">
            <div class="stat-icon">🏆</div>
            <div class="stat-content">
                <h3>Largest Expense</h3>
                <?php if ($largest_expense): ?>
                    <p class="stat-value">£<?php echo number_format($largest_expense['amount'], 2); ?></p>
                    <p class="stat-change neutral">
                        <?php echo htmlspecialchars($largest_expense['description']); ?>
                    </p>
                <?php else: ?>
                    <p class="stat-value">£0.00</p>
                    <p class="stat-change neutral">No expenses yet</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Card 5: Transaction Count -->
        <div class="stat-card stat-count">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
                <h3>Transactions</h3>
                <p class="stat-value"><?php echo $period_transaction_count; ?></p>
                <p class="stat-change neutral">
                    <?php echo $period_transaction_count == 1 ? 'transaction' : 'transactions'; ?> this period
                </p>
            </div>
        </div>
        
        <!-- Card 6: Average Daily Spending -->
        <div class="stat-card stat-average">
            <div class="stat-icon">📈</div>
            <div class="stat-content">
                <h3>Daily Average</h3>
                <p class="stat-value">£<?php echo number_format($avg_daily_spending, 2); ?></p>
                <p class="stat-change neutral">
                    Average spending per day
                </p>
            </div>
        </div>
        
        <!-- Card 7: Savings Rate -->
        <div class="stat-card stat-savings">
            <div class="stat-icon"><?php echo $savings_rate >= 20 ? '🌟' : ($savings_rate >= 0 ? '💰' : '😰'); ?></div>
            <div class="stat-content">
                <h3>Savings Rate</h3>
                <p class="stat-value <?php echo $savings_rate >= 0 ? 'positive-balance' : 'negative-balance'; ?>">
                    <?php echo number_format($savings_rate, 1); ?>%
                </p>
                <p class="stat-change neutral">
                    <?php 
                    if ($savings_rate >= 20) {
                        echo 'Excellent! 🎉';
                    } elseif ($savings_rate >= 10) {
                        echo 'Good job! 👍';
                    } elseif ($savings_rate >= 0) {
                        echo 'Keep it up! 💪';
                    } else {
                        echo 'Overspending 🚨';
                    }
                    ?>
                </p>
            </div>
        </div>
        
        <!-- Card 8: Budget Status (if any active budgets) -->
        <?php if (count($budgets_with_spending) > 0): ?>
        <div class="stat-card stat-budget">
            <div class="stat-icon">🎯</div>
            <div class="stat-content">
                <h3>Active Budgets</h3>
                <p class="stat-value"><?php echo count($budgets_with_spending); ?></p>
                <p class="stat-change neutral">
                    <?php 
                    $over_budget = 0;
                    foreach ($budgets_with_spending as $b) {
                        if ($b['spent'] > $b['budget_amount']) $over_budget++;
                    }
                    if ($over_budget > 0) {
                        echo "{$over_budget} over budget";
                    } else {
                        echo "All on track ✅";
                    }
                    ?>
                </p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* ========== QUICK STATS CARDS STYLING ========== */
.stats-container {
    max-width: 1400px;
    margin: 0 auto 40px;
    padding: 20px;
}

.stats-container h1 {
    margin-bottom: 10px;
    color: #333;
    font-size: 28px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    display: flex;
    align-items: flex-start;
    gap: 16px;
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
}

/* Card Color Variations */
.stat-income {
    border-left-color: #4caf50;
    background: linear-gradient(135deg, #ffffff 0%, #f1f8f4 100%);
}

.stat-expense {
    border-left-color: #f44336;
    background: linear-gradient(135deg, #ffffff 0%, #fef1f0 100%);
}

.stat-balance {
    border-left-color: #2196f3;
    background: linear-gradient(135deg, #ffffff 0%, #e3f2fd 100%);
}

.stat-largest {
    border-left-color: #ff9800;
    background: linear-gradient(135deg, #ffffff 0%, #fff3e0 100%);
}

.stat-count {
    border-left-color: #9c27b0;
    background: linear-gradient(135deg, #ffffff 0%, #f3e5f5 100%);
}

.stat-average {
    border-left-color: #00bcd4;
    background: linear-gradient(135deg, #ffffff 0%, #e0f7fa 100%);
}

.stat-savings {
    border-left-color: #8bc34a;
    background: linear-gradient(135deg, #ffffff 0%, #f1f8e9 100%);
}

.stat-budget {
    border-left-color: #673ab7;
    background: linear-gradient(135deg, #ffffff 0%, #ede7f6 100%);
}

.stat-icon {
    font-size: 40px;
    line-height: 1;
    flex-shrink: 0;
}

.stat-content {
    flex: 1;
}

.stat-content h3 {
    margin: 0 0 8px 0;
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #666;
}

.stat-value {
    margin: 0 0 8px 0;
    font-size: 28px;
    font-weight: 700;
    color: #333;
    line-height: 1.2;
}

.stat-change {
    margin: 0;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 4px;
}

.stat-change.positive {
    color: #4caf50;
}

.stat-change.negative {
    color: #f44336;
}

.stat-change.neutral {
    color: #666;
}

.positive-balance {
    color: #4caf50 !important;
}

.negative-balance {
    color: #f44336 !important;
}

/* ========== RESPONSIVE DESIGN ========== */
@media screen and (max-width: 768px) {
    .stats-container {
        padding: 10px;
    }
    
    .stats-container h1 {
        font-size: 22px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .stat-card {
        padding: 16px;
    }
    
    .stat-icon {
        font-size: 32px;
    }
    
    .stat-value {
        font-size: 24px;
    }
    
    .stat-content h3 {
        font-size: 12px;
    }
    
    .stat-change {
        font-size: 12px;
    }
}

@media screen and (min-width: 769px) and (max-width: 1024px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media screen and (min-width: 1025px) {
    .stats-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

/* ========== PRINT STYLES ========== */
@media print {
    .stat-card {
        page-break-inside: avoid;
        box-shadow: none;
        border: 1px solid #ddd;
    }
    
    .stat-card:hover {
        transform: none;
    }
}
</style>

<!-- ========== END: QUICK STATS CARDS ========== -->



        <!-- ========== NEW: SPENDING BREAKDOWN CHART ========== -->
        <?php if (count($spending_by_category) > 0): ?>
        <div class="chart-container">
            <h2>📊 Spending Breakdown</h2>
            <div class="chart-wrapper">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categoryData = <?php echo json_encode($spending_by_category); ?>;
            
            if (!categoryData || categoryData.length === 0) return;
            
            const labels = categoryData.map(item => item.category_name);
            const amounts = categoryData.map(item => parseFloat(item.total));
            const colors = categoryData.map(item => item.color || '#6c757d');
            const total = amounts.reduce((sum, val) => sum + val, 0);
            
            const isMobile = window.innerWidth <= 480;
            const ctx = document.getElementById('categoryChart');
            if (!ctx) return;
            
            const categoryChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: amounts,
                        backgroundColor: colors,
                        borderColor: '#fff',
                        borderWidth: 2,
                        hoverBorderWidth: 3,
                        hoverBorderColor: '#333'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: isMobile ? 'bottom' : 'right',
                            labels: {
                                padding: isMobile ? 10 : 15,
                                font: { size: isMobile ? 11 : 13 },
                                boxWidth: isMobile ? 12 : 15,
                                boxHeight: isMobile ? 12 : 15,
                                generateLabels: function(chart) {
                                    const data = chart.data;
                                    if (data.labels.length && data.datasets.length) {
                                        return data.labels.map((label, i) => {
                                            const value = data.datasets[0].data[i];
                                            const percentage = ((value / total) * 100).toFixed(1);
                                            let displayLabel = label;
                                            if (isMobile && label.length > 12) {
                                                displayLabel = label.substring(0, 12) + '...';
                                            }
                                            return {
                                                text: displayLabel + ' (' + percentage + '%)',
                                                fillStyle: colors[i],
                                                hidden: false,
                                                index: i
                                            };
                                        });
                                    }
                                    return [];
                                }
                            }
                        },
                        tooltip: {
                            enabled: true,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: isMobile ? 10 : 12,
                            titleFont: { size: isMobile ? 13 : 14, weight: 'bold' },
                            bodyFont: { size: isMobile ? 12 : 13 },
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed;
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': £' + value.toFixed(2) + ' (' + percentage + '%)';
                                }
                            }
                        },
                        title: { display: false }
                    },
                    interaction: { intersect: false, mode: 'index' },
                    animation: { animateRotate: true, animateScale: true },
                    cutout: isMobile ? '50%' : '60%'
                }
            });
            
            // Auto-resize on screen rotation/window resize (with safety checks)
let resizeTimeout;
// Universal safe resize handler
window.addEventListener('resize', function() {
    const isMobile = window.innerWidth <= 480;
    
    // Update all charts safely
    setTimeout(function() {
        if (typeof categoryChart !== 'undefined' && categoryChart) {
            try { categoryChart.resize(); } catch(e) {}
        }
        if (typeof trendsChart !== 'undefined' && trendsChart) {
            try { trendsChart.resize(); } catch(e) {}
        }
        if (typeof balanceChart !== 'undefined' && balanceChart) {
            try { balanceChart.resize(); } catch(e) {}
        }
    }, 250);
});


        });
        </script>

        <?php else: ?>
        <!-- Empty State -->
        <div class="chart-container">
            <h2>📊 Spending Breakdown</h2>
            <div class="chart-empty-state">
                <p>📊</p>
                <p style="font-size: 16px; font-weight: 600; margin: 10px 0;">No spending data yet</p>
                <p style="font-size: 14px; color: #888;">Add some expenses to see your spending breakdown!</p>
            </div>
        </div>
        <?php endif; ?>
        <!-- ========== END: SPENDING BREAKDOWN CHART ========== -->
        
		
		
		<!-- ========== CHART 2: INCOME VS EXPENSE TRENDS ========== -->
<?php if (count($monthly_trends) > 0): ?>
<div class="chart-container">
    <h2>📈 Income vs Expense Trends - <?php echo htmlspecialchars($period_label); ?></h2>
    <div class="chart-wrapper" style="height: 320px;">
        <canvas id="trendsChart"></canvas>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trendsData = <?php echo json_encode($monthly_trends); ?>;
    
    if (!trendsData || trendsData.length === 0) return;
    
    const months = trendsData.map(item => item.month_label);
    const incomeData = trendsData.map(item => parseFloat(item.income));
    const expenseData = trendsData.map(item => parseFloat(item.expense));
    
    const isMobile = window.innerWidth <= 480;
    const ctx = document.getElementById('trendsChart');
    if (!ctx) return;
    
    const trendsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Income',
                    data: incomeData,
                    backgroundColor: 'rgba(76, 175, 80, 0.8)',
                    borderColor: '#4caf50',
                    borderWidth: 2,
                    hoverBackgroundColor: 'rgba(76, 175, 80, 1)'
                },
                {
                    label: 'Expenses',
                    data: expenseData,
                    backgroundColor: 'rgba(244, 67, 54, 0.8)',
                    borderColor: '#f44336',
                    borderWidth: 2,
                    hoverBackgroundColor: 'rgba(244, 67, 54, 1)'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: isMobile ? 'bottom' : 'top',
                    labels: {
                        padding: isMobile ? 10 : 15,
                        font: { size: isMobile ? 11 : 13 },
                        boxWidth: 15,
                        boxHeight: 15
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: isMobile ? 10 : 12,
                    titleFont: { size: isMobile ? 13 : 14, weight: 'bold' },
                    bodyFont: { size: isMobile ? 12 : 13 },
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': £' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { size: isMobile ? 10 : 12 },
                        maxRotation: isMobile ? 45 : 0,
                        minRotation: isMobile ? 45 : 0
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                    ticks: {
                        font: { size: isMobile ? 10 : 12 },
                        callback: function(value) {
                            return '£' + value.toFixed(0);
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
    
    // Handle window resize
    let resizeTimeout;
    // Universal safe resize handler
window.addEventListener('resize', function() {
    const isMobile = window.innerWidth <= 480;
    
    // Update all charts safely
    setTimeout(function() {
        if (typeof categoryChart !== 'undefined' && categoryChart) {
            try { categoryChart.resize(); } catch(e) {}
        }
        if (typeof trendsChart !== 'undefined' && trendsChart) {
            try { trendsChart.resize(); } catch(e) {}
        }
        if (typeof balanceChart !== 'undefined' && balanceChart) {
            try { balanceChart.resize(); } catch(e) {}
        }
    }, 250);
});

});
</script>

<?php else: ?>
<div class="chart-container">
    <h2>📈 Income vs Expense Trends</h2>
    <div class="chart-empty-state">
        <p>📈</p>
        <p style="font-size: 16px; font-weight: 600; margin: 10px 0;">Not enough data yet</p>
        <p style="font-size: 14px; color: #888;">Add transactions over multiple months to see trends!</p>
    </div>
</div>
<?php endif; ?>
<!-- ========== END: INCOME VS EXPENSE TRENDS ========== -->


<!-- ========== CHART 3: DAILY BALANCE TRAJECTORY ========== -->
<?php if (count($daily_balance) > 0): ?>
<div class="chart-container">
    <h2>💰 Daily Balance Trajectory - <?php echo htmlspecialchars($period_label); ?></h2>
    <div class="chart-wrapper" style="height: 300px;">
        <canvas id="balanceChart"></canvas>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const balanceData = <?php echo json_encode($daily_balance); ?>;
    
    if (!balanceData || balanceData.length === 0) return;
    
    const dates = balanceData.map(item => item.date_label);
    const balances = balanceData.map(item => parseFloat(item.balance));
    
    // Determine if trend is positive or negative
    const firstBalance = balances[0];
    const lastBalance = balances[balances.length - 1];
    const isPositiveTrend = lastBalance >= firstBalance;
    
    const isMobile = window.innerWidth <= 480;
    const ctx = document.getElementById('balanceChart');
    if (!ctx) return;
    
    const balanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Cumulative Balance',
                data: balances,
                borderColor: isPositiveTrend ? '#4caf50' : '#f44336',
                backgroundColor: isPositiveTrend ? 'rgba(76, 175, 80, 0.1)' : 'rgba(244, 67, 54, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: isMobile ? 0 : 3,
                pointHoverRadius: isMobile ? 5 : 6,
                pointBackgroundColor: isPositiveTrend ? '#4caf50' : '#f44336',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: isMobile ? 10 : 12,
                    titleFont: { size: isMobile ? 13 : 14, weight: 'bold' },
                    bodyFont: { size: isMobile ? 12 : 13 },
                    callbacks: {
                        label: function(context) {
                            return 'Balance: £' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { size: isMobile ? 9 : 11 },
                        maxRotation: isMobile ? 45 : 0,
                        minRotation: isMobile ? 45 : 0,
                        autoSkip: true,
                        maxTicksLimit: isMobile ? 8 : 15
                    }
                },
                y: {
                    beginAtZero: false,
                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                    ticks: {
                        font: { size: isMobile ? 10 : 12 },
                        callback: function(value) {
                            return '£' + value.toFixed(0);
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
    
    // Handle window resize
    let resizeTimeout;
    // Universal safe resize handler
window.addEventListener('resize', function() {
    const isMobile = window.innerWidth <= 480;
    
    // Update all charts safely
    setTimeout(function() {
        if (typeof categoryChart !== 'undefined' && categoryChart) {
            try { categoryChart.resize(); } catch(e) {}
        }
        if (typeof trendsChart !== 'undefined' && trendsChart) {
            try { trendsChart.resize(); } catch(e) {}
        }
        if (typeof balanceChart !== 'undefined' && balanceChart) {
            try { balanceChart.resize(); } catch(e) {}
        }
    }, 250);
});

});
</script>

<?php else: ?>
<div class="chart-container">
    <h2>💰 Daily Balance Trajectory</h2>
    <div class="chart-empty-state">
        <p>💰</p>
        <p style="font-size: 16px; font-weight: 600; margin: 10px 0;">Not enough data yet</p>
        <p style="font-size: 14px; color: #888;">Add daily transactions to track your balance!</p>
    </div>
</div>
<?php endif; ?>
<!-- ========== END: DAILY BALANCE TRAJECTORY ========== -->

	

<!-- ========== YEAR-OVER-YEAR COMPARISON SECTION ========== -->
<div class="yoy-section">
    <div class="yoy-header">
        <h2>📊 Year-over-Year Analysis</h2>
        <p>Compare <?php echo $current_year; ?> vs <?php echo $previous_year; ?> financial performance</p>
    </div>
    
    <!-- Chart 1: Income vs Expenses Comparison -->
    <div class="chart-container">
        <h2>💰 Income vs Expenses: <?php echo $previous_year; ?> vs <?php echo $current_year; ?></h2>
        
        <!-- Progress Indicator -->
        <div class="year-progress-bar">
            <span class="progress-label"><?php echo $current_year; ?> Progress:</span>
            <div class="progress-bar-wrapper">
                <div class="progress-bar-fill" style="width: <?php echo round($year_progress, 1); ?>%;"></div>
            </div>
            <span class="progress-text"><?php echo $days_into_year; ?> of <?php echo $days_in_year; ?> days (<?php echo round($year_progress, 1); ?>%)</span>
        </div>
        
        <!-- Chart -->
        <div class="chart-wrapper" style="height: 400px;">
            <canvas id="yoyComparisonChart"></canvas>
        </div>
        
        <!-- Summary Cards -->
        <div class="yoy-summary-cards">
            <div class="yoy-card income-card">
                <h4>📈 Income Comparison</h4>
                <div class="yoy-values">
                    <div class="year-value">
                        <span class="year-label"><?php echo $previous_year; ?>:</span>
                        <span class="amount">£<?php echo number_format($previous_year_income, 2); ?></span>
                    </div>
                    <div class="year-value">
                        <span class="year-label"><?php echo $current_year; ?> (YTD):</span>
                        <span class="amount">£<?php echo number_format($current_year_income, 2); ?></span>
                    </div>
                </div>
                <div class="pace-indicator">
                    <?php if ($current_year_income > $expected_income): ?>
                        <span class="pace-good">✅ Ahead of last year's pace by £<?php echo number_format($current_year_income - $expected_income, 2); ?></span>
                    <?php elseif ($current_year_income < $expected_income): ?>
                        <span class="pace-warning">⚠️ Behind last year's pace by £<?php echo number_format($expected_income - $current_year_income, 2); ?></span>
                    <?php else: ?>
                        <span class="pace-normal">📊 On pace with last year</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="yoy-card expense-card">
                <h4>💸 Expense Comparison</h4>
                <div class="yoy-values">
                    <div class="year-value">
                        <span class="year-label"><?php echo $previous_year; ?>:</span>
                        <span class="amount">£<?php echo number_format($previous_year_expenses, 2); ?></span>
                    </div>
                    <div class="year-value">
                        <span class="year-label"><?php echo $current_year; ?> (YTD):</span>
                        <span class="amount">£<?php echo number_format($current_year_expenses, 2); ?></span>
                    </div>
                </div>
                <div class="pace-indicator">
                    <?php if ($current_year_expenses < $expected_expenses): ?>
                        <span class="pace-good">✅ Spending less than last year's pace by £<?php echo number_format($expected_expenses - $current_year_expenses, 2); ?></span>
                    <?php elseif ($current_year_expenses > $expected_expenses): ?>
                        <span class="pace-warning">⚠️ Spending more than last year's pace by £<?php echo number_format($current_year_expenses - $expected_expenses, 2); ?></span>
                    <?php else: ?>
                        <span class="pace-normal">📊 On pace with last year</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Chart 2: Category Spending Comparison -->
<div class="chart-container" style="margin-top: 40px;">
    <h2>📂 Category Spending: <?php echo $previous_year; ?> vs <?php echo $current_year; ?></h2>
    <p style="text-align: center; color: #666; font-size: 14px; margin-bottom: 20px;">
        Top spending categories compared year-over-year
    </p>
    
    <?php if (count($category_comparison) > 0): ?>
        <!-- Chart -->
        <div class="chart-wrapper" style="height: 500px;">
            <canvas id="categoryComparisonChart"></canvas>
        </div>
        
        <!-- Detailed Category Table -->
        <div class="category-comparison-table">
            <h3 style="margin: 30px 0 15px 0; font-size: 18px; color: #333;">📊 Detailed Breakdown</h3>
            <div class="table-responsive">
                <table class="comparison-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th><?php echo $previous_year; ?></th>
                            <th><?php echo $current_year; ?> (YTD)</th>
                            <th>Expected (YTD)</th>
                            <th>Pace</th>
                            <th>Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($category_comparison as $cat): ?>
                        <tr>
                            <td>
                                <span class="category-dot" style="background-color: <?php echo $cat['color']; ?>;"></span>
                                <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                            </td>
                            <td>£<?php echo number_format($cat['prev_year'], 2); ?></td>
                            <td>£<?php echo number_format($cat['current_year'], 2); ?></td>
                            <td>£<?php echo number_format($cat['expected'], 2); ?></td>
                            <td>
                                <?php if (abs($cat['pace_diff']) < 10): ?>
                                    <span class="pace-badge on-pace">📊 On Pace</span>
                                <?php elseif ($cat['pace_diff'] > 0): ?>
                                    <span class="pace-badge over-pace">⚠️ Over (£<?php echo number_format(abs($cat['pace_diff']), 0); ?>)</span>
                                <?php else: ?>
                                    <span class="pace-badge under-pace">✅ Under (£<?php echo number_format(abs($cat['pace_diff']), 0); ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($cat['change_percent'] > 5): ?>
                                    <span class="change-badge increase">↑ <?php echo number_format($cat['change_percent'], 0); ?>%</span>
                                <?php elseif ($cat['change_percent'] < -5): ?>
                                    <span class="change-badge decrease">↓ <?php echo number_format(abs($cat['change_percent']), 0); ?>%</span>
                                <?php else: ?>
                                    <span class="change-badge neutral">→ <?php echo number_format($cat['change_percent'], 0); ?>%</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="chart-empty-state">
            <p style="font-size: 48px;">📂</p>
            <p style="font-size: 16px; font-weight: 600; margin: 10px 0;">No category data available</p>
            <p style="font-size: 14px; color: #888;">Add expense transactions to see category comparisons!</p>
        </div>
    <?php endif; ?>
</div>



<!-- Chart 3: Monthly Trend Comparison -->
<div class="chart-container" style="margin-top: 40px;">
    <h2>📈 Monthly Trend: <?php echo $previous_year; ?> vs <?php echo $current_year; ?></h2>
    <p style="text-align: center; color: #666; font-size: 14px; margin-bottom: 20px;">
        Track your spending patterns month-by-month
    </p>
    
    <!-- Toggle between Income and Expenses -->
    <div class="chart-toggle">
        <button class="toggle-btn active" data-chart="expenses" onclick="toggleMonthlyChart('expenses')">
            💸 Expenses
        </button>
        <button class="toggle-btn" data-chart="income" onclick="toggleMonthlyChart('income')">
            💰 Income
        </button>
        <button class="toggle-btn" data-chart="both" onclick="toggleMonthlyChart('both')">
            📊 Both
        </button>
    </div>
    
    <!-- Chart -->
    <div class="chart-wrapper" style="height: 400px; margin-top: 20px;">
        <canvas id="monthlyTrendChart"></canvas>
    </div>
    
    <!-- Summary Stats -->
    <div class="monthly-stats">
        <div class="stat-box">
            <h4>Average Monthly Expense</h4>
            <div class="stat-comparison">
                <div class="stat-year">
                    <span class="year-label"><?php echo $previous_year; ?>:</span>
                    <span class="stat-value">
                        £<?php echo number_format($previous_year_expenses / 12, 2); ?>
                    </span>
                </div>
                <div class="stat-year">
                    <span class="year-label"><?php echo $current_year; ?>:</span>
                    <span class="stat-value">
                        £<?php 
                        $months_so_far = $current_month_num;
                        echo number_format($current_year_expenses / max($months_so_far, 1), 2); 
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="stat-box">
            <h4>Average Monthly Income</h4>
            <div class="stat-comparison">
                <div class="stat-year">
                    <span class="year-label"><?php echo $previous_year; ?>:</span>
                    <span class="stat-value">
                        £<?php echo number_format($previous_year_income / 12, 2); ?>
                    </span>
                </div>
                <div class="stat-year">
                    <span class="year-label"><?php echo $current_year; ?>:</span>
                    <span class="stat-value">
                        £<?php echo number_format($current_year_income / max($months_so_far, 1), 2); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="stat-box">
            <h4>Best Month (Lowest Expenses)</h4>
            <div class="stat-comparison">
                <?php
                // Find best month in previous year
                $prev_best = PHP_FLOAT_MAX;
                $prev_best_month = '';
                foreach ($prev_year_monthly as $m) {
                    if (floatval($m['expenses']) < $prev_best && floatval($m['expenses']) > 0) {
                        $prev_best = floatval($m['expenses']);
                        $prev_best_month = $m['month_label'];
                    }
                }
                
                // Find best month in current year
                $current_best = PHP_FLOAT_MAX;
                $current_best_month = '';
                foreach ($current_year_monthly as $m) {
                    if (floatval($m['expenses']) < $current_best && floatval($m['expenses']) > 0) {
                        $current_best = floatval($m['expenses']);
                        $current_best_month = $m['month_label'];
                    }
                }
                ?>
                <div class="stat-year">
                    <span class="year-label"><?php echo $previous_year; ?>:</span>
                    <span class="stat-value">
                        <?php echo $prev_best_month ? $prev_best_month . ' (£' . number_format($prev_best, 2) . ')' : 'N/A'; ?>
                    </span>
                </div>
                <div class="stat-year">
                    <span class="year-label"><?php echo $current_year; ?>:</span>
                    <span class="stat-value">
                        <?php echo $current_best_month ? $current_best_month . ' (£' . number_format($current_best, 2) . ')' : 'N/A'; ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="stat-box">
            <h4>Worst Month (Highest Expenses)</h4>
            <div class="stat-comparison">
                <?php
                // Find worst month in previous year
                $prev_worst = 0;
                $prev_worst_month = '';
                foreach ($prev_year_monthly as $m) {
                    if (floatval($m['expenses']) > $prev_worst) {
                        $prev_worst = floatval($m['expenses']);
                        $prev_worst_month = $m['month_label'];
                    }
                }
                
                // Find worst month in current year
                $current_worst = 0;
                $current_worst_month = '';
                foreach ($current_year_monthly as $m) {
                    if (floatval($m['expenses']) > $current_worst) {
                        $current_worst = floatval($m['expenses']);
                        $current_worst_month = $m['month_label'];
                    }
                }
                ?>
                <div class="stat-year">
                    <span class="year-label"><?php echo $previous_year; ?>:</span>
                    <span class="stat-value">
                        <?php echo $prev_worst_month ? $prev_worst_month . ' (£' . number_format($prev_worst, 2) . ')' : 'N/A'; ?>
                    </span>
                </div>
                <div class="stat-year">
                    <span class="year-label"><?php echo $current_year; ?>:</span>
                    <span class="stat-value">
                        <?php echo $current_worst_month ? $current_worst_month . ' (£' . number_format($current_worst, 2) . ')' : 'N/A'; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>




	
		
<!-- ========== ENHANCED BUDGET PROGRESS WIDGET ========== -->
<?php if (count($budgets_with_spending) > 0): ?>
<div class="budget-insights-container">
    <div class="budget-header">
        <h2>💰 Budget Overview - <?php echo date('F Y'); ?></h2>
        <div class="budget-summary">
            <?php 
            $total_budgeted = 0;
            $total_spent = 0;
            $over_budget_count = 0;
            $on_track_count = 0;

            foreach ($budgets_with_spending as $budget) {
                $total_budgeted += $budget['budget_amount'];
                $total_spent += $budget['spent'];
                $percentage = ($budget['spent'] / $budget['budget_amount']) * 100;

                if ($percentage > 100) {
                    $over_budget_count++;
                } elseif ($percentage >= 80) {
                    $on_track_count++;
                }
            }

            $overall_percentage = $total_budgeted > 0 ? ($total_spent / $total_budgeted) * 100 : 0;
            ?>

            <div class="budget-total">
                <span class="budget-total-label">Total Budget Progress</span>
                <span class="budget-total-value">
                    £<?php echo number_format($total_spent, 2); ?> / £<?php echo number_format($total_budgeted, 2); ?>
                    <span class="budget-percentage" style="color: <?php echo $overall_percentage > 100 ? '#f44336' : ($overall_percentage >= 80 ? '#ff9800' : '#4caf50'); ?>">
                        (<?php echo number_format($overall_percentage, 1); ?>%)
                    </span>
                </span>
            </div>

            <div class="budget-stats">
                <?php if ($over_budget_count > 0): ?>
                    <span class="budget-stat-badge danger">⚠️ <?php echo $over_budget_count; ?> over budget</span>
                <?php endif; ?>

                <?php if ($on_track_count > 0): ?>
                    <span class="budget-stat-badge warning">🔔 <?php echo $on_track_count; ?> near limit</span>
                <?php endif; ?>

                <?php if ($over_budget_count === 0 && $on_track_count === 0): ?>
                    <span class="budget-stat-badge success">✅ All budgets on track!</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="budget-grid">
        <?php foreach ($budgets_with_spending as $budget): 
            $percentage = ($budget['spent'] / $budget['budget_amount']) * 100;
            $remaining = $budget['budget_amount'] - $budget['spent'];

            // Determine status
            if ($percentage > 100) {
                $status = 'over';
                $status_icon = '🚨';
                $status_text = 'Over Budget';
                $status_color = '#f44336';
            } elseif ($percentage >= 90) {
                $status = 'critical';
                $status_icon = '⚠️';
                $status_text = 'Critical';
                $status_color = '#ff5722';
            } elseif ($percentage >= 80) {
                $status = 'warning';
                $status_icon = '🔔';
                $status_text = 'Near Limit';
                $status_color = '#ff9800';
            } elseif ($percentage >= 50) {
                $status = 'good';
                $status_icon = '✅';
                $status_text = 'On Track';
                $status_color = '#4caf50';
            } else {
                $status = 'excellent';
                $status_icon = '🌟';
                $status_text = 'Excellent';
                $status_color = '#8bc34a';
            }
        ?>

        <div class="budget-card <?php echo $status; ?>">
            <div class="budget-card-header">
                <div class="budget-category">
                    <span class="category-color" style="background-color: <?php echo $budget['color']; ?>;"></span>
                    <span class="category-name"><?php echo htmlspecialchars($budget['category_name']); ?></span>
                </div>
                <div class="budget-status" style="color: <?php echo $status_color; ?>;">
                    <?php echo $status_icon; ?> <?php echo $status_text; ?>
                </div>
            </div>

            <div class="budget-amounts">
                <div class="budget-spent">
                    <span class="amount-label">Spent</span>
                    <span class="amount-value" style="color: <?php echo $status_color; ?>;">
                        £<?php echo number_format($budget['spent'], 2); ?>
                    </span>
                </div>
                <div class="budget-limit">
                    <span class="amount-label">Budget</span>
                    <span class="amount-value">£<?php echo number_format($budget['budget_amount'], 2); ?></span>
                </div>
                <div class="budget-remaining">
                    <span class="amount-label"><?php echo $remaining >= 0 ? 'Remaining' : 'Over By'; ?></span>
                    <span class="amount-value" style="color: <?php echo $remaining >= 0 ? '#4caf50' : '#f44336'; ?>;">
                        £<?php echo number_format(abs($remaining), 2); ?>
                    </span>
                </div>
            </div>

            <div class="budget-progress-wrapper">
                <div class="budget-progress-bar">
                    <div class="budget-progress-fill <?php echo $status; ?>" 
                         style="width: <?php echo min($percentage, 100); ?>%; background-color: <?php echo $status_color; ?>;">
                    </div>
                    <?php if ($percentage > 100): ?>
                    <div class="budget-progress-overflow" style="width: <?php echo min($percentage - 100, 100); ?>%;"></div>
                    <?php endif; ?>
                </div>
                <div class="budget-progress-label">
                    <span><?php echo number_format($percentage, 1); ?>%</span>
                    <span class="daily-rate">
                        <?php 
                        $days_in_month = date('t');
                        $current_day = date('j');
                        $expected_percentage = ($current_day / $days_in_month) * 100;
                        $pace = $percentage - $expected_percentage;

                        if (abs($pace) < 5) {
                            echo '📊 On pace';
                        } elseif ($pace > 0) {
                            echo '🔥 ' . number_format(abs($pace), 0) . '% ahead';
                        } else {
                            echo '✨ ' . number_format(abs($pace), 0) . '% below pace';
                        }
                        ?>
                    </span>
                </div>
            </div>

            <div class="budget-forecast">
                <?php
                $days_remaining = $days_in_month - $current_day;
                if ($current_day > 0 && $days_remaining > 0) {
                    $daily_average = $budget['spent'] / $current_day;
                    $projected_total = $budget['spent'] + ($daily_average * $days_remaining);
                    $projected_percentage = ($projected_total / $budget['budget_amount']) * 100;

                    if ($projected_percentage > 110) {
                        echo '<span class="forecast-warning">📈 Projected: £' . number_format($projected_total, 2) . ' (' . number_format($projected_percentage, 0) . '%)</span>';
                    } elseif ($projected_percentage > 100) {
                        echo '<span class="forecast-caution">📊 Projected: £' . number_format($projected_total, 2) . ' (' . number_format($projected_percentage, 0) . '%)</span>';
                    } else {
                        echo '<span class="forecast-good">✅ Projected: £' . number_format($projected_total, 2) . ' (' . number_format($projected_percentage, 0) . '%)</span>';
                    }
                }
                ?>
            </div>
        </div>

        <?php endforeach; ?>
    </div>

    <div class="budget-footer">
        <a href="budgets.php" class="btn btn-primary">📊 Manage Budgets</a>
        <a href="transactions.php?type=expense" class="btn btn-secondary">📝 View All Expenses</a>
    </div>
</div>

<style>
/* ========== ENHANCED BUDGET WIDGET STYLING ========== */
.budget-insights-container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 20px;
}

.budget-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    border-radius: 15px 15px 0 0;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.budget-header h2 {
    margin: 0 0 20px 0;
    font-size: 24px;
}

.budget-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.budget-total {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.budget-total-label {
    font-size: 13px;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.budget-total-value {
    font-size: 22px;
    font-weight: 700;
}

.budget-percentage {
    font-size: 16px;
    margin-left: 8px;
}

.budget-stats {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.budget-stat-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
}

.budget-stat-badge.danger {
    background: rgba(244, 67, 54, 0.3);
}

.budget-stat-badge.warning {
    background: rgba(255, 152, 0, 0.3);
}

.budget-stat-badge.success {
    background: rgba(76, 175, 80, 0.3);
}

.budget-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
    margin-top: -10px;
    padding: 30px;
    background: #f5f5f5;
}

.budget-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s;
    border-left: 4px solid;
}

.budget-card.excellent { border-left-color: #8bc34a; }
.budget-card.good { border-left-color: #4caf50; }
.budget-card.warning { border-left-color: #ff9800; }
.budget-card.critical { border-left-color: #ff5722; }
.budget-card.over { border-left-color: #f44336; }

.budget-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
}

.budget-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.budget-category {
    display: flex;
    align-items: center;
    gap: 10px;
}

.category-color {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.category-name {
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.budget-status {
    font-size: 13px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 12px;
    background: rgba(0, 0, 0, 0.05);
}

.budget-amounts {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.budget-spent,
.budget-limit,
.budget-remaining {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.amount-label {
    font-size: 11px;
    color: #888;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.amount-value {
    font-size: 16px;
    font-weight: 700;
    color: #333;
}

.budget-progress-wrapper {
    margin-bottom: 12px;
}

.budget-progress-bar {
    height: 12px;
    background: #e0e0e0;
    border-radius: 10px;
    overflow: hidden;
    position: relative;
    margin-bottom: 8px;
}

.budget-progress-fill {
    height: 100%;
    transition: width 0.5s ease;
    position: relative;
}

.budget-progress-overflow {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    background: repeating-linear-gradient(
        45deg,
        #f44336,
        #f44336 10px,
        #d32f2f 10px,
        #d32f2f 20px
    );
    animation: slide 1s linear infinite;
}

@keyframes slide {
    0% { background-position: 0 0; }
    100% { background-position: 28px 0; }
}

.budget-progress-label {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    color: #666;
}

.daily-rate {
    font-size: 11px;
    color: #888;
}

.budget-forecast {
    font-size: 12px;
    padding: 8px 12px;
    border-radius: 8px;
    background: #f9f9f9;
}

.forecast-warning {
    color: #f44336;
    font-weight: 600;
}

.forecast-caution {
    color: #ff9800;
    font-weight: 600;
}

.forecast-good {
    color: #4caf50;
    font-weight: 600;
}

.budget-footer {
    display: flex;
    gap: 15px;
    justify-content: center;
    padding: 30px;
    background: #f5f5f5;
    border-radius: 0 0 15px 15px;
}

/* ========== RESPONSIVE ========== */
@media screen and (max-width: 768px) {
    .budget-grid {
        grid-template-columns: 1fr;
        padding: 20px;
    }

    .budget-summary {
        flex-direction: column;
        align-items: flex-start;
    }

    .budget-amounts {
        grid-template-columns: 1fr;
    }

    .budget-footer {
        flex-direction: column;
    }

    .budget-footer .btn {
        width: 100%;
    }
}
</style>

<?php else: ?>
<!-- No Budgets Set -->
<div class="budget-insights-container">
    <div class="budget-empty-state">
        <div style="font-size: 64px; margin-bottom: 20px;">🎯</div>
        <h2>No Budgets Set Yet</h2>
        <p>Create budgets to track your spending and get insights!</p>
        <a href="budgets.php" class="btn btn-primary" style="margin-top: 20px;">📊 Create Your First Budget</a>
    </div>
</div>

<style>
.budget-empty-state {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    margin: 40px auto;
    max-width: 600px;
}

.budget-empty-state h2 {
    margin: 0 0 10px 0;
    color: #333;
}

.budget-empty-state p {
    color: #666;
    font-size: 16px;
}
</style>
<?php endif; ?>
<!-- ========== END: ENHANCED BUDGET WIDGET ========== -->


<!-- ========== SPENDING INSIGHTS & REPORTS ========== -->
<?php
// ============================================
// CALCULATE INSIGHTS DATA
// ============================================

// Get comparison data
$last_month_start = date('Y-m-01', strtotime('first day of last month'));
$last_month_end = date('Y-m-t', strtotime('last day of last month'));
$last_month_income = $transaction->getTotalIncome($user_id, $last_month_start, $last_month_end);
$last_month_expenses = $transaction->getTotalExpenses($user_id, $last_month_start, $last_month_end);

// Category spending comparison
$current_month_start = date('Y-m-01');
$current_month_end = date('Y-m-t');
$current_spending_by_category = $transaction->getSpendingByCategory($user_id, $current_month_start, $current_month_end);
$last_month_spending_by_category = $transaction->getSpendingByCategory($user_id, $last_month_start, $last_month_end);

// Find biggest increase/decrease
$category_changes = [];
foreach ($current_spending_by_category as $current_cat) {
    $category_name = $current_cat['category_name'];
    $current_amount = floatval($current_cat['total']);

    // Find corresponding last month amount
    $last_month_amount = 0;
    foreach ($last_month_spending_by_category as $last_cat) {
        if ($last_cat['category_name'] === $category_name) {
            $last_month_amount = floatval($last_cat['total']);
            break;
        }
    }

    if ($last_month_amount > 0) {
        $change = $current_amount - $last_month_amount;
        $change_percent = (($change / $last_month_amount) * 100);

        $category_changes[] = [
            'name' => $category_name,
            'current' => $current_amount,
            'previous' => $last_month_amount,
            'change' => $change,
            'change_percent' => $change_percent,
            'color' => $current_cat['color']
        ];
    }
}

// Sort by absolute change
usort($category_changes, function($a, $b) {
    return abs($b['change']) - abs($a['change']);
});

$biggest_increase = null;
$biggest_decrease = null;

foreach ($category_changes as $change) {
    if ($change['change'] > 0 && $biggest_increase === null) {
        $biggest_increase = $change;
    }
    if ($change['change'] < 0 && $biggest_decrease === null) {
        $biggest_decrease = $change;
    }
    if ($biggest_increase && $biggest_decrease) break;
}

// Get top 3 spending categories this month
$top_categories = array_slice($current_spending_by_category, 0, 3);

// Calculate days into month
$days_in_month = date('t');
$current_day = date('j');
$days_remaining = $days_in_month - $current_day;

// Calculate achievements
$achievements = [];

// Check if under budget for 3 consecutive months
$months_under_budget = 0;
for ($i = 0; $i < 3; $i++) {
    $check_month = date('n', strtotime("-$i months"));
    $check_year = date('Y', strtotime("-$i months"));
    $check_start = date('Y-m-01', strtotime("-$i months"));
    $check_end = date('Y-m-t', strtotime("-$i months"));

    $month_expenses = $transaction->getTotalExpenses($user_id, $check_start, $check_end);

    // Get total budget for that month
    $month_budget_query = "SELECT SUM(budget_amount) as total FROM budgets 
                           WHERE user_id = ? AND month = ? AND year = ? AND is_active = 1";
    $month_budget_stmt = $db->prepare($month_budget_query);
    $month_budget_stmt->execute([$user_id, $check_month, $check_year]);
    $month_budget = $month_budget_stmt->fetch(PDO::FETCH_ASSOC);
    $total_budget = floatval($month_budget['total'] ?? 0);

    if ($total_budget > 0 && $month_expenses <= $total_budget) {
        $months_under_budget++;
    } else {
        break;
    }
}

if ($months_under_budget >= 3) {
    $achievements[] = [
        'icon' => '🏆',
        'title' => '3-Month Budget Champion',
        'description' => 'Stayed under budget for 3 consecutive months!'
    ];
}

// Check for significant savings this month
if ($balance > 0 && $total_income > 0) {
    $savings_this_month = $balance;
    $last_month_balance = $last_month_income - $last_month_expenses;

    if ($savings_this_month > $last_month_balance && $last_month_balance > 0) {
        $increase = $savings_this_month - $last_month_balance;
        $achievements[] = [
            'icon' => '💰',
            'title' => 'Savings Boost',
            'description' => "Saved £" . number_format($increase, 2) . " more than last month!"
        ];
    }
}

// Check if savings rate is over 20%
if ($savings_rate >= 20) {
    $achievements[] = [
        'icon' => '🌟',
        'title' => 'Super Saver',
        'description' => 'Saving over 20% of income - exceptional!'
    ];
}

// Generate recommendations
$recommendations = [];

// Recommend budget if over-spending
if ($total_expenses > $total_income && count($budgets_with_spending) === 0) {
    $recommendations[] = [
        'icon' => '🎯',
        'type' => 'warning',
        'title' => 'Set Up Budgets',
        'description' => "You're spending more than you earn. Create budgets to track and control expenses.",
        'action' => 'Create Budget',
        'action_link' => 'budgets.php'
    ];
}

// Recommend reviewing increased spending
if ($biggest_increase && $biggest_increase['change_percent'] > 25) {
    $recommendations[] = [
        'icon' => '📈',
        'type' => 'info',
        'title' => 'Review ' . $biggest_increase['name'] . ' Spending',
        'description' => "Your " . strtolower($biggest_increase['name']) . " spending increased by " . number_format($biggest_increase['change_percent'], 0) . "% this month.",
        'action' => 'View Transactions',
        'action_link' => 'transactions.php?type=expense'
    ];
}

// Recommend budget adjustment if consistently over
$consistent_over = [];
foreach ($budgets_with_spending as $budget) {
    $percentage = ($budget['spent'] / $budget['budget_amount']) * 100;
    if ($percentage > 100) {
        $consistent_over[] = $budget;
    }
}

if (count($consistent_over) >= 2) {
    $recommendations[] = [
        'icon' => '⚖️',
        'type' => 'warning',
        'title' => 'Adjust Multiple Budgets',
        'description' => count($consistent_over) . " budgets are over limit. Consider reviewing your budget allocations.",
        'action' => 'Manage Budgets',
        'action_link' => 'budgets.php'
    ];
}

// Positive recommendation for good savings
if ($savings_rate >= 15 && $savings_rate < 20 && count($recommendations) < 3) {
    $recommendations[] = [
        'icon' => '✨',
        'type' => 'success',
        'title' => 'Great Savings Rate!',
        'description' => "You're saving " . number_format($savings_rate, 1) . "% of your income. Keep up the excellent work!",
        'action' => 'View Dashboard',
        'action_link' => 'dashboard.php'
    ];
}

// Add generic helpful tip if no other recommendations
if (count($recommendations) === 0) {
    $recommendations[] = [
        'icon' => '💡',
        'type' => 'info',
        'title' => 'Track Recurring Expenses',
        'description' => 'Set up recurring transactions for bills and subscriptions to never miss a payment.',
        'action' => 'Learn More',
        'action_link' => 'transactions.php'
    ];
}
?>

<div class="insights-container">
    <div class="insights-header">
        <h2>💡 Your Financial Insights</h2>
        <p>Intelligent analysis based on your spending patterns</p>
    </div>

    <div class="insights-grid">
        <!-- Trends Section -->
        <div class="insight-section trends-section">
            <h3>📊 Spending Trends</h3>

            <div class="trend-cards">
                <!-- Month-over-Month Comparison -->
                <div class="trend-card">
                    <div class="trend-icon">💰</div>
                    <div class="trend-content">
                        <h4>Income Trend</h4>
                        <?php
                        $income_change_val = $total_income - $last_month_income;
                        $income_change_pct = $last_month_income > 0 ? ($income_change_val / $last_month_income * 100) : 0;
                        ?>
                        <div class="trend-value">
                            <span class="current">£<?php echo number_format($total_income, 2); ?></span>
                            <?php if ($income_change_pct != 0): ?>
                            <span class="change <?php echo $income_change_val >= 0 ? 'positive' : 'negative'; ?>">
                                <?php echo $income_change_val >= 0 ? '↑' : '↓'; ?> 
                                <?php echo abs(number_format($income_change_pct, 1)); ?>%
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="trend-description">vs last month: £<?php echo number_format($last_month_income, 2); ?></p>
                    </div>
                </div>

                <!-- Expense Trend -->
                <div class="trend-card">
                    <div class="trend-icon">💸</div>
                    <div class="trend-content">
                        <h4>Expense Trend</h4>
                        <?php
                        $expense_change_val = $total_expenses - $last_month_expenses;
                        $expense_change_pct = $last_month_expenses > 0 ? ($expense_change_val / $last_month_expenses * 100) : 0;
                        ?>
                        <div class="trend-value">
                            <span class="current">£<?php echo number_format($total_expenses, 2); ?></span>
                            <?php if ($expense_change_pct != 0): ?>
                            <span class="change <?php echo $expense_change_val <= 0 ? 'positive' : 'negative'; ?>">
                                <?php echo $expense_change_val >= 0 ? '↑' : '↓'; ?> 
                                <?php echo abs(number_format($expense_change_pct, 1)); ?>%
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="trend-description">vs last month: £<?php echo number_format($last_month_expenses, 2); ?></p>
                    </div>
                </div>
            </div>

            <!-- Category Changes -->
            <?php if ($biggest_increase || $biggest_decrease): ?>
            <div class="category-changes">
                <h4>Notable Category Changes</h4>

                <?php if ($biggest_increase): ?>
                <div class="category-change increase">
                    <span class="category-color" style="background-color: <?php echo $biggest_increase['color']; ?>;"></span>
                    <div class="change-info">
                        <span class="category-name"><?php echo htmlspecialchars($biggest_increase['name']); ?></span>
                        <span class="change-amount">
                            ↑ £<?php echo number_format($biggest_increase['change'], 2); ?> 
                            (+<?php echo number_format($biggest_increase['change_percent'], 0); ?>%)
                        </span>
                    </div>
                    <span class="change-label increase-label">Increased</span>
                </div>
                <?php endif; ?>

                <?php if ($biggest_decrease): ?>
                <div class="category-change decrease">
                    <span class="category-color" style="background-color: <?php echo $biggest_decrease['color']; ?>;"></span>
                    <div class="change-info">
                        <span class="category-name"><?php echo htmlspecialchars($biggest_decrease['name']); ?></span>
                        <span class="change-amount">
                            ↓ £<?php echo number_format(abs($biggest_decrease['change']), 2); ?> 
                            (<?php echo number_format($biggest_decrease['change_percent'], 0); ?>%)
                        </span>
                    </div>
                    <span class="change-label decrease-label">Decreased</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Top Spending Categories -->
            <?php if (count($top_categories) > 0): ?>
            <div class="top-categories">
                <h4>Top Spending This Month</h4>
                <?php foreach ($top_categories as $index => $cat): ?>
                <div class="top-category-item">
                    <span class="rank">#<?php echo $index + 1; ?></span>
                    <span class="category-color" style="background-color: <?php echo $cat['color']; ?>;"></span>
                    <span class="category-name"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                    <span class="category-amount">£<?php echo number_format($cat['total'], 2); ?></span>
                    <span class="category-percentage">
                        <?php echo $total_expenses > 0 ? number_format(($cat['total'] / $total_expenses) * 100, 0) : 0; ?>%
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recommendations Section -->
        <div class="insight-section recommendations-section">
            <h3>🎯 Recommendations</h3>

            <div class="recommendations-list">
                <?php foreach (array_slice($recommendations, 0, 3) as $rec): ?>
                <div class="recommendation-card <?php echo $rec['type']; ?>">
                    <div class="rec-icon"><?php echo $rec['icon']; ?></div>
                    <div class="rec-content">
                        <h4><?php echo htmlspecialchars($rec['title']); ?></h4>
                        <p><?php echo htmlspecialchars($rec['description']); ?></p>
                        <a href="<?php echo $rec['action_link']; ?>" class="rec-action">
                            <?php echo $rec['action']; ?> →
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Month Progress -->
            <div class="month-progress">
                <h4>📅 Month Progress</h4>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo ($current_day / $days_in_month) * 100; ?>%;"></div>
                    </div>
                    <div class="progress-labels">
                        <span>Day <?php echo $current_day; ?> of <?php echo $days_in_month; ?></span>
                        <span><?php echo $days_remaining; ?> days remaining</span>
                    </div>
                </div>

                <div class="pace-indicator">
                    <?php
                    $expected_spending = ($current_day / $days_in_month) * $total_expenses;
                    if ($total_expenses > $expected_spending * 1.1) {
                        echo '<span class="pace-warning">⚠️ Spending faster than expected</span>';
                    } elseif ($total_expenses < $expected_spending * 0.9) {
                        echo '<span class="pace-good">✅ Spending below pace - well done!</span>';
                    } else {
                        echo '<span class="pace-normal">📊 Spending on track</span>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Achievements Section -->
        <?php if (count($achievements) > 0): ?>
        <div class="insight-section achievements-section">
            <h3>🏆 Achievements</h3>

            <div class="achievements-list">
                <?php foreach ($achievements as $achievement): ?>
                <div class="achievement-card">
                    <div class="achievement-icon"><?php echo $achievement['icon']; ?></div>
                    <div class="achievement-content">
                        <h4><?php echo htmlspecialchars($achievement['title']); ?></h4>
                        <p><?php echo htmlspecialchars($achievement['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* ========== INSIGHTS STYLING ========== */
.insights-container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 20px;
}

.insights-header {
    text-align: center;
    margin-bottom: 30px;
}

.insights-header h2 {
    font-size: 28px;
    color: #333;
    margin-bottom: 8px;
}

.insights-header p {
    color: #666;
    font-size: 16px;
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
}

.insight-section {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.insight-section h3 {
    font-size: 20px;
    margin: 0 0 20px 0;
    color: #333;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 10px;
}

.insight-section h4 {
    font-size: 15px;
    margin: 15px 0 10px 0;
    color: #555;
    font-weight: 600;
}

/* Trend Cards */
.trend-cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.trend-card {
    display: flex;
    gap: 12px;
    padding: 15px;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    border-radius: 10px;
}

.trend-icon {
    font-size: 32px;
}

.trend-content h4 {
    margin: 0 0 8px 0;
    font-size: 13px;
    color: #666;
    text-transform: uppercase;
}

.trend-value {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 5px;
}

.trend-value .current {
    font-size: 20px;
    font-weight: 700;
    color: #333;
}

.trend-value .change {
    font-size: 14px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 12px;
}

.trend-value .change.positive {
    background: #e8f5e9;
    color: #4caf50;
}

.trend-value .change.negative {
    background: #ffebee;
    color: #f44336;
}

.trend-description {
    font-size: 12px;
    color: #888;
    margin: 0;
}

/* Category Changes */
.category-changes {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 15px;
}

.category-change {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: white;
    border-radius: 8px;
    margin-bottom: 10px;
}

.category-change:last-child {
    margin-bottom: 0;
}

.category-color {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

.change-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.category-name {
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.change-amount {
    font-size: 13px;
    color: #666;
}

.change-label {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.increase-label {
    background: #ffebee;
    color: #f44336;
}

.decrease-label {
    background: #e8f5e9;
    color: #4caf50;
}

/* Top Categories */
.top-categories {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 10px;
}

.top-category-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: white;
    border-radius: 8px;
    margin-bottom: 8px;
}

.top-category-item:last-child {
    margin-bottom: 0;
}

.rank {
    font-size: 16px;
    font-weight: 700;
    color: #2196f3;
    min-width: 30px;
}

.category-amount {
    font-weight: 700;
    color: #333;
    margin-left: auto;
}

.category-percentage {
    font-size: 13px;
    color: #888;
    background: #f0f0f0;
    padding: 2px 8px;
    border-radius: 10px;
}

/* Recommendations */
.recommendations-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 20px;
}

.recommendation-card {
    display: flex;
    gap: 15px;
    padding: 15px;
    border-radius: 10px;
    border-left: 4px solid;
}

.recommendation-card.warning {
    background: #fff3e0;
    border-left-color: #ff9800;
}

.recommendation-card.info {
    background: #e3f2fd;
    border-left-color: #2196f3;
}

.recommendation-card.success {
    background: #e8f5e9;
    border-left-color: #4caf50;
}

.rec-icon {
    font-size: 32px;
}

.rec-content {
    flex: 1;
}

.rec-content h4 {
    margin: 0 0 5px 0;
    font-size: 15px;
    color: #333;
}

.rec-content p {
    margin: 0 0 10px 0;
    font-size: 13px;
    color: #666;
    line-height: 1.5;
}

.rec-action {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #2196f3;
    text-decoration: none;
    transition: all 0.2s;
}

.rec-action:hover {
    color: #1976d2;
    transform: translateX(5px);
}

/* Month Progress */
.month-progress {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 10px;
}

.progress-bar-wrapper {
    margin: 15px 0;
}

.progress-bar {
    height: 10px;
    background: #e0e0e0;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 8px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    transition: width 0.5s ease;
}

.progress-labels {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    color: #888;
}

.pace-indicator {
    margin-top: 12px;
    padding: 10px;
    background: white;
    border-radius: 8px;
    text-align: center;
    font-size: 13px;
    font-weight: 600;
}

.pace-warning {
    color: #ff9800;
}

.pace-good {
    color: #4caf50;
}

.pace-normal {
    color: #2196f3;
}

/* Achievements */
.achievements-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.achievement-card {
    display: flex;
    gap: 15px;
    padding: 15px;
    background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
    border-radius: 10px;
}

.achievement-icon {
    font-size: 40px;
}

.achievement-content h4 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: #333;
}

.achievement-content p {
    margin: 0;
    font-size: 13px;
    color: #666;
}

/* ========== RESPONSIVE ========== */
@media screen and (max-width: 768px) {
    .insights-grid {
        grid-template-columns: 1fr;
    }

    .trend-cards {
        grid-template-columns: 1fr;
    }

    .insight-section {
        padding: 20px;
    }
}
</style>
<!-- ========== END: SPENDING INSIGHTS ========== -->


<script>
// Year-over-Year Comparison Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('yoyComparisonChart');
    if (!ctx) return;
    
    const isMobile = window.innerWidth <= 480;
    
    const yoyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Income', 'Expenses'],
            datasets: [
                {
                    label: '<?php echo $previous_year; ?>',
                    data: [
                        <?php echo $previous_year_income; ?>,
                        <?php echo $previous_year_expenses; ?>
                    ],
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 2,
                    hoverBackgroundColor: 'rgba(102, 126, 234, 1)'
                },
                {
                    label: '<?php echo $current_year; ?> (YTD)',
                    data: [
                        <?php echo $current_year_income; ?>,
                        <?php echo $current_year_expenses; ?>
                    ],
                    backgroundColor: 'rgba(118, 75, 162, 0.8)',
                    borderColor: '#764ba2',
                    borderWidth: 2,
                    hoverBackgroundColor: 'rgba(118, 75, 162, 1)'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: isMobile ? 'bottom' : 'top',
                    labels: {
                        padding: isMobile ? 10 : 15,
                        font: {
                            size: isMobile ? 12 : 14,
                            weight: '600'
                        },
                        boxWidth: 15,
                        boxHeight: 15
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: isMobile ? 10 : 12,
                    titleFont: {
                        size: isMobile ? 13 : 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: isMobile ? 12 : 13
                    },
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': £' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 12 : 14,
                            weight: '600'
                        },
                        color: '#333'
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 11 : 13
                        },
                        callback: function(value) {
                            return '£' + value.toFixed(0);
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
});
</script>


<script>
// Category Comparison Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('categoryComparisonChart');
    if (!ctx) return;
    
    const isMobile = window.innerWidth <= 480;
    
    // Prepare data
    const categoryData = <?php echo json_encode($category_comparison); ?>;
    
    if (!categoryData || categoryData.length === 0) return;
    
    const labels = categoryData.map(item => item.name);
    const prevYearData = categoryData.map(item => parseFloat(item.prev_year));
    const currentYearData = categoryData.map(item => parseFloat(item.current_year));
    const colors = categoryData.map(item => item.color);
    
    const categoryCompChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '<?php echo $previous_year; ?> (Full Year)',
                    data: prevYearData,
                    backgroundColor: colors.map(c => c + '80'), // Add transparency
                    borderColor: colors,
                    borderWidth: 2,
                    hoverBackgroundColor: colors
                },
                {
                    label: '<?php echo $current_year; ?> (YTD)',
                    data: currentYearData,
                    backgroundColor: colors.map(c => c + 'CC'), // More opaque
                    borderColor: colors,
                    borderWidth: 2,
                    borderDash: [5, 5],
                    hoverBackgroundColor: colors
                }
            ]
        },
        options: {
            indexAxis: 'y', // Horizontal bars
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: isMobile ? 'bottom' : 'top',
                    labels: {
                        padding: isMobile ? 10 : 15,
                        font: {
                            size: isMobile ? 11 : 13,
                            weight: '600'
                        },
                        boxWidth: 15,
                        boxHeight: 15
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: isMobile ? 10 : 12,
                    titleFont: {
                        size: isMobile ? 13 : 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: isMobile ? 12 : 13
                    },
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': £' + context.parsed.x.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 10 : 12
                        },
                        callback: function(value) {
                            return '£' + value.toFixed(0);
                        }
                    }
                },
                y: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 11 : 13,
                            weight: '600'
                        },
                        color: '#333'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
});
</script>


<script>
// Monthly Trend Chart
let monthlyTrendChart = null;

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('monthlyTrendChart');
    if (!ctx) return;
    
    const isMobile = window.innerWidth <= 480;
    const currentMonth = <?php echo $current_month_num; ?>;
    
    // Prepare data
    const monthlyData = <?php echo json_encode($monthly_comparison); ?>;
    
    const labels = monthlyData.map(item => item.month);
    const prevExpenses = monthlyData.map(item => parseFloat(item.prev_expenses));
    const currentExpenses = monthlyData.map(item => parseFloat(item.current_expenses));
    const prevIncome = monthlyData.map(item => parseFloat(item.prev_income));
    const currentIncome = monthlyData.map(item => parseFloat(item.current_income));
    
    // Initial chart configuration (showing expenses)
    monthlyTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '<?php echo $previous_year; ?> Expenses',
                    data: prevExpenses,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                },
                {
                    label: '<?php echo $current_year; ?> Expenses',
                    data: currentExpenses,
                    borderColor: '#764ba2',
                    backgroundColor: 'rgba(118, 75, 162, 0.1)',
                    borderWidth: 3,
                    borderDash: [5, 5],
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#764ba2',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: isMobile ? 'bottom' : 'top',
                    labels: {
                        padding: isMobile ? 10 : 15,
                        font: {
                            size: isMobile ? 11 : 13,
                            weight: '600'
                        },
                        boxWidth: 15,
                        boxHeight: 15
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: isMobile ? 10 : 12,
                    titleFont: {
                        size: isMobile ? 13 : 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: isMobile ? 12 : 13
                    },
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': £' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 10 : 12
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        font: {
                            size: isMobile ? 10 : 12
                        },
                        callback: function(value) {
                            return '£' + value.toFixed(0);
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
    
    // Store data for toggling
    window.chartData = {
        labels: labels,
        prevExpenses: prevExpenses,
        currentExpenses: currentExpenses,
        prevIncome: prevIncome,
        currentIncome: currentIncome
    };
});

// Toggle function for switching between Income/Expenses/Both
function toggleMonthlyChart(type) {
    if (!monthlyTrendChart || !window.chartData) return;
    
    // Update button states
    document.querySelectorAll('.toggle-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[data-chart="${type}"]`).classList.add('active');
    
    // Update chart datasets
    if (type === 'expenses') {
        monthlyTrendChart.data.datasets = [
            {
                label: '<?php echo $previous_year; ?> Expenses',
                data: window.chartData.prevExpenses,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#667eea',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            },
            {
                label: '<?php echo $current_year; ?> Expenses',
                data: window.chartData.currentExpenses,
                borderColor: '#764ba2',
                backgroundColor: 'rgba(118, 75, 162, 0.1)',
                borderWidth: 3,
                borderDash: [5, 5],
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#764ba2',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }
        ];
    } else if (type === 'income') {
        monthlyTrendChart.data.datasets = [
            {
                label: '<?php echo $previous_year; ?> Income',
                data: window.chartData.prevIncome,
                borderColor: '#4caf50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#4caf50',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            },
            {
                label: '<?php echo $current_year; ?> Income',
                data: window.chartData.currentIncome,
                borderColor: '#8bc34a',
                backgroundColor: 'rgba(139, 195, 74, 0.1)',
                borderWidth: 3,
                borderDash: [5, 5],
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#8bc34a',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }
        ];
    } else if (type === 'both') {
        monthlyTrendChart.data.datasets = [
            {
                label: '<?php echo $previous_year; ?> Income',
                data: window.chartData.prevIncome,
                borderColor: '#4caf50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                borderWidth: 2,
                fill: false,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: '<?php echo $current_year; ?> Income',
                data: window.chartData.currentIncome,
                borderColor: '#8bc34a',
                backgroundColor: 'rgba(139, 195, 74, 0.1)',
                borderWidth: 2,
                borderDash: [5, 5],
                fill: false,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: '<?php echo $previous_year; ?> Expenses',
                data: window.chartData.prevExpenses,
                borderColor: '#f44336',
                backgroundColor: 'rgba(244, 67, 54, 0.1)',
                borderWidth: 2,
                fill: false,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: '<?php echo $current_year; ?> Expenses',
                data: window.chartData.currentExpenses,
                borderColor: '#ff5722',
                backgroundColor: 'rgba(255, 87, 34, 0.1)',
                borderWidth: 2,
                borderDash: [5, 5],
                fill: false,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            }
        ];
    }
    
    monthlyTrendChart.update();
}
</script>


    <?php include 'includes/footer.php'; ?>
</body>
</html>