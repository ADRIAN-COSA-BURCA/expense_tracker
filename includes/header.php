<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'superadmin');

$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Guest';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'guest';

// Calculate session duration only if logged in
$session_duration = '';
$login_time_display = '';

if ($is_logged_in && isset($_SESSION['login_time'])) {
    $current_time = time();
    $duration = $current_time - $_SESSION['login_time'];

    $hours = floor($duration / 3600);
    $minutes = floor(($duration % 3600) / 60);

    if ($hours > 0) {
        $session_duration = "{$hours}h {$minutes}m";
    } else {
        $session_duration = "{$minutes}m";
    }

    $login_time_display = date('H:i', $_SESSION['login_time']);

    // Update last activity timestamp only for logged-in users
    $_SESSION['last_activity'] = time();
}
?>

<nav class="main-nav">
    <div class="nav-container">
        <div class="nav-brand">
            <a href="<?php echo $is_logged_in ? 'dashboard.php' : 'index.php'; ?>">💰 Expense Tracker</a>

            <?php if ($is_logged_in): ?>
                <a href="import_transactions.php">📥 Import CSV</a>
                <a href="export_transactions.php">📤 Export CSV</a>
            <?php endif; ?>
        </div>

        <ul class="nav-menu">
            <?php if ($is_logged_in): ?>
                <li><a href="dashboard.php" class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
                <li><a href="transactions.php" class="<?php echo $current_page === 'transactions.php' ? 'active' : ''; ?>">Transactions</a></li>
                <li><a href="budgets.php" class="<?php echo $current_page === 'budgets.php' ? 'active' : ''; ?>">Budgets</a></li>
                <li><a href="categories.php" class="<?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">Categories</a></li>
            <?php else: ?>
                <li><a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                <li><a href="login.php" class="<?php echo $current_page === 'login.php' ? 'active' : ''; ?>">Login</a></li>
                <li><a href="recover_account.php" class="<?php echo $current_page === 'recover_account.php' ? 'active' : ''; ?>">Recover Account</a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-user">
            <?php if ($is_logged_in): ?>
                <div class="user-display">
                    <span class="user-icon">👤</span>
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($full_name); ?></span>
                        <?php if ($session_duration): ?>
                            <span class="session-duration" title="Logged in at <?php echo htmlspecialchars($login_time_display); ?>">
                                ⏱️ <?php echo htmlspecialchars($session_duration); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="dropdown-toggle" type="button">▼</button>
                    <ul class="dropdown-menu">
                        <li class="dropdown-header">
                            <strong><?php echo htmlspecialchars($full_name); ?></strong>
                            <?php if (!empty($email)): ?>
                                <small><?php echo htmlspecialchars($email); ?></small>
                            <?php endif; ?>
                            <?php if ($login_time_display): ?>
                                <small style="color: #888;">
                                    🕒 Logged in: <?php echo htmlspecialchars($login_time_display); ?> (<?php echo htmlspecialchars($session_duration); ?>)
                                </small>
                            <?php endif; ?>
                        </li>
                        <li><hr></li>
                        <li><a href="profile.php">⚙️ Profile Settings</a></li>
                        <li><a href="login_history.php">📊 Login History</a></li>
                        <li><a href="change_password.php">🔐 Change Password</a></li>
                        <?php if ($is_admin): ?>
                            <li><a href="<?php echo $user_role === 'superadmin' ? 'admin/admin_dashboard.php' : 'admin_panel.php'; ?>">👑 Admin Panel</a></li>
                        <?php endif; ?>
                        <li><hr></li>
                        <li><a href="logout.php" class="logout-link">🚪 Logout</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="guest-links">
                    <a href="login.php" class="guest-btn">🔐 Login</a>
                    <a href="recover_account.php" class="guest-btn secondary">🔑 Recover</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<style>
.nav-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 30px;
    background: white;
    border-bottom: 2px solid #e0e0e0;
}

.nav-brand {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.nav-brand a {
    font-size: 20px;
    font-weight: 700;
    color: #667eea;
    text-decoration: none;
}

.nav-menu {
    display: flex;
    gap: 25px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-menu li a {
    color: #666;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.2s;
}

.nav-menu li a:hover {
    background: #f5f5f5;
    color: #667eea;
}

.nav-menu li a.active {
    background: #667eea;
    color: white;
}

.nav-user {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-display {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    background: #f5f5f5;
    border-radius: 8px;
}

.user-icon {
    font-size: 20px;
}

.user-info {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.user-name {
    font-weight: 600;
    font-size: 14px;
    color: #333;
    line-height: 1.2;
}

.session-duration {
    font-size: 11px;
    color: #888;
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 4px;
    cursor: help;
}

.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-toggle {
    background: transparent;
    border: none;
    color: #667eea;
    cursor: pointer;
    font-size: 14px;
    padding: 8px 10px;
    transition: color 0.2s;
    border-radius: 6px;
}

.dropdown-toggle:hover {
    background: #f5f5f5;
    color: #5568d3;
}

.dropdown-menu {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 1000;
    margin-top: 8px;
    overflow: hidden;
    min-width: 250px;
}

.dropdown:hover .dropdown-menu {
    display: block;
}

.dropdown-header {
    padding: 12px 16px;
    background: #f5f5f5;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.dropdown-header strong {
    font-size: 14px;
    color: #333;
}

.dropdown-header small {
    font-size: 12px;
    color: #666;
    display: block;
}

.dropdown-menu li {
    list-style: none;
}

.dropdown-menu li a {
    display: block;
    padding: 10px 16px;
    color: #333;
    text-decoration: none;
    transition: background 0.2s;
}

.dropdown-menu li a:hover {
    background: #f5f5f5;
}

.dropdown-menu a.logout-link {
    color: #f44336;
    font-weight: 600;
}

.dropdown-menu a.logout-link:hover {
    background: #ffebee;
}

.dropdown-menu hr {
    margin: 5px 0;
    border: none;
    border-top: 1px solid #e0e0e0;
}

.guest-links {
    display: flex;
    gap: 10px;
}

.guest-btn {
    display: inline-block;
    padding: 8px 14px;
    background: #667eea;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
    transition: background 0.2s;
}

.guest-btn:hover {
    background: #5568d3;
}

.guest-btn.secondary {
    background: #6c757d;
}

.guest-btn.secondary:hover {
    background: #5a6268;
}

@media (max-width: 768px) {
    .nav-container {
        flex-direction: column;
        gap: 15px;
        padding: 15px;
    }

    .nav-menu {
        flex-direction: column;
        width: 100%;
        gap: 10px;
    }

    .nav-menu li a {
        display: block;
        text-align: center;
    }

    .user-display {
        padding: 6px 10px;
    }

    .user-name {
        font-size: 13px;
    }

    .session-duration {
        font-size: 10px;
    }

    .guest-links {
        flex-direction: column;
        width: 100%;
    }

    .guest-btn {
        text-align: center;
    }
}
</style>

<script>
setInterval(function() {
    <?php if ($is_logged_in && isset($_SESSION['login_time'])): ?>
    let loginTime = <?php echo (int) $_SESSION['login_time']; ?>;
    let currentTime = Math.floor(Date.now() / 1000);
    let duration = currentTime - loginTime;

    let hours = Math.floor(duration / 3600);
    let minutes = Math.floor((duration % 3600) / 60);

    let durationText = hours > 0 ? hours + 'h ' + minutes + 'm' : minutes + 'm';

    let sessionInfoElement = document.querySelector('.session-duration');
    if (sessionInfoElement) {
        sessionInfoElement.innerHTML = '⏱️ ' + durationText;
    }
    <?php endif; ?>
}, 60000);
</script>