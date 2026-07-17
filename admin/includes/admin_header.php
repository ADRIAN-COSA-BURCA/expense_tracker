<div class="adm-top-bar">
    <div class="adm-top-container">
        <div class="adm-brand">
            <span class="adm-menu-toggle" id="admMenuToggle">☰</span>
            <h1 class="adm-title">🛡️ Admin Panel</h1>
        </div>
        
        <nav class="adm-nav" id="admNav">
    <a href="admin_dashboard.php" class="adm-link">📊 Dashboard</a>
    <a href="admin_users.php" class="adm-link">👥 Users</a>
    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'superadmin'): ?>
        <a href="create_user.php" class="adm-link">➕ Create User</a>
    <?php endif; ?>
    <a href="admin_security_logs.php" class="adm-link">🔒 Security</a>
    <a href="admin_activity_logs.php" class="adm-link">📋 Activity</a>
</nav>

        
        <div class="adm-user-info">
            <span class="adm-username"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="../dashboard.php" class="adm-link">👤 User View</a>
            <a href="../logout.php" class="adm-link adm-logout">🚪 Logout</a>
        </div>
    </div>
</div>

<style>
/* ISOLATED ADMIN HEADER - NO CONFLICTS */
.adm-top-bar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    position: sticky;
    top: 0;
    z-index: 9999;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    width: 100%;
}

.adm-top-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 1rem 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
}

.adm-brand {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.adm-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0;
    color: white;
}

.adm-menu-toggle {
    display: none;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0.5rem;
    user-select: none;
}

.adm-nav {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.adm-link {
    color: white;
    text-decoration: none;
    padding: 0.6rem 1.2rem;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
    white-space: nowrap;
    display: inline-block;
    font-weight: 500;
}

.adm-link:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-1px);
}

.adm-logout {
    color: #fecaca !important;
}

.adm-logout:hover {
    background: rgba(239,68,68,0.2) !important;
}

.adm-user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.adm-username {
    font-weight: 600;
    color: white;
}

/* MOBILE RESPONSIVE */
@media (max-width: 768px) {
    .adm-menu-toggle {
        display: inline-block;
    }
    
    .adm-top-container {
        flex-wrap: wrap;
        padding: 1rem;
    }
    
    .adm-nav {
        display: none;
        flex-direction: column;
        width: 100%;
        order: 3;
        padding-top: 1rem;
        border-top: 1px solid rgba(255,255,255,0.3);
        gap: 0.5rem;
    }
    
    .adm-nav.adm-active {
        display: flex;
    }
    
    .adm-link {
        width: 100%;
        text-align: left;
    }
    
    .adm-user-info {
        width: 100%;
        order: 4;
        flex-direction: column;
        align-items: flex-start;
        padding-top: 1rem;
        border-top: 1px solid rgba(255,255,255,0.3);
        gap: 0.5rem;
    }
    
    .adm-username {
        font-size: 0.9rem;
    }
}
</style>

<script>
(function() {
    const toggle = document.getElementById('admMenuToggle');
    const nav = document.getElementById('admNav');
    
    if (toggle && nav) {
        toggle.addEventListener('click', function() {
            nav.classList.toggle('adm-active');
        });
    }
})();
</script>
