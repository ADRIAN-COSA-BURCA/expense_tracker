<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Delete all transactions
if (isset($_GET['action']) && $_GET['action'] === 'delete_all') {
    try {
        $query = "DELETE FROM transactions WHERE user_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        
        $deleted_count = $stmt->rowCount();
        
        $_SESSION['success_message'] = "✅ Successfully deleted all {$deleted_count} transactions!";
        header('Location: transactions.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "❌ Error deleting transactions: " . $e->getMessage();
        header('Location: transactions.php');
        exit();
    }
}

// Delete selected transactions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_ids'])) {
    $transaction_ids = json_decode($_POST['transaction_ids'], true);
    
    if (empty($transaction_ids)) {
        $_SESSION['error_message'] = "❌ No transactions selected!";
        header('Location: transactions.php');
        exit();
    }
    
    try {
        $placeholders = str_repeat('?,', count($transaction_ids) - 1) . '?';
        $query = "DELETE FROM transactions WHERE user_id = ? AND transaction_id IN ($placeholders)";
        
        $params = array_merge([$user_id], $transaction_ids);
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        $deleted_count = $stmt->rowCount();
        
        $_SESSION['success_message'] = "✅ Successfully deleted {$deleted_count} transaction(s)!";
        header('Location: transactions.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "❌ Error deleting transactions: " . $e->getMessage();
        header('Location: transactions.php');
        exit();
    }
} else {
    $_SESSION['error_message'] = "❌ Invalid request!";
    header('Location: transactions.php');
    exit();
}
?>
