<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Admin.php';
require_once '../classes/CSRF.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin') {
    header("Location: ../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$admin = new Admin($db);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$success = null;
$error = null;

function getUserSummaryById($db, $user_id) {
    $query = "SELECT user_id, email, full_name, user_role FROM users WHERE user_id = :user_id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verify();

    $action = $_POST['action'] ?? '';
    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;

    if ($user_id <= 0) {
        $error = 'Invalid user selected.';
    } else {
        $user_data = getUserSummaryById($db, $user_id);

        if (!$user_data) {
            $error = 'User not found.';
        } elseif ($action === 'unlock') {
            if ($admin->unlockUserAccount($user_id, $_SESSION['user_id'])) {
                try {
                    $log_query = "INSERT INTO admin_activity_logs
                                  (admin_id, admin_email, action, target_user_id, target_user_email, details, ip_address)
                                  VALUES (:admin_id, :admin_email, 'ACCOUNT_UNLOCKED', :target_id, :target_email, :details, :ip)";
                    $log_stmt = $db->prepare($log_query);
                    $log_stmt->execute([
                        ':admin_id' => $_SESSION['user_id'],
                        ':admin_email' => $_SESSION['email'],
                        ':target_id' => $user_id,
                        ':target_email' => $user_data['email'],
                        ':details' => 'Account manually unlocked by admin - User: ' . $user_data['full_name'],
                        ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'
                    ]);
                } catch (Exception $e) {
                }

                $success = 'Account unlocked successfully!';
            } else {
                $error = 'Failed to unlock account. You may not have permission to manage this user.';
            }
        } elseif ($action === 'delete') {
            if ($user_id === (int) $_SESSION['user_id']) {
                $error = 'You cannot delete your own account!';
            } elseif ($admin->deleteUser($user_id, $_SESSION['user_id'])) {
                try {
                    $log_query = "INSERT INTO admin_activity_logs
                                  (admin_id, admin_email, action, target_user_id, target_user_email, details, ip_address)
                                  VALUES (:admin_id, :admin_email, 'USER_DELETED', :target_id, :target_email, :details, :ip)";
                    $log_stmt = $db->prepare($log_query);
                    $log_stmt->execute([
                        ':admin_id' => $_SESSION['user_id'],
                        ':admin_email' => $_SESSION['email'],
                        ':target_id' => $user_id,
                        ':target_email' => $user_data['email'],
                        ':details' => 'User account deleted - User: ' . $user_data['full_name'],
                        ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'
                    ]);
                } catch (Exception $e) {
                }

                $success = 'User deleted successfully!';
            } else {
                $error = 'Failed to delete user. You may not have permission to manage this user.';
            }
        } else {
            $error = 'Invalid action requested.';
        }
    }
}

$users = $admin->getAllUsers($search, $filter);
$total_users = count($admin->getAllUsers());
$locked_users = count($admin->getAllUsers('', 'locked'));
$admin_users = count($admin->getAllUsers('', 'admins'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>User Management - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .search-filter-section {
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
            transition: border 0.2s;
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
            font-size: 1.2rem;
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

        .users-table-container {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table thead {
            background: #f3f4f6;
        }

        .users-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #d1d5db;
            white-space: nowrap;
        }

        .users-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .users-table tbody tr:hover {
            background: #f9fafb;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .user-details h4 {
            margin: 0;
            font-size: 0.95rem;
            color: #111827;
        }

        .user-details p {
            margin: 0;
            font-size: 0.85rem;
            color: #6b7280;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-locked {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-inactive {
            background: #e5e7eb;
            color: #374151;
        }

        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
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

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .inline-action-form {
            display: inline-flex;
        }

        .btn-small {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            border-radius: 0.4rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-unlock {
            background: #fbbf24;
            color: white;
        }

        .btn-unlock:hover {
            background: #f59e0b;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        .btn-reset {
            background: #8b5cf6;
            color: white;
        }

        .btn-reset:hover {
            background: #7c3aed;
        }

        .stats-mini {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .stat-mini-card {
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid #e5e7eb;
        }

        .stat-mini-card h3 {
            font-size: 1.5rem;
            margin: 0 0 0.25rem 0;
            color: #111827;
        }

        .stat-mini-card p {
            margin: 0;
            font-size: 0.85rem;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .users-header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-filter-section {
                flex-direction: column;
            }

            .search-box {
                min-width: 100%;
                max-width: 100%;
            }

            .users-table {
                font-size: 0.85rem;
            }

            .users-table th,
            .users-table td {
                padding: 0.75rem 0.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-small,
            .inline-action-form {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>

    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <h1>👥 User Management</h1>
                <p>Manage all system users</p>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="stats-mini">
                <div class="stat-mini-card" style="border-left-color: #3b82f6;">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #ef4444;">
                    <h3><?php echo $locked_users; ?></h3>
                    <p>Locked Accounts</p>
                </div>
                <div class="stat-mini-card" style="border-left-color: #8b5cf6;">
                    <h3><?php echo $admin_users; ?></h3>
                    <p>Admin Users</p>
                </div>
            </div>

            <div class="users-header">
                <div class="search-filter-section">
                    <form method="GET" action="" class="search-box">
                        <span class="search-icon">🔍</span>
                        <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    </form>

                    <div class="filter-buttons">
                        <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                        <a href="?filter=active" class="filter-btn <?php echo $filter === 'active' ? 'active' : ''; ?>">Active</a>
                        <a href="?filter=locked" class="filter-btn <?php echo $filter === 'locked' ? 'active' : ''; ?>">Locked</a>
                        <a href="?filter=admins" class="filter-btn <?php echo $filter === 'admins' ? 'active' : ''; ?>">Admins</a>
                    </div>
                </div>

                <?php if ($_SESSION['user_role'] === 'superadmin'): ?>
                    <a href="create_user.php" class="btn btn-success">➕ Create New User</a>
                <?php endif; ?>
            </div>

            <div class="users-table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Transactions</th>
                            <th>Registered</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($users) > 0): ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo (int) $user['user_id']; ?></td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                                <p><?php echo htmlspecialchars($user['email']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($user['user_role'] === 'superadmin'): ?>
                                            <span class="role-badge role-superadmin">Super Admin</span>
                                        <?php elseif ($user['user_role'] === 'admin'): ?>
                                            <span class="role-badge role-admin">Admin</span>
                                        <?php else: ?>
                                            <span class="role-badge role-user">User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['account_locked']): ?>
                                            <span class="status-badge status-locked">🔒 Locked</span>
                                        <?php elseif ($user['is_active']): ?>
                                            <span class="status-badge status-active">✅ Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">⏸️ Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo number_format($user['transaction_count']); ?> txn<br>
                                        <small style="color: #10b981;">+£<?php echo number_format($user['total_income'], 2); ?></small><br>
                                        <small style="color: #ef4444;">-£<?php echo number_format($user['total_expenses'], 2); ?></small>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($user['account_locked']): ?>
                                                <form method="POST" action="" class="inline-action-form" onsubmit="return confirm('Unlock this account?');">
                                                    <?php echo CSRF::tokenField(); ?>
                                                    <input type="hidden" name="action" value="unlock">
                                                    <input type="hidden" name="user_id" value="<?php echo (int) $user['user_id']; ?>">
                                                    <button type="submit" class="btn-small btn-unlock">🔓 Unlock</button>
                                                </form>
                                            <?php endif; ?>

                                            <a href="admin_reset_password.php?user_id=<?php echo (int) $user['user_id']; ?>" class="btn-small btn-reset">
                                                🔑 Reset Password
                                            </a>

                                            <?php if ((int) $user['user_id'] !== (int) $_SESSION['user_id']): ?>
                                                <form method="POST" action="" class="inline-action-form" onsubmit="return confirm('Delete this user? This will delete all their data!');">
                                                    <?php echo CSRF::tokenField(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="user_id" value="<?php echo (int) $user['user_id']; ?>">
                                                    <button type="submit" class="btn-small btn-delete">🗑️ Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center" style="padding: 3rem;">
                                    <p style="font-size: 1.2rem; color: #9ca3af;">No users found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
