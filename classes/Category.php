<?php
class Category {
    private $conn;
    private $table = "categories";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Get all categories (system + user custom)
    public function getAllForUser($user_id, $type = null) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE (user_id IS NULL OR user_id = :user_id) 
                  AND is_active = 1";
        
        if ($type) {
            $query .= " AND category_type = :type";
        }
        
        $query .= " ORDER BY category_name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        
        if ($type) {
            $stmt->bindParam(":type", $type);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get income categories
    public function getIncomeCategories($user_id) {
        return $this->getAllForUser($user_id, 'income');
    }
    
    // Get expense categories
    public function getExpenseCategories($user_id) {
        return $this->getAllForUser($user_id, 'expense');
    }
    
    // Get category by ID
    public function getById($category_id) {
        $query = "SELECT * FROM " . $this->table . " WHERE category_id = :category_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":category_id", $category_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
	
	/**
 * Get all categories for a specific user
 */
public function getByUser($user_id) {
    $query = "SELECT category_id, category_name, category_type, color, icon
              FROM categories
              WHERE user_id = :user_id OR user_id IS NULL
              ORDER BY category_name ASC";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

}
?>
