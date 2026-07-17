<?php
class LoginAttempts {
    private $db;
    private $max_attempts = 5;
    private $lockout_duration = 1800; // 30 minutes
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function recordAttempt($email, $ip_address, $success = false) {
        // NOTE: This method is deprecated - use logLoginAttempt() in login.php instead
        // Keeping for backwards compatibility
        $query = "INSERT INTO login_attempts (email, ip_address, success, account_locked_at_time) 
                  VALUES (:email, :ip_address, :success, 0)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':ip_address', $ip_address);
        $success_int = $success ? 1 : 0;
        $stmt->bindParam(':success', $success_int, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    public function getRecentFailedAttempts($email) {
        // ✅ UPDATED: Get failed attempts from users table (real-time counter)
        $query = "SELECT failed_login_attempts FROM users WHERE email = :email";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            return 0; // User doesn't exist
        }
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['failed_login_attempts'];
    }
    
    public function getRemainingAttempts($email) {
        $failed = $this->getRecentFailedAttempts($email);
        $remaining = $this->max_attempts - $failed;
        return max(0, $remaining);
    }
    
    public function shouldLockAccount($email) {
        // ✅ UPDATED: Check the failed_login_attempts counter in users table
        $query = "SELECT failed_login_attempts FROM users WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            return false; // User doesn't exist
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$user['failed_login_attempts'] >= $this->max_attempts;
    }
    
    public function lockAccount($email) {
        $locked_until = date('Y-m-d H:i:s', time() + $this->lockout_duration);
        
        $query = "UPDATE users 
                  SET account_locked = 1, 
                      locked_until = :locked_until,
                      failed_login_attempts = :attempts
                  WHERE email = :email";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':locked_until', $locked_until);
        $stmt->bindParam(':attempts', $this->max_attempts, PDO::PARAM_INT);
        $stmt->execute();
        
        return $locked_until;
    }
    
    public function isAccountLocked($email) {
        $query = "SELECT account_locked, locked_until 
                  FROM users 
                  WHERE email = :email";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            return ['locked' => false, 'until' => null];
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user['account_locked'] && $user['locked_until']) {
            if (strtotime($user['locked_until']) > time()) {
                return ['locked' => true, 'until' => $user['locked_until']];
            } else {
                // Lock expired - auto unlock
                $this->unlockAccount($email);
            }
        }
        
        return ['locked' => false, 'until' => null];
    }
    
    public function unlockAccount($email) {
        $query = "UPDATE users 
                  SET account_locked = 0, 
                      locked_until = NULL,
                      failed_login_attempts = 0
                  WHERE email = :email";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        return $stmt->execute();
    }
    
    public function resetAttempts($email) {
        // ✅ DEPRECATED: Use direct SQL in login.php instead
        // This method is no longer called from login.php
        // Keeping for backwards compatibility or manual admin unlocks
        
        // Only clean up OLD failed attempts (older than 24 hours)
        $delete_query = "DELETE FROM login_attempts 
                        WHERE email = :email 
                        AND success = 0 
                        AND attempt_time < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $delete_stmt = $this->db->prepare($delete_query);
        $delete_stmt->bindParam(':email', $email);
        $delete_stmt->execute();
        
        // Reset user account lock status and failed attempts counter
        $update_query = "UPDATE users 
                         SET account_locked = 0,
                             locked_until = NULL,
                             failed_login_attempts = 0
                         WHERE email = :email";
        
        $update_stmt = $this->db->prepare($update_query);
        $update_stmt->bindParam(':email', $email);
        return $update_stmt->execute();
    }
    
    public function getLockoutDuration() {
        return $this->lockout_duration / 60; // Returns minutes
    }
    
    public function getTimeUntilUnlock($locked_until) {
        $remaining = strtotime($locked_until) - time();
        
        if ($remaining <= 0) {
            return "Account unlocked";
        }
        
        $minutes = floor($remaining / 60);
        $seconds = $remaining % 60;
        
        return $minutes . " min " . $seconds . " sec";
    }
}
?>
