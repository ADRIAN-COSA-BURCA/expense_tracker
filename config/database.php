<?php
// =============================================
// EXPENSE TRACKER - CONFIGURATION
// =============================================

// =============================================
// SUPER ADMIN CONFIGURATION (HARDCODED)
// =============================================
// Change these credentials before deployment!

define('SUPER_ADMIN_EMAIL', getenv('SUPER_ADMIN_EMAIL') ?: '');
define('SUPER_ADMIN_PASSWORD', getenv('SUPER_ADMIN_PASSWORD') ?: '');
define('SUPER_ADMIN_NAME', 'Super Administrator');
define('SUPER_ADMIN_ID', 0); // Special ID (0 = not in database)

// =============================================
// SYSTEM SETTINGS
// =============================================

define('ALLOW_PUBLIC_REGISTRATION', true);

define('SESSION_TIMEOUT', 1800);        // 30 minutes for regular users
define('ADMIN_SESSION_TIMEOUT', 900);   // 15 minutes for admin panel

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 1800);       // 30 minutes in seconds

date_default_timezone_set('Europe/London');

// =============================================
// DATABASE CLASS (ENV-AWARE)
// =============================================

class Database {
    private $host;
    private $port;
    private $db_name;
    private $username;
    private $password;
    public  $conn;

    public function __construct() {
        // In Docker, these are set via docker-compose.yml
        // In XAMPP, they will be empty and we fall back to local defaults
        $this->host     = getenv('DB_HOST')     ?: '127.0.0.1';
        $this->port     = getenv('DB_PORT')     ?: '3306';
        $this->db_name  = getenv('DB_NAME')     ?: 'expense_tracker_db';
        $this->username = getenv('DB_USER')     ?: 'root';
        $this->password = getenv('DB_PASSWORD') ?: '';

        // If you use a password for root in XAMPP, set the fallback here:
        // $this->password = getenv('DB_PASSWORD') ?: 'your_xampp_root_password';
    }

    public function getConnection() {
        $this->conn = null;

        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password);

            // PDO options
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

            // Align DB timezone with UTC
            $this->conn->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            error_log("Database connection error ({$this->host}:{$this->port} / {$this->db_name}): " . $e->getMessage());
            die("❌ Database connection failed. Please contact support.");
        }

        return $this->conn;
    }

    // Optional singleton helper
    public static function getInstance() {
        static $instance = null;
        if ($instance === null) {
            $instance = new Database();
        }
        return $instance;
    }
}

// =============================================
// GLOBAL CONNECTION (backwards compatibility)
// =============================================
$database = new Database();
$db = $database->getConnection();