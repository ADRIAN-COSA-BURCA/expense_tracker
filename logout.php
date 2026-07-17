<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = $_SESSION['user_id'];
    $email = $_SESSION['email'];
    $session_id = isset($_SESSION['session_id']) ? $_SESSION['session_id'] : null;
    $login_time = isset($_SESSION['login_time']) ? $_SESSION['login_time'] : time();
    
    // Calculate session duration
    $logout_time = time();
    $duration = $logout_time - $login_time;
    
    // Get IP address
    $ip_address = $_SERVER['REMOTE_ADDR'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    
    // Update database with logout time
    if ($session_id) {
        $query = "UPDATE login_sessions 
                  SET logout_time = NOW(), 
                      session_duration = :duration, 
                      status = 'logged_out' 
                  WHERE session_id = :session_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':duration', $duration);
        $stmt->bindParam(':session_id', $session_id);
        $stmt->execute();
    }
    
    // Log to file
    logActivity($user_id, $email, 'LOGOUT', $ip_address, $duration);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: login.php");
exit;

// Function to log activity to file
function logActivity($user_id, $email, $action, $ip_address, $duration = 0) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    
    $duration_str = '';
    if ($duration > 0) {
        $hours = floor($duration / 3600);
        $minutes = floor(($duration % 3600) / 60);
        $seconds = $duration % 60;
        $duration_str = " | Duration: {$hours}h {$minutes}m {$seconds}s";
    }
    
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | IP: $ip_address$duration_str\n";
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?>
