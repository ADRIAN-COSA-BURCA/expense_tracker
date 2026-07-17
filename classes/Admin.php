<?php
class Admin {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    // Get all users with statistics
    public function getAllUsers($search = '', $filter = 'all') {
        $query = "SELECT 
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.user_role,
                    u.created_at,
                    u.last_login,
                    u.account_locked,
                    u.locked_until,
                    u.is_active,
                    u.created_by,
                    COUNT(DISTINCT t.transaction_id) AS transaction_count,
                    COALESCE(SUM(CASE WHEN t.transaction_type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
                    COALESCE(SUM(CASE WHEN t.transaction_type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expenses
                  FROM users u
                  LEFT JOIN transactions t ON u.user_id = t.user_id
                  WHERE 1=1";

        if (!empty($search)) {
            $query .= " AND (u.full_name LIKE :search OR u.email LIKE :search)";
        }

        if ($filter === 'locked') {
            $query .= " AND u.account_locked = 1";
        } elseif ($filter === 'active') {
            $query .= " AND u.is_active = 1 AND u.account_locked = 0";
        } elseif ($filter === 'inactive') {
            $query .= " AND u.is_active = 0";
        } elseif ($filter === 'admins') {
            $query .= " AND u.user_role IN ('admin', 'superadmin')";
        }

        $query .= " GROUP BY u.user_id
                    ORDER BY u.created_at DESC";

        $stmt = $this->db->prepare($query);

        if (!empty($search)) {
            $search_param = "%{$search}%";
            $stmt->bindParam(':search', $search_param);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get user details by ID
    public function getUserById($user_id) {
        $query = "SELECT * FROM users WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Check whether the acting admin can manage the target user
    private function canManageUser($acting_admin_id, $target_user_id) {
        $acting_user = $this->getUserById($acting_admin_id);
        $target_user = $this->getUserById($target_user_id);

        if (!$acting_user || !$target_user) {
            return false;
        }

        if (!in_array($acting_user['user_role'], ['admin', 'superadmin'], true)) {
            return false;
        }

        if ((int)$acting_user['user_id'] === (int)$target_user['user_id']) {
            return false;
        }

        if (
            $acting_user['user_role'] === 'admin' &&
            in_array($target_user['user_role'], ['admin', 'superadmin'], true)
        ) {
            return false;
        }

        return true;
    }

    // Unlock user account
    public function unlockUserAccount($user_id, $admin_id) {
        try {
            if (!$this->canManageUser($admin_id, $user_id)) {
                return false;
            }

            $user = $this->getUserById($user_id);
            if (!$user) {
                return false;
            }

            $query = "UPDATE users
                      SET account_locked = 0,
                          locked_until = NULL,
                          failed_login_attempts = 0
                      WHERE user_id = :user_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $delete_query = "DELETE FROM login_attempts WHERE email = :email";
                $delete_stmt = $this->db->prepare($delete_query);
                $delete_stmt->bindParam(':email', $user['email']);
                $delete_stmt->execute();

                $this->logAdminAction(
                    $admin_id,
                    'UNLOCK_ACCOUNT',
                    $user_id,
                    'Account unlocked by admin for user: ' . $user['email']
                );

                return true;
            }

            return false;
        } catch (Exception $e) {
            error_log("Unlock error: " . $e->getMessage());
            return false;
        }
    }

    // Delete user account
    public function deleteUser($user_id, $admin_id) {
        try {
            if (!$this->canManageUser($admin_id, $user_id)) {
                return false;
            }

            $user = $this->getUserById($user_id);
            if (!$user) {
                return false;
            }

            $this->db->beginTransaction();

            $query1 = "DELETE FROM transactions WHERE user_id = :user_id";
            $stmt1 = $this->db->prepare($query1);
            $stmt1->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt1->execute();

            $query2 = "DELETE FROM budgets WHERE user_id = :user_id";
            $stmt2 = $this->db->prepare($query2);
            $stmt2->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt2->execute();

            $query3 = "DELETE FROM categories WHERE user_id = :user_id";
            $stmt3 = $this->db->prepare($query3);
            $stmt3->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt3->execute();

            $query4 = "DELETE FROM login_sessions WHERE user_id = :user_id";
            $stmt4 = $this->db->prepare($query4);
            $stmt4->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt4->execute();

            $query5 = "DELETE FROM login_attempts WHERE email = :email";
            $stmt5 = $this->db->prepare($query5);
            $stmt5->bindParam(':email', $user['email']);
            $stmt5->execute();

            $query6 = "DELETE FROM users WHERE user_id = :user_id";
            $stmt6 = $this->db->prepare($query6);
            $stmt6->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt6->execute();

            $this->logAdminAction(
                $admin_id,
                'DELETE_USER',
                $user_id,
                'User deleted by admin: ' . $user['email']
            );

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Delete user error: " . $e->getMessage());
            return false;
        }
    }

    // Log admin action
    private function logAdminAction($admin_id, $action, $target_user_id = null, $details = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

            if ((int)$admin_id === 0 && defined('SUPER_ADMIN_EMAIL')) {
                $admin_email = SUPER_ADMIN_EMAIL;
            } else {
                $query = "SELECT email FROM users WHERE user_id = :admin_id LIMIT 1";
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $admin_email = $result ? $result['email'] : 'unknown';
            }

            $target_email = null;
            if (!empty($target_user_id)) {
                $target_user = $this->getUserById($target_user_id);
                $target_email = $target_user ? $target_user['email'] : null;
            }

            $query = "INSERT INTO admin_activity_logs
                        (admin_id, admin_email, action, target_user_id, target_user_email, details, ip_address)
                      VALUES
                        (:admin_id, :admin_email, :action, :target_user_id, :target_user_email, :details, :ip_address)";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
            $stmt->bindParam(':admin_email', $admin_email);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':target_user_id', $target_user_id, PDO::PARAM_INT);
            $stmt->bindParam(':target_user_email', $target_email);
            $stmt->bindParam(':details', $details);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Log admin action error: " . $e->getMessage());
        }
    }
}
?>