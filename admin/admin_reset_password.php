<?php
session_start();
require_once '../config/database.php';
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

$errors = array();
$success = '';
$generated_password = '';
$target_user = null;

$target_user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

if ($target_user_id <= 0) {
    header('Location: admin_users.php');
    exit();
}

$query = "SELECT user_id, full_name, email, user_role, is_active, account_locked FROM users WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $target_user_id]);
$target_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$target_user) {
    $_SESSION['admin_error'] = 'User not found.';
    header('Location: admin_users.php');
    exit();
}

if ($target_user['user_id'] == $_SESSION['user_id']) {
    $errors[] = 'You cannot reset your own password from the admin reset page.';
}

if ($_SESSION['user_role'] === 'admin' && ($target_user['user_role'] === 'admin' || $target_user['user_role'] === 'superadmin')) {
    $errors[] = 'Only superadmin can reset admin or superadmin passwords.';
}

function generateTemporaryPassword($length = 12) {
    $lower = 'abcdefghjkmnpqrstuvwxyz';
    $upper = 'ABCDEFGHJKMNPQRSTUVWXYZ';
    $numbers = '23456789';
    $special = '!@#$%&*';

    $password = [
        $lower[random_int(0, strlen($lower) - 1)],
        $upper[random_int(0, strlen($upper) - 1)],
        $numbers[random_int(0, strlen($numbers) - 1)],
        $special[random_int(0, strlen($special) - 1)]
    ];

    $all = $lower . $upper . $numbers . $special;
    for ($i = 4; $i < $length; $i++) {
        $password[] = $all[random_int(0, strlen($all) - 1)];
    }

    shuffle($password);
    return implode('', $password);
}

function logAdminPasswordReset($db, $admin_id, $admin_email, $target_user, $details) {
    try {
        $query = "INSERT INTO admin_activity_logs 
                  (admin_id, admin_email, action, target_user_id, target_user_email, details, ip_address)
                  VALUES (:admin_id, :admin_email, 'PASSWORD_RESET', :target_user_id, :target_user_email, :details, :ip_address)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':admin_id' => $admin_id,
            ':admin_email' => $admin_email,
            ':target_user_id' => $target_user['user_id'],
            ':target_user_email' => $target_user['email'],
            ':details' => $details,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'
        ]);
    } catch (Exception $e) {
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && empty($errors)) {
    CSRF::verify();

    $mode = $_POST['reset_mode'] ?? 'manual';
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($mode === 'generate') {
        $generated_password = generateTemporaryPassword(12);
        $new_password = $generated_password;
        $confirm_password = $generated_password;
    }

    if (empty($new_password)) {
        $errors[] = 'New temporary password is required.';
    } elseif (strlen($new_password) < 8) {
        $errors[] = 'Temporary password must be at least 8 characters.';
    } elseif (strlen($new_password) > 255) {
        $errors[] = 'Temporary password must not exceed 255 characters.';
    } elseif (!preg_match('/[A-Z]/', $new_password)) {
        $errors[] = 'Temporary password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $new_password)) {
        $errors[] = 'Temporary password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $new_password)) {
        $errors[] = 'Temporary password must contain at least one number.';
    } elseif (preg_match('/\s/', $new_password)) {
        $errors[] = 'Temporary password cannot contain spaces.';
    }

    if ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $update_query = "UPDATE users
                         SET password_hash = :password_hash,
                             must_change_password = 1,
                             account_locked = 0,
                             locked_until = NULL,
                             failed_login_attempts = 0,
                             updated_at = NOW()
                         WHERE user_id = :user_id";
        $update_stmt = $db->prepare($update_query);
        $updated = $update_stmt->execute([
            ':password_hash' => $password_hash,
            ':user_id' => $target_user['user_id']
        ]);

        if ($updated) {
            $success = 'Password reset successfully. The user must change password at next login.';
            $detail_message = 'Admin reset password for ' . $target_user['full_name'] . ' (' . $target_user['email'] . '). Forced password change enabled.';
            logAdminPasswordReset($db, $_SESSION['user_id'], $_SESSION['email'], $target_user, $detail_message);
        } else {
            $errors[] = 'Failed to reset password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Reset User Password - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .reset-wrapper { max-width: 760px; margin: 0 auto; }
        .reset-card { background: white; border-radius: 1rem; padding: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .user-summary { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; margin-bottom: 1.5rem; }
        .user-summary p { margin: 0.35rem 0; }
        .mode-options { display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .mode-box { flex: 1; min-width: 220px; padding: 1rem; border: 2px solid #e5e7eb; border-radius: 0.75rem; background: #fff; }
        .generated-box { margin-top: 1rem; padding: 1rem; border-radius: 0.75rem; background: #fef3c7; border: 1px solid #f59e0b; }
        .generated-box code { display: inline-block; margin-top: 0.5rem; font-size: 1.1rem; font-weight: 700; background: #fff; padding: 0.5rem 0.75rem; border-radius: 0.5rem; }
        .form-actions { display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1.5rem; }
        @media (max-width: 768px) {
            .reset-card { padding: 1.25rem; }
            .form-actions .btn { width: 100%; text-align: center; }
        }
    </style>
    <script>
        function toggleResetMode() {
            const mode = document.querySelector('input[name="reset_mode"]:checked').value;
            const manualFields = document.getElementById('manual-fields');
            if (mode === 'generate') {
                manualFields.style.display = 'none';
            } else {
                manualFields.style.display = 'block';
            }
        }
    </script>
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>

    <div class="admin-container">
        <div class="admin-content reset-wrapper">
            <div class="page-header">
                <h1>🔑 Reset User Password</h1>
                <p>Create a temporary password and force the user to change it at next login</p>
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

            <div class="reset-card">
                <div class="user-summary">
                    <p><strong>User:</strong> <?php echo htmlspecialchars($target_user['full_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($target_user['email']); ?></p>
                    <p><strong>Role:</strong> <?php echo htmlspecialchars($target_user['user_role']); ?></p>
                    <p><strong>Status:</strong> <?php echo $target_user['account_locked'] ? 'Locked' : 'Active / Available'; ?></p>
                </div>

                <form method="POST" action="">
                    <?php echo CSRF::tokenField(); ?>

                    <div class="mode-options">
                        <label class="mode-box">
                            <input type="radio" name="reset_mode" value="manual" checked onchange="toggleResetMode()">
                            <strong>Set temporary password manually</strong>
                            <div>Admin types the temporary password.</div>
                        </label>

                        <label class="mode-box">
                            <input type="radio" name="reset_mode" value="generate" onchange="toggleResetMode()">
                            <strong>Generate temporary password automatically</strong>
                            <div>System creates a strong temporary password.</div>
                        </label>
                    </div>

                    <div id="manual-fields">
                        <div class="form-group">
                            <label for="new_password">Temporary Password *</label>
                            <input type="password" id="new_password" name="new_password" minlength="8" maxlength="255" autocomplete="new-password">
                            <small>Use at least 8 characters, including uppercase, lowercase, and numbers.</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Temporary Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="255" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="alert alert-warning" style="margin-top: 1rem;">
                        <p><strong>⚠️ Important:</strong> This will replace the user's existing password, unlock the account if needed, and force a password change at next login.</p>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="reset_password" class="btn btn-primary">🔐 Reset Password</button>
                        <a href="admin_users.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>

                <?php if (!empty($generated_password)): ?>
                    <div class="generated-box">
                        <strong>Temporary password generated successfully:</strong>
                        <br>
                        <code><?php echo htmlspecialchars($generated_password); ?></code>
                        <p style="margin-top: 0.75rem;">Copy this now and share it securely with the user. It will not be shown again after you leave this page.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        toggleResetMode();
    </script>
</body>
</html>
