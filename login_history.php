<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get login history
$query = "SELECT 
            session_id,
            login_time,
            logout_time,
            session_duration,
            ip_address,
            status,
            SUBSTRING(user_agent, 1, 100) as user_agent_short
          FROM login_sessions
          WHERE user_id = :user_id
          ORDER BY login_time DESC
          LIMIT 50";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Login History - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>📊 Login History</h1>
            <p class="subtitle">View your recent login activity</p>
        </div>
        
        <div class="content-box">
            <h2>Recent Sessions (<?php echo count($sessions); ?>)</h2>
            
            <?php if (count($sessions) > 0): ?>
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Login Time</th>
                            <th>Logout Time</th>
                            <th>Duration</th>
                            <th>IP Address</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td><?php echo date('d M Y H:i:s', strtotime($session['login_time'])); ?></td>
                                <td>
                                    <?php 
                                    if ($session['logout_time']) {
                                        echo date('d M Y H:i:s', strtotime($session['logout_time']));
                                    } else {
                                        echo '<span style="color: #4caf50;">Active</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($session['session_duration']) {
                                        $hours = floor($session['session_duration'] / 3600);
                                        $minutes = floor(($session['session_duration'] % 3600) / 60);
                                        echo "{$hours}h {$minutes}m";
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($session['ip_address']); ?></td>
                                <td>
                                    <?php if ($session['status'] == 'active'): ?>
                                        <span class="type-badge" style="background: #4caf50; color: white; padding: 4px 8px; border-radius: 4px;">Active</span>
                                    <?php else: ?>
                                        <span class="type-badge" style="background: #888; color: white; padding: 4px 8px; border-radius: 4px;">Logged Out</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">📊</p>
                    <p style="font-size: 18px;">No login history found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
