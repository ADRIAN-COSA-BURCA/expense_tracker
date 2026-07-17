<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin or superadmin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'superadmin') {
    header("Location: ../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Log that admin viewed activity logs page
try {
    $log_query = "INSERT INTO admin_activity_logs 
                  (admin_id, admin_email, action, details, ip_address) 
                  VALUES (:admin_id, :admin_email, 'VIEWED_ACTIVITY_LOGS', 'Admin accessed activity logs page', :ip)";
    $log_stmt = $db->prepare($log_query);
    $log_stmt->execute([
        ':admin_id' => $_SESSION['user_id'],
        ':admin_email' => $_SESSION['email'],
        ':ip' => $_SERVER['REMOTE_ADDR']
    ]);
} catch (Exception $e) {
    // Continue even if logging fails
}

// Pagination and filters
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where_clauses = [];
$params = [];

// Search filter
if (!empty($search)) {
    $where_clauses[] = "(admin_email LIKE :search OR action LIKE :search OR target_user_email LIKE :search OR details LIKE :search)";
    $params[':search'] = "%$search%";
}

// Action type filter
if ($filter != 'all') {
    $where_clauses[] = "action = :filter";
    $params[':filter'] = $filter;
}

// Date range filter
if (!empty($date_from)) {
    $where_clauses[] = "DATE(created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where_clauses[] = "DATE(created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Get total count
$count_query = "SELECT COUNT(*) as total FROM admin_activity_logs $where_sql";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $limit);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    // Log CSV export
    try {
        $export_log_query = "INSERT INTO admin_activity_logs 
                            (admin_id, admin_email, action, details, ip_address) 
                            VALUES (:admin_id, :admin_email, 'EXPORTED_DATA', 'Exported activity logs to CSV', :ip)";
        $export_log_stmt = $db->prepare($export_log_query);
        $export_log_stmt->execute([
            ':admin_id' => $_SESSION['user_id'],
            ':admin_email' => $_SESSION['email'],
            ':ip' => $_SERVER['REMOTE_ADDR']
        ]);
    } catch (Exception $e) {
        // Continue even if logging fails
    }
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="admin_activity_logs_' . date('Y-m-d_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date/Time', 'Admin Email', 'Action', 'Target User', 'Details', 'IP Address']);
    
    // Get all logs for export (no limit)
    $export_query = "SELECT admin_email, action, target_user_email, details, ip_address, created_at
                     FROM admin_activity_logs 
                     $where_sql
                     ORDER BY created_at DESC";
    
    $export_stmt = $db->prepare($export_query);
    foreach ($params as $key => $value) {
        $export_stmt->bindValue($key, $value);
    }
    $export_stmt->execute();
    
    while ($row = $export_stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            date('d/m/Y H:i:s', strtotime($row['created_at'])),
            $row['admin_email'],
            $row['action'],
            $row['target_user_email'] ?? 'N/A',
            $row['details'] ?? '',
            $row['ip_address']
        ]);
    }
    
    fclose($output);
    exit;
}

// Get logs
$query = "SELECT 
            log_id,
            admin_id,
            admin_email,
            action,
            target_user_id,
            target_user_email,
            details,
            ip_address,
            created_at
          FROM admin_activity_logs 
          $where_sql
          ORDER BY created_at DESC
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

// Bind search/filter params
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// Bind pagination params
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics (last 24 hours, 7 days, 30 days)
function getStats($db) {
    $stats = [
        'today' => 0,
        'week' => 0,
        'month' => 0,
        'total' => 0
    ];
    
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as today,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as month
              FROM admin_activity_logs";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'today' => (int)$result['today'],
        'week' => (int)$result['week'],
        'month' => (int)$result['month'],
        'total' => (int)$result['total']
    ];
}

$stats = getStats($db);

// Get action type counts
function getActionCounts($db) {
    $query = "SELECT action, COUNT(*) as count 
              FROM admin_activity_logs 
              WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY action 
              ORDER BY count DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$action_counts = getActionCounts($db);

// Action type display helper
function getActionBadge($action) {
    $badges = [
        'USER_CREATED' => ['text' => '👤 User Created', 'class' => 'badge-success'],
        'USER_UPDATED' => ['text' => '✏️ User Updated', 'class' => 'badge-info'],
        'USER_DELETED' => ['text' => '🗑️ User Deleted', 'class' => 'badge-danger'],
        'ACCOUNT_UNLOCKED' => ['text' => '🔓 Unlocked', 'class' => 'badge-warning'],
        'ACCOUNT_LOCKED' => ['text' => '🔒 Locked', 'class' => 'badge-danger'],
        'VIEWED_SECURITY_LOGS' => ['text' => '👁️ Viewed Security Logs', 'class' => 'badge-secondary'],
        'VIEWED_ACTIVITY_LOGS' => ['text' => '👁️ Viewed Activity Logs', 'class' => 'badge-secondary'],
        'EXPORTED_DATA' => ['text' => '📥 Exported Data', 'class' => 'badge-info'],
        'SUPER_ADMIN_LOGIN' => ['text' => '🔐 Super Admin Login', 'class' => 'badge-primary'],
        'ADMIN_LOGIN' => ['text' => '🔑 Admin Login', 'class' => 'badge-primary'],
        'SETTINGS_CHANGED' => ['text' => '⚙️ Settings Changed', 'class' => 'badge-warning'],
    ];
    
    if (isset($badges[$action])) {
        return '<span class="badge ' . $badges[$action]['class'] . '">' . $badges[$action]['text'] . '</span>';
    }
    
    return '<span class="badge badge-secondary">' . htmlspecialchars($action) . '</span>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Admin Activity Logs - Expense Tracker</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Prevent horizontal overflow on small screens */
* {
    box-sizing: border-box;
}

body {
    overflow-x: hidden;
    max-width: 100vw;
}

.admin-container {
    max-width: 100%;
    overflow-x: hidden;
}

.admin-content {
    max-width: 100%;
    overflow-x: hidden;
    padding: 1rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-mini-card {
    background: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    border-left: 4px solid #3b82f6;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.stat-mini-card h3 {
    margin: 0;
    font-size: 2rem;
    color: #1e40af;
}

.stat-mini-card p {
    margin: 0.5rem 0 0 0;
    color: #6b7280;
    font-size: 0.875rem;
}

.filters-bar {
    background: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.filters-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: 0.5rem;
    color: #374151;
}

.filter-group input,
.filter-group select {
    padding: 0.5rem;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    font-size: 0.9rem;
}

.filter-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.logs-table-container {
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    overflow: hidden;
}

.logs-table {
    width: 100%;
    border-collapse: collapse;
}

.logs-table th {
    background: #f9fafb;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
    font-size: 0.875rem;
}

.logs-table td {
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
    font-size: 0.875rem;
}

.logs-table tr:hover {
    background: #f9fafb;
}

.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    white-space: nowrap;
}

.badge-success {
    background: #d1fae5;
    color: #065f46;
}

.badge-danger {
    background: #fee2e2;
    color: #991b1b;
}

.badge-warning {
    background: #fef3c7;
    color: #92400e;
}

.badge-info {
    background: #dbeafe;
    color: #1e40af;
}

.badge-secondary {
    background: #e5e7eb;
    color: #374151;
}

.badge-primary {
    background: #ddd6fe;
    color: #5b21b6;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    margin: 1.5rem 0;
}

.page-link {
    padding: 0.5rem 1rem;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    background: white;
    color: #374151;
    text-decoration: none;
    transition: all 0.2s;
}

.page-link:hover {
    background: #f3f4f6;
}

.page-link.active {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}

.action-counts {
    background: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    max-width: 450px;
}

.action-counts h3 {
    margin: 0 0 1rem 0;
    font-size: 1.125rem;
    color: #111827;
}

.action-list {
    display: grid;
    gap: 0.5rem;
}

.action-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem;
    background: #f9fafb;
    border-radius: 0.375rem;
}

.action-item span:first-child {
    font-size: 0.875rem;
    color: #374151;
}

.action-item span:last-child {
    font-weight: 600;
    color: #1e40af;
}

/* ========================================
   TABLET LANDSCAPE
======================================== */
@media (min-width: 769px) and (max-width: 1024px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters-row {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .logs-table {
        font-size: 0.85rem;
    }
    
    .action-counts {
        max-width: 100%;
    }
}

/* ========================================
   MOBILE RESPONSIVE DESIGN - TABLET
======================================== */
@media (max-width: 768px) {
    .admin-content {
        padding: 0.75rem;
    }
    
    .page-header {
        padding: 0.5rem 0;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
    
    .page-header p {
        font-size: 0.9rem;
    }
    
    /* Statistics - Stack on mobile */
    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
    }
    
    .stat-mini-card {
        padding: 1rem;
    }
    
    .stat-mini-card h3 {
        font-size: 1.5rem;
    }
    
    .stat-mini-card p {
        font-size: 0.75rem;
    }
    
    /* Action counts - Full width on mobile */
    .action-counts {
        max-width: 100%;
        padding: 1rem;
    }
    
    .action-counts h3 {
        font-size: 1rem;
    }
    
    .action-item {
        padding: 0.5rem;
        font-size: 0.8rem;
    }
    
    /* Filters - Stack vertically */
    .filters-bar {
        padding: 1rem;
        margin-left: -0.75rem;
        margin-right: -0.75rem;
        border-radius: 0;
    }
    
    .filters-row {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    
    .filter-group input,
    .filter-group select {
        font-size: 16px;
        padding: 0.75rem;
    }
    
    .filter-actions {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .filter-actions .btn {
        width: 100%;
        text-align: center;
        justify-content: center;
        padding: 0.75rem;
    }
    
    /* Mobile card view for logs */
    .logs-table-container {
        margin-left: -0.75rem;
        margin-right: -0.75rem;
        border-radius: 0;
        overflow: visible;
    }
    
    .logs-table thead {
        display: none;
    }
    
    .logs-table,
    .logs-table tbody,
    .logs-table tr,
    .logs-table td {
        display: block;
        width: 100%;
        max-width: 100%;
    }
    
    .logs-table tr {
        margin-bottom: 0.75rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        padding: 0.75rem;
        background: white;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .logs-table tr:hover {
        background: #f9fafb;
    }
    
    .logs-table td {
        padding: 0.5rem 0;
        border: none;
        text-align: left;
        display: block;
        word-break: break-word;
    }
    
    .logs-table td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #374151;
        display: block;
        margin-bottom: 0.25rem;
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .logs-table code {
        word-break: break-all;
        white-space: normal;
        font-size: 0.7rem;
        display: block;
        margin-top: 0.25rem;
    }
    
    .badge {
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        display: inline-block;
        margin-top: 0.25rem;
    }
    
    /* Pagination */
    .pagination {
        flex-wrap: wrap;
        gap: 0.25rem;
        padding: 0 0.5rem;
    }
    
    .page-link {
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
    }
}

/* ========================================
   MOBILE RESPONSIVE - SMALL PHONES
======================================== */
@media (max-width: 480px) {
    .admin-content {
        padding: 0.5rem;
    }
    
    .page-header h1 {
        font-size: 1.25rem;
    }
    
    .page-header p {
        font-size: 0.85rem;
    }
    
    /* Stack stats in single column */
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .stat-mini-card {
        padding: 0.75rem;
    }
    
    .stat-mini-card h3 {
        font-size: 1.25rem;
    }
    
    .stat-mini-card p {
        font-size: 0.7rem;
    }
    
    .action-counts {
        padding: 0.75rem;
    }
    
    .action-counts h3 {
        font-size: 0.95rem;
    }
    
    .action-item {
        padding: 0.5rem;
        font-size: 0.75rem;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    
    .filters-bar {
        padding: 0.75rem;
    }
    
    .filter-group label {
        font-size: 0.8rem;
    }
    
    .filter-group input,
    .filter-group select {
        font-size: 16px;
        padding: 0.65rem;
    }
    
    .filter-actions .btn {
        padding: 0.65rem;
        font-size: 0.85rem;
    }
    
    .logs-table tr {
        padding: 0.5rem;
        margin-bottom: 0.5rem;
    }
    
    .logs-table td {
        padding: 0.4rem 0;
        font-size: 0.75rem;
    }
    
    .logs-table td::before {
        font-size: 0.65rem;
    }
    
    .badge {
        font-size: 0.65rem;
        padding: 0.2rem 0.4rem;
    }
    
    .pagination {
        gap: 0.2rem;
    }
    
    .page-link {
        padding: 0.4rem 0.6rem;
        font-size: 0.75rem;
    }
}

/* ========================================
   EXTRA SMALL SCREENS (Galaxy Fold, etc)
======================================== */
@media (max-width: 360px) {
    .admin-content {
        padding: 0.25rem;
    }
    
    .stat-mini-card h3 {
        font-size: 1.1rem;
    }
    
    .logs-table tr {
        padding: 0.4rem;
    }
    
    .logs-table td {
        font-size: 0.7rem;
    }
    
    .badge {
        font-size: 0.6rem;
    }
}

/* ========================================
   PRINT STYLES
======================================== */
@media print {
    .filters-bar,
    .pagination,
    .action-counts {
        display: none;
    }
    
    .logs-table {
        font-size: 10pt;
    }
    
    .logs-table thead {
        display: table-header-group;
    }
    
    .logs-table,
    .logs-table tbody,
    .logs-table tr,
    .logs-table td {
        display: table;
        display: table-row-group;
        display: table-row;
        display: table-cell;
    }
    
    .page-header {
        margin-bottom: 1rem;
    }
}


    </style>
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>

    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <h1>📋 Admin Activity Logs</h1>
                <p>Track and monitor all administrative actions</p>
            </div>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-mini-card">
                    <h3><?php echo number_format($stats['today']); ?></h3>
                    <p>Actions Today</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #10b981;">
                    <h3 style="color: #059669;"><?php echo number_format($stats['week']); ?></h3>
                    <p>Actions This Week</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #f59e0b;">
                    <h3 style="color: #d97706;"><?php echo number_format($stats['month']); ?></h3>
                    <p>Actions This Month</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #8b5cf6;">
                    <h3 style="color: #7c3aed;"><?php echo number_format($stats['total']); ?></h3>
                    <p>Total Actions</p>
                </div>
            </div>
            
            <!-- Action Type Counts -->
            <?php if (!empty($action_counts)): ?>
            <div class="action-counts">
                <h3>📊 Action Breakdown (Last 30 Days)</h3>
                <div class="action-list">
                    <?php foreach ($action_counts as $action): ?>
                        <div class="action-item">
                            <span><?php echo getActionBadge($action['action']); ?></span>
                            <span><?php echo number_format($action['count']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="filters-bar">
                <form method="GET" action="">
                    <div class="filters-row">
                        <div class="filter-group">
                            <label for="search">🔍 Search</label>
                            <input type="text" id="search" name="search" 
                                   placeholder="Email, action, details..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="filter">📂 Action Type</label>
                            <select id="filter" name="filter">
                                <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Actions</option>
                                <option value="USER_CREATED" <?php echo $filter == 'USER_CREATED' ? 'selected' : ''; ?>>User Created</option>
                                <option value="USER_UPDATED" <?php echo $filter == 'USER_UPDATED' ? 'selected' : ''; ?>>User Updated</option>
                                <option value="USER_DELETED" <?php echo $filter == 'USER_DELETED' ? 'selected' : ''; ?>>User Deleted</option>
                                <option value="ACCOUNT_UNLOCKED" <?php echo $filter == 'ACCOUNT_UNLOCKED' ? 'selected' : ''; ?>>Account Unlocked</option>
                                <option value="VIEWED_SECURITY_LOGS" <?php echo $filter == 'VIEWED_SECURITY_LOGS' ? 'selected' : ''; ?>>Viewed Security Logs</option>
                                <option value="VIEWED_ACTIVITY_LOGS" <?php echo $filter == 'VIEWED_ACTIVITY_LOGS' ? 'selected' : ''; ?>>Viewed Activity Logs</option>
                                <option value="EXPORTED_DATA" <?php echo $filter == 'EXPORTED_DATA' ? 'selected' : ''; ?>>Exported Data</option>
                                <option value="SUPER_ADMIN_LOGIN" <?php echo $filter == 'SUPER_ADMIN_LOGIN' ? 'selected' : ''; ?>>Super Admin Login</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_from">📅 Date From</label>
                            <input type="date" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_to">📅 Date To</label>
                            <input type="date" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">🔍 Apply Filters</button>
                        <a href="?" class="btn btn-secondary">🔄 Reset</a>
                        <a href="?export=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-success">📥 Export CSV</a>
                    </div>
                </form>
            </div>
            
            <!-- Logs Table -->
            <div class="logs-table-container">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Target User</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem; color: #6b7280;">
                                    No activity logs found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td data-label="Date/Time">
    <?php echo date('d/m/Y', strtotime($log['created_at'])); ?><br>
    <small style="color: #6b7280;"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></small>
</td>
<td data-label="Admin">
    <strong><?php echo htmlspecialchars($log['admin_email']); ?></strong>
    <?php if ($log['admin_id'] == 0): ?>
        <br><small style="color: #7c3aed;">Super Admin</small>
    <?php endif; ?>
</td>
<td data-label="Action"><?php echo getActionBadge($log['action']); ?></td>
<td data-label="Target User">
    <?php if (!empty($log['target_user_email'])): ?>
        <?php echo htmlspecialchars($log['target_user_email']); ?>
        <?php if ($log['target_user_id']): ?>
            <br><small style="color: #6b7280;">ID: <?php echo $log['target_user_id']; ?></small>
        <?php endif; ?>
    <?php else: ?>
        <span style="color: #9ca3af;">N/A</span>
    <?php endif; ?>
</td>
<td data-label="Details">
    <?php if (!empty($log['details'])): ?>
        <?php echo htmlspecialchars($log['details']); ?>
    <?php else: ?>
        <span style="color: #9ca3af;">-</span>
    <?php endif; ?>
</td>
<td data-label="IP Address"><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>

                                    <td>
                                        <strong><?php echo htmlspecialchars($log['admin_email']); ?></strong>
                                        <?php if ($log['admin_id'] == 0): ?>
                                            <br><small style="color: #7c3aed;">Super Admin</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo getActionBadge($log['action']); ?></td>
                                    <td>
                                        <?php if (!empty($log['target_user_email'])): ?>
                                            <?php echo htmlspecialchars($log['target_user_email']); ?>
                                            <?php if ($log['target_user_id']): ?>
                                                <br><small style="color: #6b7280;">ID: <?php echo $log['target_user_id']; ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['details'])): ?>
                                            <?php echo htmlspecialchars($log['details']); ?>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" 
                           class="page-link">← Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" 
                           class="page-link">Next →</a>
                    <?php endif; ?>
                </div>
                
                <div style="text-align: center; color: #6b7280; font-size: 0.875rem; margin-top: 1rem;">
                    Showing <?php echo number_format($offset + 1); ?> to <?php echo number_format(min($offset + $limit, $total_records)); ?> 
                    of <?php echo number_format($total_records); ?> records
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
