<?php
class UserManagement {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    // Create new user (by super admin)
    public function createUser($full_name, $email, $password, $user_role = 'user', $created_by, $recovery_code = null) {
        try {
            // Check if email already exists
            $check_query = "SELECT user_id FROM users WHERE email = :email";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->execute([':email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                return [
                    'success' => false,
                    'message' => 'Email already exists'
                ];
            }
            
            // Validate password strength
            if (strlen($password) < 8) {
                return [
                    'success' => false,
                    'message' => 'Password must be at least 8 characters long'
                ];
            }

            // Validate recovery code if provided
            if (!empty($recovery_code) && strlen($recovery_code) < 4) {
                return [
                    'success' => false,
                    'message' => 'Recovery code must be at least 4 characters long'
                ];
            }
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            // Hash recovery code if provided
            $recovery_code_hash = null;
            if (!empty($recovery_code)) {
                $recovery_code_hash = password_hash($recovery_code, PASSWORD_BCRYPT);
            }
            
            // Insert user
            $query = "INSERT INTO users 
                        (full_name, email, password_hash, recovery_code_hash, user_role, created_by, created_at) 
                      VALUES 
                        (:full_name, :email, :password_hash, :recovery_code_hash, :user_role, :created_by, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':full_name' => $full_name,
                ':email' => $email,
                ':password_hash' => $password_hash,
                ':recovery_code_hash' => $recovery_code_hash,
                ':user_role' => $user_role,
                ':created_by' => $created_by
            ]);
            
            $new_user_id = $this->db->lastInsertId();
            
            // Log action
            $this->logAdminAction($created_by, 'CREATE_USER', $new_user_id, "Created {$user_role}: {$email}");
            
            return [
                'success' => true,
                'message' => 'User created successfully',
                'user_id' => $new_user_id
            ];
            
        } catch (PDOException $e) {
            error_log("Create user error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Log admin action
    private function logAdminAction($admin_id, $action, $target_user_id = null, $details = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'];
            
            // Get admin email
            if ($admin_id == 0) {
                $admin_email = SUPER_ADMIN_EMAIL;
            } else {
                $query = "SELECT email FROM users WHERE user_id = :admin_id";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':admin_id' => $admin_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $admin_email = $result ? $result['email'] : 'unknown';
            }
            
            // Get target user email if ID provided
            $target_email = null;
            if ($target_user_id) {
                $query = "SELECT email FROM users WHERE user_id = :user_id";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':user_id' => $target_user_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $target_email = $result ? $result['email'] : null;
            }
            
            $query = "INSERT INTO admin_activity_logs 
                        (admin_id, admin_email, action, target_user_id, target_user_email, details, ip_address) 
                      VALUES 
                        (:admin_id, :admin_email, :action, :target_user_id, :target_user_email, :details, :ip_address)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':admin_id' => $admin_id,
                ':admin_email' => $admin_email,
                ':action' => $action,
                ':target_user_id' => $target_user_id,
                ':target_user_email' => $target_email,
                ':details' => $details,
                ':ip_address' => $ip_address
            ]);
        } catch (Exception $e) {
            error_log("Log admin action error: " . $e->getMessage());
        }
    }
}
?>