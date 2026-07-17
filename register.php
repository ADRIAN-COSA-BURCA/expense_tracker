<?php
date_default_timezone_set('Europe/London');
session_start();
require_once 'config/database.php';
require_once 'classes/User.php';
require_once 'classes/CSRF.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$errors = array();
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection - Verify token first
    CSRF::verify();
    
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    } elseif (strlen($full_name) < 3) {
        $errors[] = "Full name must be at least 3 characters";
    } elseif (strlen($full_name) > 100) {
        $errors[] = "Full name must not exceed 100 characters";
    } elseif (!preg_match("/^[a-zA-Z\s'-]+$/", $full_name)) {
        $errors[] = "Full name can only contain letters, spaces, hyphens, and apostrophes";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    } elseif (strlen($email) > 255) {
        $errors[] = "Email must not exceed 255 characters";
    } else {
        // Check if email already exists
        $check_query = "SELECT user_id FROM users WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $errors[] = "This email is already registered. Please login or use a different email.";
        }
    }
    
    // Enhanced password validation
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters";
    } elseif (strlen($password) > 255) {
        $errors[] = "Password must not exceed 255 characters";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    } elseif (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    } elseif (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number";
    } elseif (preg_match("/\s/", $password)) {
        $errors[] = "Password cannot contain spaces";
    }
    
    if (empty($confirm_password)) {
        $errors[] = "Please confirm your password";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // If no errors, register user
    if (empty($errors)) {
        $result = $user->register($email, $password, $full_name, false);
        
        if ($result['success']) {
            $success = "Registration successful! Redirecting to login...";
            
            // Log registration activity
            logActivity($result['user_id'] ?? 'NEW', $email, 'REGISTRATION', $_SERVER['REMOTE_ADDR']);
            
            header("refresh:2;url=login.php");
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Function to log activity to file
function logActivity($user_id, $email, $action, $ip_address) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | IP: $ip_address\n";
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Register - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="container">
        <div class="auth-box">
            <h1>💰 Create Account</h1>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p><?php echo $success; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <?php echo CSRF::tokenField(); ?>
                
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                           maxlength="100"
                           required autofocus>
                    <small>Enter your first and last name</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           maxlength="255"
                           required>
                    <small>We'll use this for login and notifications</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" 
                           minlength="8" maxlength="255" required>
                    <small>
                        Must be at least 8 characters with uppercase, lowercase, and numbers
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           minlength="8" maxlength="255" required>
                    <small>Re-enter your password to confirm</small>
                </div>
                
                <div id="password-strength" class="password-strength"></div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    ✨ Create Account
                </button>
            </form>
            
            <p class="auth-link">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
    
    <script src="js/password-strength.js"></script>
</body>
</html>
