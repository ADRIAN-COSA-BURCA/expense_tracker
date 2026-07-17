<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect guests
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Force password change before allowing access to protected pages
$current_script = basename($_SERVER['PHP_SELF']);
$allowed_forced_pages = ['change_password.php', 'logout.php'];

if (!empty($_SESSION['force_password_change']) && !in_array($current_script, $allowed_forced_pages, true)) {
    header("Location: change_password.php?forced=1");
    exit();
}

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self';");

// Block attempts to pass session ID in request
if (isset($_GET['PHPSESSID']) || isset($_POST['PHPSESSID'])) {
    logSecurityEvent($_SESSION['user_id'] ?? 'UNKNOWN', 'SESSION_FIXATION_ATTEMPT', 'Session ID passed in request');
    session_unset();
    session_destroy();
    header("Location: login.php?error=security");
    exit();
}

// Idle timeout
$timeout_duration = 1800;

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    if (isset($_SESSION['user_id'], $_SESSION['email'])) {
        logSessionTimeout($_SESSION['user_id'], $_SESSION['email'], $_SESSION['session_id'] ?? null);
    }

    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

$_SESSION['last_activity'] = time();

// Session fingerprint check
$current_user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
$current_ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
$current_fingerprint = hash('sha256', $current_user_agent);

if (!isset($_SESSION['session_fingerprint'])) {
    $_SESSION['session_fingerprint'] = $current_fingerprint;
} elseif (!hash_equals($_SESSION['session_fingerprint'], $current_fingerprint)) {
    logSecurityEvent(
        $_SESSION['user_id'] ?? 'UNKNOWN',
        'SESSION_HIJACK_ATTEMPT',
        'User agent fingerprint mismatch from IP: ' . $current_ip
    );

    session_unset();
    session_destroy();
    header("Location: login.php?error=security");
    exit();
}

// Optional soft IP check: log changes, but do not force logout
if (isset($_SESSION['user_ip']) && $_SESSION['user_ip'] !== $current_ip) {
    logSecurityEvent(
        $_SESSION['user_id'] ?? 'UNKNOWN',
        'SESSION_IP_CHANGED',
        'Previous IP: ' . $_SESSION['user_ip'] . ' | Current IP: ' . $current_ip
    );

    $_SESSION['user_ip'] = $current_ip;
}

// Session regeneration
$session_regen_duration = 900;

if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif ((time() - $_SESSION['last_regeneration']) > $session_regen_duration) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Legacy CSRF compatibility
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

function verify_csrf_token() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('CSRF token validation failed. Please refresh and try again.');
    }
    return true;
}

function logSessionTimeout($user_id, $email, $session_id) {
    $log_dir = __DIR__ . '/../logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: SESSION_TIMEOUT | Session ID: $session_id\n";

    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);

    if ($session_id) {
        try {
            require_once __DIR__ . '/../config/database.php';
            $database = new Database();
            $db = $database->getConnection();

            $query = "UPDATE login_sessions
                      SET logout_time = NOW(),
                          status = 'timeout',
                          session_duration = TIMESTAMPDIFF(SECOND, login_time, NOW())
                      WHERE session_id = :session_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':session_id', $session_id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Failed to update session timeout in database: ' . $e->getMessage());
        }
    }
}

function logSecurityEvent($user_id, $event_type, $details = '') {
    $log_dir = __DIR__ . '/../logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $log_file = $log_dir . '/security_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

    $log_entry = "[$timestamp] SECURITY EVENT: $event_type | User ID: $user_id | IP: $ip_address | Details: $details | User Agent: $user_agent\n";

    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    error_log("SECURITY: $event_type - User: $user_id - IP: $ip_address - $details");
}
?>