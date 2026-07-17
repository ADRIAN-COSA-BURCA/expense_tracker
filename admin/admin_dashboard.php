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

// Get system statistics
$stats = array();

// Total users
$query = "SELECT COUNT(*) as total FROM users";
$stmt = $db->query($query);
$stats['total_users'] = $stmt->fetch()['total'];

// Active users (logged in last 30 days)
$query = "SELECT COUNT(*) as total FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $db->query($query);
$stats['active_users'] = $stmt->fetch()['total'];

// Locked accounts
$query = "SELECT COUNT(*) as total FROM users WHERE account_locked = 1";
$stmt = $db->query($query);
$stats['locked_accounts'] = $stmt->fetch()['total'];

// Total transactions
$query = "SELECT COUNT(*) as total FROM transactions";
$stmt = $db->query($query);
$stats['total_transactions'] = $stmt->fetch()['total'];

// Failed login attempts (last 24 hours)
$query = "SELECT COUNT(*) as total FROM login_attempts WHERE success = 0 AND attempt_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stmt = $db->query($query);
$stats['failed_logins_24h'] = $stmt->fetch()['total'];

// Active sessions
$query = "SELECT COUNT(*) as total FROM login_sessions WHERE status = 'active'";
$stmt = $db->query($query);
$stats['active_sessions'] = $stmt->fetch()['total'];

// Admin users
$query = "SELECT COUNT(*) as total FROM users WHERE user_role IN ('admin', 'superadmin')";
$stmt = $db->query($query);
$stats['admin_users'] = $stmt->fetch()['total'];

// New users (last 7 days)
$query = "SELECT COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$stmt = $db->query($query);
$stats['new_users_week'] = $stmt->fetch()['total'];

// Recent admin activity
$recent_logs_query = "SELECT * FROM admin_activity_logs ORDER BY created_at DESC LIMIT 10";
$recent_logs_stmt = $db->query($recent_logs_query);
$recent_logs = $recent_logs_stmt->fetchAll();

// Recent users
$recent_users_query = "SELECT user_id, full_name, email, created_at, last_login FROM users ORDER BY created_at DESC LIMIT 5";
$recent_users_stmt = $db->query($recent_users_query);
$recent_users = $recent_users_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Expense Tracker</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <h1>🛡️ Admin Dashboard</h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong> 
                   <?php if ($_SESSION['user_role'] == 'superadmin'): ?>
                       <span class="badge badge-superadmin">Super Admin</span>
                   <?php else: ?>
                       <span class="badge badge-admin">Admin</span>
                   <?php endif; ?>
                </p>
            </div>
            
            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_users']); ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['active_users']); ?></h3>
                        <p>Active Users (30 days)</p>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">🔒</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['locked_accounts']); ?></h3>
                        <p>Locked Accounts</p>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_transactions']); ?></h3>
                        <p>Total Transactions</p>
                    </div>
                </div>
                
                <div class="stat-card stat-danger">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['failed_logins_24h']); ?></h3>
                        <p>Failed Logins (24h)</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🔑</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['active_sessions']); ?></h3>
                        <p>Active Sessions</p>
                    </div>
                </div>
                
                <div class="stat-card stat-admin">
                    <div class="stat-icon">🛡️</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['admin_users']); ?></h3>
                        <p>Admin Users</p>
                    </div>
                </div>
                
                <div class="stat-card stat-new">
                    <div class="stat-icon">🆕</div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['new_users_week']); ?></h3>
                        <p>New Users (7 days)</p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>⚡ Quick Actions</h2>
                <div class="action-buttons">
                    <a href="admin_users.php" class="btn btn-primary">👥 Manage Users</a>
                    <?php if ($_SESSION['user_role'] == 'superadmin'): ?>
                        <a href="create_user.php" class="btn btn-success">➕ Create User</a>
                    <?php endif; ?>
                    <a href="admin_security_logs.php" class="btn btn-warning">🔒 Security Logs</a>
                    <a href="admin_activity_logs.php" class="btn btn-info">📋 Activity Logs</a>
                </div>
            </div>
            
            <!-- Recent Users -->
            <div class="data-section">
                <h2>👥 Recent Users</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Registered</th>
                                <th>Last Login</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_users) > 0): ?>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <?php if ($user['last_login']): ?>
                                                <?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No users found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <a href="admin_users.php" class="btn btn-secondary">View All Users →</a>
            </div>
            
            <!-- Recent Admin Activity -->
            <div class="data-section">
                <h2>📋 Recent Admin Activity</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Admin</th>
                                <th>Action</th>
                                <th>Target</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_logs) > 0): ?>
                                <?php foreach ($recent_logs as $log): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($log['admin_email']); ?></td>
                                        <td><span class="badge"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                        <td><?php echo $log['target_user_email'] ? htmlspecialchars($log['target_user_email']) : '-'; ?></td>
                                        <td><?php echo $log['details'] ? htmlspecialchars($log['details']) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No activity logs found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
