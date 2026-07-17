<?php
date_default_timezone_set('Europe/London');
session_start();
require_once 'config/database.php';
require_once 'classes/CSRF.php';
require_once 'classes/LoginAttempts.php';

if (isset($_SESSION['user_id'])) {
    if (!empty($_SESSION['force_password_change'])) {
        header("Location: change_password.php?forced=1");
        exit;
    }

    if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'superadmin')) {
        header("Location: admin/admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$database = new Database();
$db = $database->getConnection();
$loginAttempts = new LoginAttempts($db);

$errors = array();
$warnings = array();
$email = "";

function getClientIP() {
    return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
}

function logLoginAttempt($db, $email, $ip_address, $success, $account_locked) {
    try {
        $query = "INSERT INTO login_attempts (email, ip_address, success, account_locked_at_time, attempt_time)
                  VALUES (:email, :ip_address, :success, :locked, NOW())";
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':email' => $email,
            ':ip_address' => $ip_address,
            ':success' => $success ? 1 : 0,
            ':locked' => $account_locked ? 1 : 0
        ]);
    } catch (Exception $e) {
        error_log("Login logging error: " . $e->getMessage());
        return false;
    }
}

function logActivity($user_id, $email, $action, $ip_address) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | IP: $ip_address
";

    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

$ip_address = getClientIP();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verify();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email)) {
        $errors[] = "Email is required";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    }

    if (empty($errors)) {
        if ($email === SUPER_ADMIN_EMAIL && $password === SUPER_ADMIN_PASSWORD) {
            logLoginAttempt($db, SUPER_ADMIN_EMAIL, $ip_address, true, false);

            session_regenerate_id(true);

            $_SESSION['user_id'] = SUPER_ADMIN_ID;
            $_SESSION['email'] = SUPER_ADMIN_EMAIL;
            $_SESSION['full_name'] = SUPER_ADMIN_NAME;
            $_SESSION['user_role'] = 'superadmin';
            $_SESSION['login_time'] = time();
            $_SESSION['last_activity'] = time();
            $_SESSION['user_ip'] = $ip_address;
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

            try {
                $log_query = "INSERT INTO admin_activity_logs (admin_id, admin_email, action, details, ip_address)
                              VALUES (0, :email, 'SUPER_ADMIN_LOGIN', 'Super admin logged in', :ip_address)";
                $log_stmt = $db->prepare($log_query);
                $log_stmt->execute([
                    ':email' => SUPER_ADMIN_EMAIL,
                    ':ip_address' => $ip_address
                ]);
            } catch (Exception $e) {
            }

            logActivity(SUPER_ADMIN_ID, SUPER_ADMIN_EMAIL, 'SUPER_ADMIN_LOGIN', $ip_address);

            header("Location: admin/admin_dashboard.php");
            exit;
        }

        $lockStatus = $loginAttempts->isAccountLocked($email);

        if ($lockStatus['locked']) {
            logLoginAttempt($db, $email, $ip_address, false, true);

            $timeRemaining = $loginAttempts->getTimeUntilUnlock($lockStatus['until']);
            $errors[] = "🔒 Account is locked due to too many failed login attempts.";
            $errors[] = "Please try again in: " . $timeRemaining;
            $errors[] = "Locked until: " . date('H:i:s', strtotime($lockStatus['until']));
        } else {
            $query = "SELECT user_id, email, password_hash, full_name, user_role, account_locked, failed_login_attempts, must_change_password
                      FROM users
                      WHERE email = :email
                      LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, $user['password_hash'])) {
                    logLoginAttempt($db, $email, $ip_address, true, false);

                    try {
                        $reset_query = "UPDATE users
                                        SET account_locked = 0,
                                            locked_until = NULL,
                                            failed_login_attempts = 0
                                        WHERE email = :email";
                        $reset_stmt = $db->prepare($reset_query);
                        $reset_stmt->execute([':email' => $email]);

                        $cleanup_query = "DELETE FROM login_attempts
                                          WHERE email = :email
                                          AND success = 0
                                          AND attempt_time < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
                        $cleanup_stmt = $db->prepare($cleanup_query);
                        $cleanup_stmt->execute([':email' => $email]);
                    } catch (Exception $e) {
                    }

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['user_role'] ?? 'user';
                    $_SESSION['login_time'] = time();
                    $_SESSION['last_activity'] = time();
                    $_SESSION['user_ip'] = $ip_address;
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

                    try {
                        $update_query = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
                        $update_stmt = $db->prepare($update_query);
                        $update_stmt->bindParam(':user_id', $user['user_id']);
                        $update_stmt->execute();
                    } catch (Exception $e) {
                    }

                    try {
                        $login_query = "INSERT INTO login_sessions (user_id, login_time, ip_address, user_agent, status)
                                        VALUES (:user_id, NOW(), :ip_address, :user_agent, 'active')";
                        $login_stmt = $db->prepare($login_query);
                        $login_stmt->bindParam(':user_id', $user['user_id']);
                        $login_stmt->bindParam(':ip_address', $ip_address);
                        $login_stmt->bindParam(':user_agent', $user_agent);
                        $login_stmt->execute();

                        $_SESSION['session_id'] = $db->lastInsertId();
                    } catch (Exception $e) {
                    }

                    logActivity($user['user_id'], $user['email'], 'LOGIN', $ip_address);

                    if (isset($user['must_change_password']) && (int)$user['must_change_password'] === 1) {
                        $_SESSION['force_password_change'] = true;
                        header("Location: change_password.php?forced=1");
                        exit;
                    }

                    unset($_SESSION['force_password_change']);

                    if (isset($user['user_role']) && ($user['user_role'] === 'admin' || $user['user_role'] === 'superadmin')) {
                        header("Location: admin/admin_dashboard.php");
                    } else {
                        header("Location: dashboard.php");
                    }
                    exit;
                } else {
                    try {
                        $increment_query = "UPDATE users
                                            SET failed_login_attempts = failed_login_attempts + 1
                                            WHERE email = :email";
                        $increment_stmt = $db->prepare($increment_query);
                        $increment_stmt->execute([':email' => $email]);
                    } catch (Exception $e) {
                    }

                    $new_attempts = $user['failed_login_attempts'] + 1;
                    $will_lock = ($new_attempts >= 5);

                    logLoginAttempt($db, $email, $ip_address, false, $will_lock);

                    if ($loginAttempts->shouldLockAccount($email)) {
                        $locked_until = $loginAttempts->lockAccount($email);
                        $lockout_minutes = $loginAttempts->getLockoutDuration();

                        $errors[] = "⚠️ Too many failed login attempts!";
                        $errors[] = "🔒 Your account has been locked for security.";
                        $errors[] = "Locked until: " . date('H:i:s', strtotime($locked_until));
                        $errors[] = "Please wait " . $lockout_minutes . " minutes or contact administrator.";
                    } else {
                        $remaining = $loginAttempts->getRemainingAttempts($email);
                        $errors[] = "Invalid email or password";

                        if ($remaining <= 3 && $remaining > 0) {
                            $warnings[] = "⚠️ Warning: You have " . $remaining . " attempt(s) remaining before your account is locked.";
                        }
                    }

                    logActivity('UNKNOWN', $email, 'FAILED_LOGIN_ATTEMPT', $ip_address);
                }
            } else {
                logLoginAttempt($db, $email, $ip_address, false, false);
                $loginAttempts->recordAttempt($email, $ip_address, false);

                $remaining = $loginAttempts->getRemainingAttempts($email);
                $errors[] = "Invalid email or password";

                if ($remaining <= 3 && $remaining > 0) {
                    $warnings[] = "⚠️ Warning: " . $remaining . " attempt(s) remaining before temporary lockout.";
                }

                logActivity('UNKNOWN', $email, 'FAILED_LOGIN_ATTEMPT', $ip_address);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Login - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .alert-warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .alert-info {
            background-color: #e7f3ff;
            border-left: 4px solid #2196f3;
            color: #0d47a1;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .forgot-password-link {
            margin-top: 15px;
            text-align: center;
        }

        .forgot-password-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .forgot-password-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h1>💰 Expense Tracker</h1>
                <p>Login to manage your finances</p>
            </div>

            <?php if (!empty($warnings)): ?>
                <div class="alert alert-warning">
                    <?php foreach ($warnings as $warning): ?>
                        <p><strong><?php echo htmlspecialchars($warning); ?></strong></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <?php echo CSRF::tokenField(); ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">🔐 Login</button>

                <div class="forgot-password-link">
                    <a href="recover_account.php">🔐 Forgot password? Recover with recovery code</a>
                </div>
            </form>

            <div class="auth-footer">
                <?php if (ALLOW_PUBLIC_REGISTRATION): ?>
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                <?php else: ?>
                    <p>Contact administrator to create an account</p>
                <?php endif; ?>
            </div>

            <div class="alert alert-info" style="margin-top: 20px;">
                <p><strong>🔒 Security Notice:</strong></p>
                <p style="font-size: 13px; margin-top: 5px;">
                    After 5 failed login attempts, your account will be locked for 30 minutes for security.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
