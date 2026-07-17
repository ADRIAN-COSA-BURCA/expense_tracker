<?php
session_start();
require_once '../config/database.php';

// Check if user is admin or superadmin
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

// Get filter parameters
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    // Build export query (no limit)
    $export_query = "SELECT 
                la.attempt_time,
                la.email,
                COALESCE(u.full_name, 'Unknown') as full_name,
                COALESCE(u.user_role, 'N/A') as user_role,
                la.ip_address,
                CASE WHEN la.success = 1 THEN 'Success' ELSE 'Failed' END as login_status,
                CASE 
                    WHEN la.account_locked_at_time = 1 THEN 'Locked at this time'
                    WHEN la.account_locked_at_time = 0 AND la.success = 0 THEN 'Active (not yet locked)'
                    WHEN la.success = 1 THEN 'Active'
                    ELSE 'Unknown'
                END as account_status_at_time
              FROM login_attempts la
              LEFT JOIN users u ON la.email = u.email
              WHERE 1=1";
    
    if ($filter == 'failed') {
        $export_query .= " AND la.success = 0";
    } elseif ($filter == 'success') {
        $export_query .= " AND la.success = 1";
    } elseif ($filter == 'locked') {
        $export_query .= " AND la.account_locked_at_time = 1";
    }
    
    if (!empty($search)) {
        $export_query .= " AND (la.email LIKE '%" . $db->quote($search) . "%' OR la.ip_address LIKE '%" . $db->quote($search) . "%')";
    }
    
    $export_query .= " ORDER BY la.attempt_time DESC";
    
    $export_stmt = $db->query($export_query);
    $export_logs = $export_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate CSV
    $filename = 'security_logs_' . date('Y-m-d_His') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, ['Date/Time', 'Email', 'Full Name', 'Role', 'IP Address', 'Login Status', 'Account Status at Time']);
    
    // CSV Data
    foreach ($export_logs as $row) {
        fputcsv($output, [
            date('d/m/Y H:i:s', strtotime($row['attempt_time'])),
            $row['email'],
            $row['full_name'],
            $row['user_role'],
            $row['ip_address'],
            $row['login_status'],
            $row['account_status_at_time']
        ]);
    }
    
    fclose($output);
    exit;
}

// Build query with user information
$query = "SELECT 
            la.attempt_id,
            la.email,
            la.ip_address,
            la.attempt_time,
            la.success,
            la.account_locked_at_time,
            u.user_id,
            u.full_name,
            u.user_role
          FROM login_attempts la
          LEFT JOIN users u ON la.email = u.email
          WHERE 1=1";

if ($filter == 'failed') {
    $query .= " AND la.success = 0";
} elseif ($filter == 'success') {
    $query .= " AND la.success = 1";
} elseif ($filter == 'locked') {
    $query .= " AND la.account_locked_at_time = 1";
}

if (!empty($search)) {
    $query .= " AND (la.email LIKE :search OR la.ip_address LIKE :search)";
}

$query .= " ORDER BY la.attempt_time DESC LIMIT :limit";

$stmt = $db->prepare($query);

if (!empty($search)) {
    $search_param = "%$search%";
    $stmt->bindParam(':search', $search_param);
}

$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful,
                    COUNT(DISTINCT email) as unique_users,
                    COUNT(DISTINCT ip_address) as unique_ips
                FROM login_attempts 
                WHERE attempt_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stats_stmt = $db->query($stats_query);
$stats = $stats_stmt->fetch();

// Get locked accounts count
$locked_query = "SELECT COUNT(*) as locked FROM users WHERE account_locked = 1";
$locked_stmt = $db->query($locked_query);
$locked_count = $locked_stmt->fetch()['locked'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Logs - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .security-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .filter-section {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            flex: 1;
        }
        
        .search-box {
            position: relative;
            flex: 1;
            min-width: 250px;
            max-width: 400px;
        }
        
        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 0.95rem;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        
        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 0.6rem 1rem;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            color: #374151;
        }
        
        .filter-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }
        
        .filter-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-mini-card {
            background: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid #e5e7eb;
        }
        
        .stat-mini-card h3 {
            font-size: 1.75rem;
            margin: 0 0 0.25rem 0;
        }
        
        .stat-mini-card p {
            margin: 0;
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .export-btn {
            padding: 0.6rem 1rem;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .export-btn:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        
        .logs-container {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        
        .logs-table thead {
            background: #f3f4f6;
        }
        
        .logs-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #d1d5db;
            white-space: nowrap;
        }
        
        .logs-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        
        .logs-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status-success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-failed {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .lock-status-locked {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .lock-status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .lock-status-unknown {
            background: #e5e7eb;
            color: #6b7280;
        }
        
        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 0.4rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .role-user {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .role-admin {
            background: #ede9fe;
            color: #6b21a8;
        }
        
        .role-superadmin {
            background: linear-gradient(135deg, #ec4899, #8b5cf6);
            color: white;
        }
        
        .user-info-cell {
            max-width: 200px;
        }
        
        .user-name {
            font-weight: 600;
            color: #111827;
            display: block;
        }
        
        .user-email {
            font-size: 0.85rem;
            color: #6b7280;
        }
        
        .limit-selector {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .limit-selector select {
            padding: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .security-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section {
                flex-direction: column;
            }
            
            .search-box {
                min-width: 100%;
                max-width: 100%;
            }
            
            .stats-mini {
                grid-template-columns: 1fr;
            }
            
            .logs-table {
                font-size: 0.75rem;
            }
            
            .logs-table th,
            .logs-table td {
                padding: 0.6rem 0.4rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <h1>🔒 Security Logs</h1>
                <p>Read-only audit trail of all login attempts</p>
            </div>
            
            <!-- Statistics -->
            <div class="stats-mini">
                <div class="stat-mini-card" style="border-left-color: #3b82f6;">
                    <h3><?php echo number_format($stats['total']); ?></h3>
                    <p>Total Attempts (24h)</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #ef4444;">
                    <h3><?php echo number_format($stats['failed']); ?></h3>
                    <p>Failed Logins (24h)</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #10b981;">
                    <h3><?php echo number_format($stats['successful']); ?></h3>
                    <p>Successful Logins (24h)</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #f59e0b;">
                    <h3><?php echo number_format($locked_count); ?></h3>
                    <p>Currently Locked Accounts</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #8b5cf6;">
                    <h3><?php echo number_format($stats['unique_users']); ?></h3>
                    <p>Unique Users (24h)</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #6b7280;">
                    <h3><?php echo number_format($stats['unique_ips']); ?></h3>
                    <p>Unique IPs (24h)</p>
                </div>
            </div>
            
            <!-- Search and Filter -->
            <div class="security-header">
                <div class="filter-section">
                    <form method="GET" action="" class="search-box">
                        <span class="search-icon">🔍</span>
                        <input type="text" name="search" placeholder="Search by email or IP..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="hidden" name="limit" value="<?php echo htmlspecialchars($limit); ?>">
                    </form>
                    
                    <div class="filter-buttons">
                        <a href="?filter=all&limit=<?php echo $limit; ?>" 
                           class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                        <a href="?filter=failed&limit=<?php echo $limit; ?>" 
                           class="filter-btn <?php echo $filter == 'failed' ? 'active' : ''; ?>">Failed</a>
                        <a href="?filter=success&limit=<?php echo $limit; ?>" 
                           class="filter-btn <?php echo $filter == 'success' ? 'active' : ''; ?>">Successful</a>
                        <a href="?filter=locked&limit=<?php echo $limit; ?>" 
                           class="filter-btn <?php echo $filter == 'locked' ? 'active' : ''; ?>">Account Locked</a>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                    <div class="limit-selector">
                        <label for="limit">Show:</label>
                        <select id="limit" onchange="window.location.href='?filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>&limit=' + this.value">
                            <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                            <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
                        </select>
                    </div>
                    
                    <a href="?filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>&export=csv" class="export-btn">
                        📥 Export CSV
                    </a>
                </div>
            </div>
            
			
			<!-- Logs Table -->
<div class="logs-container">
       
    <table class="logs-table">

			
			
            <!-- Logs Table -->
            <div class="logs-container">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>IP Address</th>
                            <th>Login Status</th>
                            <th>Lock Status at Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td style="white-space: nowrap;">
                                        <?php echo date('d/m/Y', strtotime($log['attempt_time'])); ?><br>
                                        <small style="color: #6b7280;"><?php echo date('H:i:s', strtotime($log['attempt_time'])); ?></small>
                                    </td>
                                    <td class="user-info-cell">
                                        <?php if ($log['user_id']): ?>
                                            <span class="user-name"><?php echo htmlspecialchars($log['full_name']); ?></span>
                                            <span class="user-email"><?php echo htmlspecialchars($log['email']); ?></span>
                                        <?php else: ?>
                                            <span class="user-email"><?php echo htmlspecialchars($log['email']); ?></span>
                                            <small style="color: #9ca3af;">Unknown user</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['user_role'] == 'superadmin'): ?>
                                            <span class="role-badge role-superadmin">Super Admin</span>
                                        <?php elseif ($log['user_role'] == 'admin'): ?>
                                            <span class="role-badge role-admin">Admin</span>
                                        <?php elseif ($log['user_role'] == 'user'): ?>
                                            <span class="role-badge role-user">User</span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af; font-size: 0.85rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code style="font-size: 0.85rem;"><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
                                    <td>
                                        <?php if ($log['success']): ?>
                                            <span class="status-badge status-success">✅ Success</span>
                                        <?php else: ?>
                                            <span class="status-badge status-failed">❌ Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['user_id']): ?>
                                            <?php if ($log['account_locked_at_time']): ?>
                                                <span class="status-badge lock-status-locked">🔒 Account Locked</span>
                                            <?php else: ?>
                                                <span class="status-badge lock-status-active">✅ Active</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="status-badge lock-status-unknown">❓ Unknown</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center" style="padding: 3rem;">
                                    <p style="font-size: 1.2rem; color: #9ca3af;">No logs found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 1.5rem; padding: 1rem; background: #f9fafb; border-radius: 0.5rem; border-left: 4px solid #3b82f6;">
                <p style="margin: 0; font-size: 0.9rem; color: #6b7280;">
                    <strong style="color: #374151;">📖 Note:</strong> This is a read-only audit log. 
                    To unlock accounts or manage users, go to <a href="admin_users.php" style="color: #667eea; font-weight: 600;">User Management</a>.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
