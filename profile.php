<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

$errors = array();
$success = "";

// Get user details (removed username since it doesn't exist)
$query = "SELECT user_id, email, full_name, created_at FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists (for other users)
    if (empty($errors)) {
        $check_query = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $errors[] = "Email already in use by another user";
        }
    }
    
    if (empty($errors)) {
        $update_query = "UPDATE users SET full_name = :full_name, email = :email WHERE user_id = :user_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':full_name', $full_name);
        $update_stmt->bindParam(':email', $email);
        $update_stmt->bindParam(':user_id', $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully!";
            // Refresh user data
            $user['full_name'] = $full_name;
            $user['email'] = $email;
        } else {
            $errors[] = "Failed to update profile";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Profile Settings - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>⚙️ Profile Settings</h1>
            <p class="subtitle">Manage your account information</p>
        </div>
        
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
        
        <div class="content-box">
            <h2>👤 Account Information</h2>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div>
                        <strong style="color: #666; font-size: 12px; text-transform: uppercase;">User ID</strong>
                        <div style="font-size: 18px; margin-top: 5px;">#<?php echo $user['user_id']; ?></div>
                    </div>
                    <div>
                        <strong style="color: #666; font-size: 12px; text-transform: uppercase;">Member Since</strong>
                        <div style="font-size: 18px; margin-top: 5px;"><?php echo date('d M Y', strtotime($user['created_at'])); ?></div>
                    </div>
                    <div>
                        <strong style="color: #666; font-size: 12px; text-transform: uppercase;">Email</strong>
                        <div style="font-size: 18px; margin-top: 5px;"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                </div>
            </div>
            
            <h3 style="margin-bottom: 20px;">Edit Profile</h3>
            
            <form method="POST" action="" class="form-horizontal">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" 
                           required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        💾 Update Profile
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
        
        <div class="content-box">
            <h2>🔐 Security</h2>
            <p style="color: #666; margin-bottom: 20px;">Keep your account secure by using a strong password</p>
            <a href="change_password.php" class="btn btn-warning">
                🔒 Change Password
            </a>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
