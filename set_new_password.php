<?php
session_start();
require_once 'config/database.php';
require_once 'classes/CSRF.php';

// Check if user is in the middle of a password reset
if (empty($_SESSION['password_reset_user_id']) || empty($_SESSION['password_reset_email'])) {
    // No active reset session → redirect to recover page
    header("Location: recover_account.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['password_reset_user_id'];
$user_email = $_SESSION['password_reset_email'];

$errors = array();
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_new_password'])) {
    CSRF::verify();

    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password)) {
        $errors[] = "New password is required";
    } elseif (strlen($new_password) < 8) {
        $errors[] = "New password must be at least 8 characters";
    } elseif (!preg_match("/[A-Z]/", $new_password)) {
        $errors[] = "New password must contain at least one uppercase letter";
    } elseif (!preg_match("/[a-z]/", $new_password)) {
        $errors[] = "New password must contain at least one lowercase letter";
    } elseif (!preg_match("/[0-9]/", $new_password)) {
        $errors[] = "New password must contain at least one number";
    } elseif (preg_match("/\s/", $new_password)) {
        $errors[] = "Password cannot contain spaces";
    }

    if (empty($confirm_password)) {
        $errors[] = "Please confirm your new password";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }

    if (empty($errors)) {
        // Hash new password
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

        // Update password in database
        $query = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':password_hash', $hashed_password);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $success = "Password changed successfully! You can now login with your new password.";

            // Clear reset session
            unset($_SESSION['password_reset_user_id']);
            unset($_SESSION['password_reset_email']);

            // Clear form
            $_POST = array();
        } else {
            $errors[] = "Failed to update password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>🔐 Set New Password</h1>
            <p class="subtitle">Create a new password for your account</p>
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
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <div class="content-box" style="max-width: 600px;">
            <h2>Create New Password</h2>

            <div class="alert alert-info" style="margin-bottom: 25px;">
                <p><strong>🔒 Password Requirements:</strong></p>
                <ul style="margin: 10px 0 0 20px;">
                    <li>Minimum 8 characters</li>
                    <li>At least one uppercase letter (A-Z)</li>
                    <li>At least one lowercase letter (a-z)</li>
                    <li>At least one number (0-9)</li>
                    <li>No spaces allowed</li>
                </ul>
            </div>

            <form method="POST" action="">
                <?php echo CSRF::tokenField(); ?>

                <div class="form-group">
                    <label for="new_password">New Password *</label>
                    <input type="password" id="new_password" name="new_password"
                           minlength="8" maxlength="255" required autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="8" maxlength="255" required autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" name="set_new_password" class="btn btn-primary">
                        🔒 Set New Password
                    </button>
                    <a href="login.php" class="btn btn-secondary">Back to Login</a>
                </div>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>