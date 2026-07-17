<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'classes/CSRF.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['email'];
$forced_password_change = isset($_SESSION['force_password_change']) && $_SESSION['force_password_change'] === true;

$errors = array();
$success = "";

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    CSRF::verify();

    $current_password = $_POST['current_password'] ?? '';
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (!$forced_password_change && empty($current_password)) {
        $errors[] = "Current password is required";
    }

    if (empty($new_password)) {
        $errors[] = "New password is required";
    } elseif (strlen($new_password) < 8) {
        $errors[] = "New password must be at least 8 characters";
    } elseif (strlen($new_password) > 255) {
        $errors[] = "New password must not exceed 255 characters";
    } elseif (!preg_match('/[A-Z]/', $new_password)) {
        $errors[] = "New password must contain at least one uppercase letter";
    } elseif (!preg_match('/[a-z]/', $new_password)) {
        $errors[] = "New password must contain at least one lowercase letter";
    } elseif (!preg_match('/[0-9]/', $new_password)) {
        $errors[] = "New password must contain at least one number";
    } elseif (preg_match('/\s/', $new_password)) {
        $errors[] = "Password cannot contain spaces";
    }

    if (!$forced_password_change && !empty($current_password) && !empty($new_password) && $current_password === $new_password) {
        $errors[] = "New password must be different from current password";
    }

    if (empty($confirm_password)) {
        $errors[] = "Please confirm your new password";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }

    if (empty($errors)) {
        $query = "SELECT password_hash FROM users WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $errors[] = "User account not found. Please login again.";
        } elseif (!$forced_password_change && !password_verify($current_password, $user['password_hash'])) {
            $errors[] = "Current password is incorrect";
            logPasswordActivity($user_id, $user_email, 'FAILED_PASSWORD_CHANGE', 'Incorrect current password');
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update_query = "UPDATE users
                             SET password_hash = :password_hash,
                                 must_change_password = 0,
                                 updated_at = NOW()
                             WHERE user_id = :user_id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':password_hash', $hashed_password);
            $update_stmt->bindParam(':user_id', $user_id);

            if ($update_stmt->execute()) {
                unset($_SESSION['force_password_change']);
                $success = "Password changed successfully! For security, please login again.";

                logPasswordActivity($user_id, $user_email, 'PASSWORD_CHANGE_SUCCESS', 'Password updated successfully');

                session_regenerate_id(true);
                $_POST = array();

                // Optional: force logout after success
                // header("refresh:3;url=logout.php");
            } else {
                $errors[] = "Failed to update password. Please try again.";
                logPasswordActivity($user_id, $user_email, 'PASSWORD_CHANGE_ERROR', 'Database update failed');
            }
        }
    } else {
        logPasswordActivity(
            $user_id,
            $user_email,
            'PASSWORD_CHANGE_VALIDATION_ERROR',
            'Validation failed: ' . implode(', ', $errors)
        );
    }
}

// Function to log password change activity
function logPasswordActivity($user_id, $email, $action, $details = '') {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $log_file = $log_dir . '/security_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

    $log_entry = "[$timestamp] SECURITY EVENT: $action | User ID: $user_id | Email: $email | IP: $ip_address | Details: $details | User Agent: $user_agent\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);

    if (strpos($action, 'FAILED') !== false || strpos($action, 'ERROR') !== false) {
        error_log("SECURITY: $action - User: $user_id ($email) - IP: $ip_address - $details");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Change Password - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>🔐 Change Password</h1>
            <p class="subtitle">Update your account password securely</p>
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
            <h2>Update Password</h2>

            <?php if ($forced_password_change): ?>
                <div class="alert alert-warning" style="margin-bottom: 25px;">
                    <p><strong>⚠️ Password Reset Required:</strong></p>
                    <p style="margin: 5px 0;">An administrator reset your password. You must set a new password before continuing.</p>
                </div>
            <?php endif; ?>

            <div class="alert alert-info" style="margin-bottom: 25px;">
                <p><strong>🔒 Password Requirements:</strong></p>
                <ul style="margin: 10px 0 0 20px;">
                    <li>Minimum 8 characters</li>
                    <li>At least one uppercase letter (A-Z)</li>
                    <li>At least one lowercase letter (a-z)</li>
                    <li>At least one number (0-9)</li>
                    <li>No spaces allowed</li>
                    <li>Must be different from your previous password</li>
                </ul>
            </div>

            <div class="alert alert-warning" style="margin-bottom: 25px;">
                <p><strong>⚠️ Security Notice:</strong></p>
                <p style="margin: 5px 0;">After changing your password, your session will be refreshed for security. Make sure to remember your new password.</p>
            </div>

            <form method="POST" action="" class="form-horizontal" id="passwordForm">
                <?php echo CSRF::tokenField(); ?>

                <?php if (!$forced_password_change): ?>
                    <div class="form-group">
                        <label for="current_password">Current Password *</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password" autofocus>
                        <small>Enter your existing password to verify your identity</small>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="new_password">New Password *</label>
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        minlength="8"
                        maxlength="255"
                        required
                        autocomplete="new-password"
                        <?php echo $forced_password_change ? 'autofocus' : ''; ?>
                    >
                    <small>Must be 8-255 characters with uppercase, lowercase, and numbers</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="255" required autocomplete="new-password">
                    <small>Re-enter your new password to confirm</small>
                </div>

                <div id="password-strength" class="password-strength" style="margin-bottom: 20px;"></div>

                <div class="form-actions">
                    <button type="submit" name="change_password" class="btn btn-primary">
                        🔒 Change Password
                    </button>
                    <?php if (!$forced_password_change): ?>
                        <a href="profile.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="content-box" style="max-width: 600px; margin-top: 20px;">
            <h3>📋 Security Best Practices</h3>
            <ul style="margin: 15px 0 0 20px; line-height: 1.8;">
                <li><strong>Use unique passwords</strong> - Don't reuse passwords from other websites</li>
                <li><strong>Use a password manager</strong> - Consider tools like LastPass, 1Password, or Bitwarden</li>
                <li><strong>Enable two-factor authentication</strong> - Add an extra layer of security (coming soon)</li>
                <li><strong>Change regularly</strong> - Update your password every 3-6 months</li>
                <li><strong>Never share</strong> - Don't share your password with anyone</li>
            </ul>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        const newPassword = document.getElementById('new_password');
        const strengthDiv = document.getElementById('password-strength');
        const confirmPassword = document.getElementById('confirm_password');
        const passwordForm = document.getElementById('passwordForm');

        newPassword.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            let feedback = [];

            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }

            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            if (password.length >= 16) strength++;

            if (/[A-Z]/.test(password)) {
                strength++;
            } else {
                feedback.push('Add uppercase letters');
            }

            if (/[a-z]/.test(password)) {
                strength++;
            } else {
                feedback.push('Add lowercase letters');
            }

            if (/[0-9]/.test(password)) {
                strength++;
            } else {
                feedback.push('Add numbers');
            }

            if (/[^A-Za-z0-9]/.test(password)) {
                strength++;
            } else {
                feedback.push('Add special characters (!@#$%^&*)');
            }

            if (/\s/.test(password)) {
                feedback.push('Remove spaces');
                strength = Math.max(0, strength - 2);
            }

            let strengthText = '';
            let strengthClass = '';
            let strengthPercent = 0;

            if (strength <= 2) {
                strengthText = 'Weak';
                strengthClass = 'strength-weak';
                strengthPercent = 33;
            } else if (strength <= 4) {
                strengthText = 'Medium';
                strengthClass = 'strength-medium';
                strengthPercent = 66;
            } else {
                strengthText = 'Strong';
                strengthClass = 'strength-strong';
                strengthPercent = 100;
            }

            let html = '<div class="strength-bar ' + strengthClass + '">';
            html += '<div class="strength-fill" style="width: ' + strengthPercent + '%"></div>';
            html += '</div>';
            html += '<div class="strength-text ' + strengthClass + '">Password Strength: ' + strengthText + '</div>';

            if (feedback.length > 0) {
                html += '<small style="color: #888;">Suggestions: ' + feedback.join(', ') + '</small>';
            }

            strengthDiv.innerHTML = html;
        });

        passwordForm.addEventListener('submit', function(e) {
            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                alert('⚠️ New passwords do not match. Please check and try again.');
                confirmPassword.focus();
            }
        });
    </script>
</body>
</html>