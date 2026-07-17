<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';
require_once 'classes/Category.php';
require_once 'classes/CSRF.php';

$database = new Database();
$db = $database->getConnection();

$category = new Category($db);

$user_id = $_SESSION['user_id'];

// Get all categories
$income_categories = $category->getIncomeCategories($user_id);
$expense_categories = $category->getExpenseCategories($user_id);

$errors = array();
$success = "";

// Handle category creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_category'])) {
    // CSRF Protection - Verify token first
    CSRF::verify();
    
    $category_name = trim($_POST['category_name']);
    $category_type = $_POST['category_type'];
    $color = $_POST['color'];
    
    // Enhanced Validation
    if (empty($category_name)) {
        $errors[] = "Category name is required";
    } elseif (strlen($category_name) < 2) {
        $errors[] = "Category name must be at least 2 characters";
    } elseif (strlen($category_name) > 50) {
        $errors[] = "Category name must not exceed 50 characters";
    } elseif (!preg_match('/^[a-zA-Z0-9\s\-&\']+$/', $category_name)) {
        $errors[] = "Category name can only contain letters, numbers, spaces, hyphens, ampersands, and apostrophes";
    }
    
    // Check for duplicate category name
    if (empty($errors)) {
        $check_query = "SELECT category_id FROM categories 
                       WHERE LOWER(category_name) = LOWER(:category_name) 
                       AND user_id = :user_id 
                       AND category_type = :category_type";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':category_name', $category_name);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->bindParam(':category_type', $category_type);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $errors[] = "A category with this name already exists for " . ucfirst($category_type) . " type";
        }
    }
    
    if (empty($category_type)) {
        $errors[] = "Category type is required";
    } elseif (!in_array($category_type, ['income', 'expense'])) {
        $errors[] = "Invalid category type. Must be 'income' or 'expense'";
    }
    
    if (empty($color)) {
        $errors[] = "Color is required";
    } elseif (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $errors[] = "Invalid color format. Must be a valid hex color code";
    } else {
        // Validate color is from allowed list
        $allowed_colors = [
            '#f44336', '#e91e63', '#9c27b0', '#673ab7', '#3f51b5', '#2196f3',
            '#00bcd4', '#009688', '#4caf50', '#8bc34a', '#ff9800', '#ff5722',
            '#795548', '#607d8b', '#9e9e9e', '#000000'
        ];
        
        if (!in_array(strtolower($color), $allowed_colors)) {
            $errors[] = "Invalid color selected. Please choose from the provided options";
        }
    }
    
    if (empty($errors)) {
        $query = "INSERT INTO categories (user_id, category_name, category_type, color, is_active) 
                  VALUES (:user_id, :category_name, :category_type, :color, 1)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':category_name', $category_name);
        $stmt->bindParam(':category_type', $category_type);
        $stmt->bindParam(':color', $color);
        
        if ($stmt->execute()) {
            $success = "Category '" . htmlspecialchars($category_name) . "' created successfully!";
            
            // Log category creation
            logCategoryActivity($user_id, $_SESSION['email'], 'CREATE_CATEGORY', 
                              $category_name, $category_type);
            
            header("refresh:1;url=categories.php");
        } else {
            $errors[] = "Failed to create category. Please try again.";
        }
    }
}

// Handle category deletion
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    
    // Verify category belongs to user (not system category)
    $verify_query = "SELECT category_id, category_name, category_type, user_id 
                     FROM categories 
                     WHERE category_id = :category_id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->bindParam(':category_id', $category_id);
    $verify_stmt->execute();
    $category_data = $verify_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$category_data) {
        $errors[] = "Category not found";
    } elseif ($category_data['user_id'] === null) {
        $errors[] = "System categories cannot be deleted";
    } elseif ($category_data['user_id'] != $user_id) {
        $errors[] = "You don't have permission to delete this category";
    } else {
        // Check if category has transactions
        $check_query = "SELECT COUNT(*) as count FROM transactions 
                       WHERE category_id = :category_id AND user_id = :user_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':category_id', $category_id);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            // Category has transactions - don't delete, show warning
            $errors[] = "Cannot delete category '" . htmlspecialchars($category_data['category_name']) . "'. It has " . $result['count'] . " transaction(s). Please delete or reassign those transactions first.";
        } else {
            // Safe to delete
            $query = "DELETE FROM categories WHERE category_id = :category_id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                $success = "Category '" . htmlspecialchars($category_data['category_name']) . "' deleted successfully!";
                
                // Log category deletion
                logCategoryActivity($user_id, $_SESSION['email'], 'DELETE_CATEGORY', 
                                  $category_data['category_name'], $category_data['category_type']);
                
                header("refresh:1;url=categories.php");
            } else {
                $errors[] = "Failed to delete category. Please try again.";
            }
        }
    }
}

// Get category usage statistics
function getCategoryUsage($db, $user_id, $category_id) {
    $query = "SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
              FROM transactions 
              WHERE user_id = :user_id AND category_id = :category_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Function to log category activity
function logCategoryActivity($user_id, $email, $action, $category_name, $category_type) {
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . '/activity_log_' . date('Y-m') . '.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $log_entry = "[$timestamp] User ID: $user_id | Email: $email | Action: $action | Category: $category_name | Type: $category_type | IP: $ip_address\n";
    
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Categories - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        /* Base Styles */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .category-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
            position: relative;
        }
        
        .category-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-3px);
        }
        
        .category-card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .category-color-box {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            flex-shrink: 0;
            border: 2px solid rgba(0,0,0,0.1);
        }
        
        .category-card-title {
            flex: 1;
            min-width: 0;
        }
        
        .category-card-title h3 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 18px;
            word-wrap: break-word;
        }
        
        .category-type-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            white-space: nowrap;
        }
        
        .badge-income {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-expense {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .badge-system {
            background-color: #e3f2fd;
            color: #1565c0;
            margin-left: 5px;
        }
        
        .badge-custom {
            background-color: #fff3e0;
            color: #e65100;
            margin-left: 5px;
        }
        
        .category-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
        }
        
        .category-stat {
            text-align: center;
            flex: 1;
        }
        
        .category-stat-value {
            display: block;
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }
        
        .category-stat-label {
            display: block;
            font-size: 11px;
            color: #888;
            text-transform: uppercase;
            margin-top: 3px;
        }
        
        .category-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        /* Color Picker Styles */
        .color-picker-container {
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }
        
        .color-picker-group {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            margin-top: 10px;
            width: 100%;
        }
        
        .color-option {
            width: 100%;
            aspect-ratio: 1;
            max-width: 45px;
            min-height: 35px;
            border-radius: 8px;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .color-option:hover {
            border-color: #667eea;
            transform: scale(1.1);
        }
        
        .color-option.selected {
            border-color: #333;
            box-shadow: 0 0 0 2px white, 0 0 0 4px #667eea;
        }
        
        input[type="radio"].color-radio {
            display: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        /* ============================================
           MOBILE RESPONSIVE STYLES
           ============================================ */
        
        /* TABLET (768px and below) */
        @media screen and (max-width: 768px) {
            .categories-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .category-card {
                padding: 15px;
            }
            
            .category-card-header {
                gap: 12px;
            }
            
            .category-color-box {
                width: 40px;
                height: 40px;
            }
            
            .category-card-title h3 {
                font-size: 16px;
            }
            
            .category-type-badge {
                font-size: 10px;
                padding: 3px 8px;
            }
            
            .category-stat-value {
                font-size: 18px;
            }
            
            .category-stat-label {
                font-size: 10px;
            }
            
            /* Color Picker Mobile */
            .color-picker-group {
                grid-template-columns: repeat(6, 1fr);
                gap: 8px;
            }
            
            .color-option {
                max-width: 42px;
                min-height: 40px;
                border-radius: 6px;
            }
            
            .form-group small {
                font-size: 12px;
            }
        }
        
        /* MOBILE (480px and below) */
        @media screen and (max-width: 480px) {
            .category-card {
                padding: 12px;
            }
            
            .category-card-header {
                flex-direction: row;
                gap: 10px;
            }
            
            .category-color-box {
                width: 35px;
                height: 35px;
            }
            
            .category-card-title h3 {
                font-size: 15px;
            }
            
            .category-type-badge {
                font-size: 9px;
                padding: 2px 6px;
                margin-left: 3px;
            }
            
            .category-stats {
                flex-direction: column;
                gap: 10px;
                text-align: left;
            }
            
            .category-stat {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 0;
                border-bottom: 1px solid #f0f0f0;
                text-align: left;
            }
            
            .category-stat:last-child {
                border-bottom: none;
            }
            
            .category-stat-label {
                order: 1;
                font-size: 12px;
                text-align: left;
            }
            
            .category-stat-value {
                order: 2;
                font-size: 16px;
                text-align: right;
            }
            
            .category-actions {
                margin-top: 12px;
            }
            
            .category-actions .btn {
                width: 100%;
                padding: 10px;
                font-size: 14px;
            }
            
            /* Color Picker Mobile */
            .color-picker-group {
                grid-template-columns: repeat(5, 1fr);
                gap: 6px;
            }
            
            .color-option {
                max-width: 40px;
                min-height: 35px;
                border-radius: 5px;
                border-width: 2px;
            }
            
            .color-option:hover {
                transform: scale(1.05);
            }
            
            .form-group small {
                font-size: 11px;
                line-height: 1.4;
            }
            
            .empty-state {
                padding: 30px 15px;
            }
            
            .empty-state p:first-child {
                font-size: 40px !important;
            }
            
            .empty-state p:nth-child(2) {
                font-size: 16px !important;
            }
        }
        
        /* SMALL MOBILE (360px and below) */
        @media screen and (max-width: 360px) {
            .category-card {
                padding: 10px;
            }
            
            .category-color-box {
                width: 30px;
                height: 30px;
            }
            
            .category-card-title h3 {
                font-size: 14px;
            }
            
            .category-type-badge {
                font-size: 8px;
                padding: 2px 5px;
            }
            
            .category-stat-value {
                font-size: 15px;
            }
            
            .category-stat-label {
                font-size: 11px;
            }
            
            /* Color Picker Small Mobile */
            .color-picker-group {
                grid-template-columns: repeat(4, 1fr);
                gap: 5px;
            }
            
            .color-option {
                max-width: 38px;
                min-height: 30px;
                border-radius: 4px;
            }
            
            .form-group small {
                font-size: 10px;
            }
        }
        
        /* TOUCH DEVICE IMPROVEMENTS */
        @media (hover: none) and (pointer: coarse) {
            .color-option {
                min-height: 44px;
                min-width: 44px;
            }
            
            .category-card:hover {
                transform: none;
            }
            
            .category-actions .btn {
                min-height: 44px;
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="dashboard-container">
        <div class="welcome-section">
            <h1>🏷️ Categories Management</h1>
            <p class="subtitle">View and manage your transaction categories</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><?php echo $success; ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Create Category Form -->
        <div class="content-box">
            <h2>➕ Create Custom Category</h2>
            <form method="POST" action="" class="form-horizontal" id="categoryForm">
                <?php echo CSRF::tokenField(); ?>
                
                <div class="form-group">
                    <label for="category_name">Category Name *</label>
                    <input type="text" id="category_name" name="category_name" 
                           minlength="2" maxlength="50"
                           placeholder="e.g., Freelance, Gym, Subscriptions" required>
                    <small>2-50 characters. Letters, numbers, spaces, and basic punctuation only</small>
                </div>
                
                <div class="form-group">
                    <label for="category_type">Category Type *</label>
                    <select id="category_type" name="category_type" required>
                        <option value="">-- Select Type --</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                    <small>Choose whether this category is for income or expenses</small>
                </div>
                
                <div class="form-group">
                    <label>Choose Color *</label>
                    <div class="color-picker-container">
                        <div class="color-picker-group">
                            <?php
                            $colors = [
                                '#f44336' => 'Red',
                                '#e91e63' => 'Pink',
                                '#9c27b0' => 'Purple',
                                '#673ab7' => 'Deep Purple',
                                '#3f51b5' => 'Indigo',
                                '#2196f3' => 'Blue',
                                '#00bcd4' => 'Cyan',
                                '#009688' => 'Teal',
                                '#4caf50' => 'Green',
                                '#8bc34a' => 'Light Green',
                                '#ff9800' => 'Orange',
                                '#ff5722' => 'Deep Orange',
                                '#795548' => 'Brown',
                                '#607d8b' => 'Blue Grey',
                                '#9e9e9e' => 'Grey',
                                '#000000' => 'Black'
                            ];
                            
                            foreach ($colors as $hex => $name) {
                                echo '<label>';
                                echo '<input type="radio" name="color" value="' . htmlspecialchars($hex) . '" class="color-radio" required>';
                                echo '<div class="color-option" style="background-color: ' . htmlspecialchars($hex) . ';" title="' . htmlspecialchars($name) . '"></div>';
                                echo '</label>';
                            }
                            ?>
                        </div>
                    </div>
                    <small>Select a color to visually identify this category</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="create_category" class="btn btn-primary">
                        💾 Create Category
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
        
        <!-- Income Categories -->
        <div class="content-box">
            <h2>📈 Income Categories (<?php echo count($income_categories); ?>)</h2>
            
            <?php if (count($income_categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($income_categories as $cat): ?>
                        <?php
                        $usage = getCategoryUsage($db, $user_id, $cat['category_id']);
                        $is_custom = ($cat['user_id'] != NULL);
                        $can_delete = $is_custom && ($cat['user_id'] == $user_id);
                        ?>
                        <div class="category-card">
                            <div class="category-card-header">
                                <div class="category-color-box" style="background-color: <?php echo htmlspecialchars($cat['color']); ?>;"></div>
                                <div class="category-card-title">
                                    <h3><?php echo htmlspecialchars($cat['category_name']); ?></h3>
                                    <span class="category-type-badge badge-income">Income</span>
                                    <span class="category-type-badge <?php echo $is_custom ? 'badge-custom' : 'badge-system'; ?>">
                                        <?php echo $is_custom ? 'Custom' : 'System'; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="category-stats">
                                <div class="category-stat">
                                    <span class="category-stat-label">Transactions</span>
                                    <span class="category-stat-value"><?php echo $usage['count']; ?></span>
                                </div>
                                <div class="category-stat">
                                    <span class="category-stat-label">Total Amount</span>
                                    <span class="category-stat-value">£<?php echo number_format($usage['total'], 2); ?></span>
                                </div>
                            </div>
                            
                            <?php if ($can_delete): ?>
                                <div class="category-actions">
                                    <a href="categories.php?delete=1&id=<?php echo (int)$cat['category_id']; ?>" 
                                       class="btn btn-danger btn-small"
                                       onclick="return confirm('⚠️ Delete <?php echo addslashes(htmlspecialchars($cat['category_name'])); ?>?\n\nThis category has <?php echo $usage['count']; ?> transaction(s) totaling £<?php echo number_format($usage['total'], 2); ?>.\n\n<?php echo $usage['count'] > 0 ? 'You must delete or reassign these transactions before deleting this category.' : 'This category has no transactions and can be safely deleted.'; ?>\n\nAre you sure?');">
                                        🗑️ Delete
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="category-actions">
                                    <span class="badge-system" style="padding: 8px 16px;">🔒 System Category</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">📈</p>
                    <p style="font-size: 18px; font-weight: 600; margin: 15px 0;">No income categories</p>
                    <p style="color: #888;">Create a custom income category above to get started!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Expense Categories -->
        <div class="content-box">
            <h2>📉 Expense Categories (<?php echo count($expense_categories); ?>)</h2>
            
            <?php if (count($expense_categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($expense_categories as $cat): ?>
                        <?php
                        $usage = getCategoryUsage($db, $user_id, $cat['category_id']);
                        $is_custom = ($cat['user_id'] != NULL);
                        $can_delete = $is_custom && ($cat['user_id'] == $user_id);
                        ?>
                        <div class="category-card">
                            <div class="category-card-header">
                                <div class="category-color-box" style="background-color: <?php echo htmlspecialchars($cat['color']); ?>;"></div>
                                <div class="category-card-title">
                                    <h3><?php echo htmlspecialchars($cat['category_name']); ?></h3>
                                    <span class="category-type-badge badge-expense">Expense</span>
                                    <span class="category-type-badge <?php echo $is_custom ? 'badge-custom' : 'badge-system'; ?>">
                                        <?php echo $is_custom ? 'Custom' : 'System'; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="category-stats">
                                <div class="category-stat">
                                    <span class="category-stat-label">Transactions</span>
                                    <span class="category-stat-value"><?php echo $usage['count']; ?></span>
                                </div>
                                <div class="category-stat">
                                    <span class="category-stat-label">Total Spent</span>
                                    <span class="category-stat-value">£<?php echo number_format($usage['total'], 2); ?></span>
                                </div>
                            </div>
                            
                            <?php if ($can_delete): ?>
                                <div class="category-actions">
                                    <a href="categories.php?delete=1&id=<?php echo (int)$cat['category_id']; ?>" 
                                       class="btn btn-danger btn-small"
                                       onclick="return confirm('⚠️ Delete <?php echo addslashes(htmlspecialchars($cat['category_name'])); ?>?\n\nThis category has <?php echo $usage['count']; ?> transaction(s) totaling £<?php echo number_format($usage['total'], 2); ?>.\n\n<?php echo $usage['count'] > 0 ? 'You must delete or reassign these transactions before deleting this category.' : 'This category has no transactions and can be safely deleted.'; ?>\n\nAre you sure?');">
                                        🗑️ Delete
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="category-actions">
                                    <span class="badge-system" style="padding: 8px 16px;">🔒 System Category</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p style="font-size: 48px;">📉</p>
                    <p style="font-size: 18px; font-weight: 600; margin: 15px 0;">No expense categories</p>
                    <p style="color: #888;">Create a custom expense category above to get started!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Color picker interaction
        document.querySelectorAll('.color-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                this.previousElementSibling.checked = true;
            });
        });
    </script>
</body>
</html>
