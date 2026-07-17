<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Get transaction ID from URL
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

if ($transaction_id <= 0) {
    $_SESSION['error_message'] = "❌ Invalid transaction ID!";
    header('Location: transactions.php');
    exit();
}

// Initialize database
$database = new Database();
$db = $database->getConnection();

try {
    // First verify the transaction belongs to the logged-in user
    $verify_query = "SELECT transaction_id FROM transactions WHERE transaction_id = ? AND user_id = ?";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([$transaction_id, $user_id]);
    
    if ($verify_stmt->rowCount() === 0) {
        $_SESSION['error_message'] = "❌ Transaction not found or you don't have permission to delete it!";
        header('Location: transactions.php');
        exit();
    }
    
    // Delete the transaction
    $delete_query = "DELETE FROM transactions WHERE transaction_id = ? AND user_id = ?";
    $delete_stmt = $db->prepare($delete_query);
    $delete_stmt->execute([$transaction_id, $user_id]);
    
    if ($delete_stmt->rowCount() > 0) {
        $_SESSION['success_message'] = "✅ Transaction deleted successfully!";
    } else {
        $_SESSION['error_message'] = "❌ Failed to delete transaction!";
    }
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = "❌ Database error: " . $e->getMessage();
}

// Redirect back to transactions page
header('Location: transactions.php');
exit();
?>
