<?php
class User {
    private $conn;
    private $table = "users";
    private $max_failed_attempts = 5;
    private $lockout_time = 900; // 15 minutes in seconds
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // ============================================
    // REGISTRATION & VERIFICATION
    // ============================================
    
    // Check if email already exists
    public function emailExists($email) {
        $query = "SELECT user_id FROM " . $this->table . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
    
    // Register new user with email verification
    public function register($email, $password, $full_name, $send_verification = false) {
        // Check if email exists
        if ($this->emailExists($email)) {
            return array('success' => false, 'message' => 'Email already exists');
        }
        
        // Generate verification token if needed
        $verification_token = $send_verification ? bin2hex(random_bytes(32)) : null;
        
        $query = "INSERT INTO " . $this->table . " 
                  (email, password_hash, full_name, user_role, is_verified, verification_token) 
                  VALUES (:email, :password_hash, :full_name, 'user', :is_verified, :token)";
        
        $stmt = $this->conn->prepare($query);
        
        // Hash password with bcrypt
        $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $is_verified = $send_verification ? 0 : 1;
        
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":full_name", $full_name);
        $stmt->bindParam(":is_verified", $is_verified);
        $stmt->bindParam(":token", $verification_token);
        
        if ($stmt->execute()) {
            if ($send_verification) {
                // Send verification email (implement email sending)
                $this->sendVerificationEmail($email, $verification_token);
            }
            return array('success' => true, 'message' => 'Registration successful', 'token' => $verification_token);
        }
        return array('success' => false, 'message' => 'Registration failed');
    }
    
    // Verify email with token
    public function verifyEmail($token) {
        $query = "UPDATE " . $this->table . " 
                  SET is_verified = 1, verification_token = NULL 
                  WHERE verification_token = :token";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":token", $token);
        
        if ($stmt->execute() && $stmt->rowCount() > 0) {
            return array('success' => true, 'message' => 'Email verified successfully');
        }
        return array('success' => false, 'message' => 'Invalid or expired token');
    }
    
    // ============================================
    // LOGIN & AUTHENTICATION
    // ============================================
    
    // Login user with security checks
    public function login($email, $password) {
        // Check if account is locked
        if ($this->isAccountLocked($email)) {
            return array('success' => false, 'message' => 'Account temporarily locked due to multiple failed attempts. Try again later.');
        }
        
        $query = "SELECT user_id, email, password_hash, full_name, user_role, is_verified, 
                         failed_login_attempts, account_status 
                  FROM " . $this->table . " 
                  WHERE email = :email";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check account status
            if ($row['account_status'] !== 'active') {
                return array('success' => false, 'message' => 'Account is ' . $row['account_status']);
            }
            
            // Check if email is verified (optional - can disable for testing)
            // if ($row['is_verified'] == 0) {
            //     return array('success' => false, 'message' => 'Please verify your email first');
            // }
            
            // Verify password
            if (password_verify($password, $row['password_hash'])) {
                // Reset failed attempts
                $this->resetFailedAttempts($email);
                
                // Update last login
                $this->updateLastLogin($row['user_id']);
                
                // Check if password needs rehashing (security best practice)
                if (password_needs_rehash($row['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
                    $this->updatePassword($row['user_id'], $password);
                }
                
                return array(
                    'success' => true,
                    'user_id' => $row['user_id'],
                    'email' => $row['email'],
                    'full_name' => $row['full_name'],
                    'user_role' => $row['user_role']
                );
            } else {
                // Increment failed attempts
                $this->incrementFailedAttempts($email);
                return array('success' => false, 'message' => 'Invalid email or password');
            }
        }
        
        // User not found - still return generic message for security
        return array('success' => false, 'message' => 'Invalid email or password');
    }
    
    // Check if account is locked
    private function isAccountLocked($email) {
        $query = "SELECT account_locked_until FROM " . $this->table . " 
                  WHERE email = :email AND account_locked_until > NOW()";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    // Increment failed login attempts
    private function incrementFailedAttempts($email) {
        $query = "UPDATE " . $this->table . " 
                  SET failed_login_attempts = failed_login_attempts + 1,
                      account_locked_until = IF(failed_login_attempts + 1 >= :max_attempts, 
                                                DATE_ADD(NOW(), INTERVAL :lockout_time SECOND), 
                                                NULL)
                  WHERE email = :email";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":max_attempts", $this->max_failed_attempts);
        $stmt->bindParam(":lockout_time", $this->lockout_time);
        $stmt->execute();
    }
    
    // Reset failed login attempts
    private function resetFailedAttempts($email) {
        $query = "UPDATE " . $this->table . " 
                  SET failed_login_attempts = 0, account_locked_until = NULL 
                  WHERE email = :email";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
    }
    
    // Update last login timestamp
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table . " 
                  SET last_login = NOW() 
                  WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
    }
    
    // ============================================
    // PASSWORD RESET
    // ============================================
    
    // Request password reset
    public function requestPasswordReset($email) {
        // Check if email exists
        if (!$this->emailExists($email)) {
            // Return success anyway for security (don't reveal if email exists)
            return array('success' => true, 'message' => 'If email exists, reset link sent');
        }
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store token in database
        $query = "INSERT INTO password_reset_tokens (email, token, expiry_date) 
                  VALUES (:email, :token, :expiry)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":token", $token);
        $stmt->bindParam(":expiry", $expiry);
        
        if ($stmt->execute()) {
            // Send reset email
            $this->sendPasswordResetEmail($email, $token);
            return array('success' => true, 'message' => 'Password reset link sent to email', 'token' => $token);
        }
        
        return array('success' => false, 'message' => 'Failed to generate reset token');
    }
    
    // Verify reset token
    public function verifyResetToken($token) {
        $query = "SELECT email FROM password_reset_tokens 
                  WHERE token = :token AND expiry_date > NOW() AND used = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return array('success' => true, 'email' => $row['email']);
        }
        
        return array('success' => false, 'message' => 'Invalid or expired token');
    }
    
    // Reset password with token
    public function resetPassword($token, $new_password) {
        // Verify token
        $tokenCheck = $this->verifyResetToken($token);
        
        if (!$tokenCheck['success']) {
            return $tokenCheck;
        }
        
        $email = $tokenCheck['email'];
        
        // Update password
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        $query = "UPDATE " . $this->table . " 
                  SET password_hash = :password_hash 
                  WHERE email = :email";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":email", $email);
        
        if ($stmt->execute()) {
            // Mark token as used
            $this->markTokenAsUsed($token);
            
            return array('success' => true, 'message' => 'Password reset successful');
        }
        
        return array('success' => false, 'message' => 'Failed to reset password');
    }
    
    // Mark reset token as used
    private function markTokenAsUsed($token) {
        $query = "UPDATE password_reset_tokens SET used = 1 WHERE token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
    }
    
    // ============================================
    // PASSWORD CHANGE (WHILE LOGGED IN)
    // ============================================
    
    // Change password for logged in user
    public function changePassword($user_id, $current_password, $new_password) {
        // Get current password hash
        $query = "SELECT password_hash FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify current password
        if (!password_verify($current_password, $row['password_hash'])) {
            return array('success' => false, 'message' => 'Current password is incorrect');
        }
        
        // Update to new password
        return $this->updatePassword($user_id, $new_password);
    }
    
    // Update password
    private function updatePassword($user_id, $new_password) {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        $query = "UPDATE " . $this->table . " 
                  SET password_hash = :password_hash 
                  WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Password updated successfully');
        }
        
        return array('success' => false, 'message' => 'Failed to update password');
    }
    
    // ============================================
    // USER MANAGEMENT
    // ============================================
    
    // Get user by ID
    public function getUserById($user_id) {
        $query = "SELECT user_id, email, full_name, user_role, currency, date_format, 
                         is_verified, account_status, created_at, last_login 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Check if user is admin
    public function isAdmin($user_id) {
        $query = "SELECT user_role FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($row && $row['user_role'] === 'admin');
    }
    
    // Update user profile
    public function updateProfile($user_id, $full_name, $currency, $date_format) {
        $query = "UPDATE " . $this->table . " 
                  SET full_name = :full_name, currency = :currency, date_format = :date_format 
                  WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":full_name", $full_name);
        $stmt->bindParam(":currency", $currency);
        $stmt->bindParam(":date_format", $date_format);
        
        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Profile updated successfully');
        }
        
        return array('success' => false, 'message' => 'Failed to update profile');
    }
    
    // ============================================
    // EMAIL SENDING (Placeholder - implement later)
    // ============================================
    
    private function sendVerificationEmail($email, $token) {
        // TODO: Implement email sending with PHPMailer
        // For now, just log the token (for testing)
        $verification_link = "http://localhost/expense_tracker/verify_email.php?token=" . $token;
        error_log("Verification link for $email: $verification_link");
        return true;
    }
    
    private function sendPasswordResetEmail($email, $token) {
        // TODO: Implement email sending with PHPMailer
        // For now, just log the token (for testing)
        $reset_link = "http://localhost/expense_tracker/reset_password.php?token=" . $token;
        error_log("Password reset link for $email: $reset_link");
        return true;
    }
}
?>
