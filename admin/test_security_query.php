<?php
session_start();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h1>Security Logs Query Debug</h1>";

// Test the exact query from admin_security_logs.php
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
          WHERE 1=1
          ORDER BY la.attempt_time DESC LIMIT 50";

echo "<h2>Query:</h2>";
echo "<pre>" . $query . "</pre>";

$stmt = $db->query($query);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Results: " . count($logs) . " records found</h2>";

if (count($logs) > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f3f4f6;'>";
    echo "<th>Time</th>";
    echo "<th>Email</th>";
    echo "<th>Full Name</th>";
    echo "<th>Role</th>";
    echo "<th>IP</th>";
    echo "<th>Success</th>";
    echo "<th>Locked</th>";
    echo "</tr>";
    
    foreach ($logs as $log) {
        echo "<tr>";
        echo "<td>" . date('d/m/Y H:i:s', strtotime($log['attempt_time'])) . "</td>";
        echo "<td>" . htmlspecialchars($log['email']) . "</td>";
        echo "<td>" . ($log['full_name'] ?? 'Unknown') . "</td>";
        echo "<td>" . ($log['user_role'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($log['ip_address']) . "</td>";
        echo "<td>" . ($log['success'] ? '✅' : '❌') . "</td>";
        echo "<td>" . ($log['account_locked_at_time'] ? '🔒' : '✅') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ NO RECORDS FOUND!</p>";
}

// Check if b1@yahoo.com user exists
echo "<h2>Check if b1@yahoo.com exists in users table:</h2>";
$user_check = $db->query("SELECT user_id, email, full_name, user_role FROM users WHERE email = 'b1@yahoo.com'");
$user = $user_check->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "<p style='color: green;'>✅ User found:</p>";
    echo "<pre>";
    print_r($user);
    echo "</pre>";
} else {
    echo "<p style='color: red;'>❌ User NOT found in users table!</p>";
}
?>
