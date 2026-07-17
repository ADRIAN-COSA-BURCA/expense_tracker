<?php
class Transaction {
    private $conn;
    private $table = "transactions";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // ============================================
    // CREATE - Add new transaction
    // ============================================
    public function create($user_id, $category_id, $payment_method_id, $amount, $transaction_type, $transaction_date, $description, $notes = null, $tags = null) {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, category_id, payment_method_id, amount, transaction_type, 
                   transaction_date, description, notes, tags) 
                  VALUES (:user_id, :category_id, :payment_method_id, :amount, :transaction_type, 
                          :transaction_date, :description, :notes, :tags)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":payment_method_id", $payment_method_id);
        $stmt->bindParam(":amount", $amount);
        $stmt->bindParam(":transaction_type", $transaction_type);
        $stmt->bindParam(":transaction_date", $transaction_date);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":notes", $notes);
        $stmt->bindParam(":tags", $tags);
        
        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Transaction added successfully');
        }
        return array('success' => false, 'message' => 'Failed to add transaction');
    }
    
    // ============================================
    // READ - Get transactions
    // ============================================
    
    // Get all transactions for a user
    public function getAllByUser($user_id, $limit = null, $offset = 0) {
        $query = "SELECT t.*, 
                         c.category_name, c.category_type, c.color,
                         pm.method_name
                  FROM " . $this->table . " t
                  LEFT JOIN categories c ON t.category_id = c.category_id
                  LEFT JOIN payment_methods pm ON t.payment_method_id = pm.payment_method_id
                  WHERE t.user_id = :user_id 
                  ORDER BY t.transaction_date DESC, t.created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($limit) {
            $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(":offset", (int)$offset, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get recent transactions (for dashboard)
    public function getRecentByUser($user_id, $limit = 5) {
        return $this->getAllByUser($user_id, $limit, 0);
    }
    
    // Get single transaction by ID
    public function getById($transaction_id, $user_id) {
        $query = "SELECT t.*, 
                         c.category_name, c.category_type,
                         pm.method_name
                  FROM " . $this->table . " t
                  LEFT JOIN categories c ON t.category_id = c.category_id
                  LEFT JOIN payment_methods pm ON t.payment_method_id = pm.payment_method_id
                  WHERE t.transaction_id = :transaction_id AND t.user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":transaction_id", $transaction_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // ============================================
    // SUMMARY & STATISTICS
    // ============================================
    
    // Get total income for user
    public function getTotalIncome($user_id, $start_date = null, $end_date = null) {
        $query = "SELECT COALESCE(SUM(amount), 0) as total 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id AND transaction_type = 'income'";
        
        if ($start_date && $end_date) {
            $query .= " AND transaction_date BETWEEN :start_date AND :end_date";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($start_date && $end_date) {
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
        }
        
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
    
    // Get total expenses for user
    public function getTotalExpenses($user_id, $start_date = null, $end_date = null) {
        $query = "SELECT COALESCE(SUM(amount), 0) as total 
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id AND transaction_type = 'expense'";
        
        if ($start_date && $end_date) {
            $query .= " AND transaction_date BETWEEN :start_date AND :end_date";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($start_date && $end_date) {
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
        }
        
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
    
    // Get balance (income - expenses)
    public function getBalance($user_id, $start_date = null, $end_date = null) {
        $income = $this->getTotalIncome($user_id, $start_date, $end_date);
        $expenses = $this->getTotalExpenses($user_id, $start_date, $end_date);
        return $income - $expenses;
    }
    
    // Get spending by category (for charts)
    public function getSpendingByCategory($user_id, $start_date = null, $end_date = null) {
        $query = "SELECT c.category_name, c.color, 
                         COALESCE(SUM(t.amount), 0) as total
                  FROM " . $this->table . " t
                  JOIN categories c ON t.category_id = c.category_id
                  WHERE t.user_id = :user_id AND t.transaction_type = 'expense'";
        
        if ($start_date && $end_date) {
            $query .= " AND t.transaction_date BETWEEN :start_date AND :end_date";
        }
        
        $query .= " GROUP BY c.category_id, c.category_name, c.color
                    ORDER BY total DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($start_date && $end_date) {
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get transaction count
    public function getTransactionCount($user_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
    
    // ============================================
    // UPDATE - Edit transaction
    // ============================================
    public function update($transaction_id, $user_id, $category_id, $payment_method_id, $amount, $transaction_type, $transaction_date, $description, $notes = null, $tags = null) {
        $query = "UPDATE " . $this->table . " 
                  SET category_id = :category_id,
                      payment_method_id = :payment_method_id,
                      amount = :amount,
                      transaction_type = :transaction_type,
                      transaction_date = :transaction_date,
                      description = :description,
                      notes = :notes,
                      tags = :tags
                  WHERE transaction_id = :transaction_id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":transaction_id", $transaction_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->bindParam(":payment_method_id", $payment_method_id);
        $stmt->bindParam(":amount", $amount);
        $stmt->bindParam(":transaction_type", $transaction_type);
        $stmt->bindParam(":transaction_date", $transaction_date);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":notes", $notes);
        $stmt->bindParam(":tags", $tags);
        
        if ($stmt->execute()) {
            return array('success' => true, 'message' => 'Transaction updated successfully');
        }
        return array('success' => false, 'message' => 'Failed to update transaction');
    }
	
	
/**
 * Get income vs expense trends for date range
 * Dynamically groups by appropriate time unit based on range
 */
/**
 * Get income vs expense trends for date range
 * Dynamically groups by appropriate time unit based on range
 */
public function getMonthlyTrends($user_id, $start_date, $end_date) {
    // Calculate days in range
    $days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
    
    // Determine grouping strategy based on date range
    if ($days <= 7) {
        // Daily grouping for 1 week or less
        $group_format = '%Y-%m-%d';
        $label_format = '%d %b';
    } elseif ($days <= 31) {
        // Daily grouping for 1 month or less
        $group_format = '%Y-%m-%d';
        $label_format = '%d %b';
    } elseif ($days <= 90) {
        // Weekly grouping for up to 3 months
        $group_format = '%Y-%u';
        $label_format = 'Week %u';
    } else {
        // Monthly grouping for longer periods
        $group_format = '%Y-%m';
        $label_format = '%b %Y';
    }
    
    // Build query with actual format strings (not parameters)
    $query = "SELECT 
                DATE_FORMAT(transaction_date, '$group_format') as period,
                DATE_FORMAT(transaction_date, '$label_format') as month_label,
                SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income,
                SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as expense
              FROM transactions
              WHERE user_id = :user_id
                AND transaction_date BETWEEN :start_date AND :end_date
              GROUP BY DATE_FORMAT(transaction_date, '$group_format')
              ORDER BY period ASC";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}



/**
 * Get cumulative balance for date range
 * Returns running balance (income - expenses) for the period
 */
public function getDailyBalance($user_id, $start_date, $end_date) {
    $query = "SELECT 
                transaction_date as date,
                DATE_FORMAT(transaction_date, '%d %b') as date_label,
                SUM(CASE WHEN transaction_type = 'income' THEN amount 
                         WHEN transaction_type = 'expense' THEN -amount 
                         ELSE 0 END) as daily_change
              FROM transactions
              WHERE user_id = :user_id
                AND transaction_date BETWEEN :start_date AND :end_date
              GROUP BY transaction_date
              ORDER BY transaction_date ASC";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate cumulative balance
    $cumulative = 0;
    $balance_data = [];
    
    foreach ($results as $row) {
        $cumulative += floatval($row['daily_change']);
        $balance_data[] = [
            'date' => $row['date'],
            'date_label' => $row['date_label'],
            'balance' => $cumulative
        ];
    }
    
    return $balance_data;
}


    
    // ============================================
    // DELETE - Remove transaction
    // ============================================
    public function delete($transaction_id, $user_id) {
        $query = "DELETE FROM " . $this->table . " 
                  WHERE transaction_id = :transaction_id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":transaction_id", $transaction_id);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($stmt->execute() && $stmt->rowCount() > 0) {
            return array('success' => true, 'message' => 'Transaction deleted successfully');
        }
        return array('success' => false, 'message' => 'Transaction not found or already deleted');
    }
}
?>
