<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/database.php';
require_once 'classes/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$errors = array();
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    // Validation
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Request password reset
    if (empty($errors)) {
        $result = $user->requestPasswordReset($email);
        
        if ($result['success']) {
            $success = "If this email exists, a password reset link has been sent. Check your inbox.";
            // For testing purposes, display the token (remove in production)
            if (isset($result['token'])) {
                $success .= "<br><small style='color: #666;'>Testing: <a href='reset_password.php?token=" . 
                           $result['token'] . "'>Click here to reset</a></small>";
            }
        } else {
            // Still show success message for security (don't reveal if email doesn't exist)
            $success = "If this email exists, a password reset link has been sent. Check your inbox.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Forgot Password - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Forgot Password</h1>
            <p class="text-center" style="margin-bottom: 20px; color: #666;">
                Enter your email address and we'll send you a link to reset your password.
            </p>
            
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
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           required autofocus>
                </div>
                
                <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </form>
            
            <p class="auth-link">
                Remember your password? <a href="login.php">Back to Login</a>
            </p>
        </div>
    </div>
</body>
</html>
