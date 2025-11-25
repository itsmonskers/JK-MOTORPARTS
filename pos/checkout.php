<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();

$customer_id = intval($_POST['customer_id'] ?? 0);
$payment_method = sanitizeInput($_POST['payment_method'] ?? 'cash');
$cart = $_SESSION['pos_cart'] ?? [];

if (empty($cart) || $customer_id <= 0) {
    $_SESSION['error'] = 'Invalid checkout data.';
    header('Location: index.php');
    exit();
}

// Calculate totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$points_earned = floor($subtotal);
$transaction_number = generateTransactionNumber();

// Start transaction
$conn->begin_transaction();

try {
    // Create transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, transaction_number, total_amount, payment_method, points_earned) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issdi", $customer_id, $transaction_number, $subtotal, $payment_method, $points_earned);
    $stmt->execute();
    $transaction_id = $conn->insert_id;
    
    // Add transaction items and update inventory
    foreach ($cart as $item) {
        // Insert transaction item
        $item_stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
        $item_subtotal = $item['price'] * $item['quantity'];
        $item_stmt->bind_param("iiidd", $transaction_id, $item['id'], $item['quantity'], $item['price'], $item_subtotal);
        $item_stmt->execute();
        
        // Update product stock
        $update_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $update_stmt->bind_param("ii", $item['quantity'], $item['id']);
        $update_stmt->execute();
    }
    
    // Update customer points
    $points_stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id = ?");
    $points_stmt->bind_param("ii", $points_earned, $customer_id);
    $points_stmt->execute();
    
    // Log activity
    logActivity($conn, $_SESSION['user_id'], 'transaction', "Processed transaction #$transaction_number for customer ID $customer_id");
    
    // Commit transaction
    $conn->commit();
    
    // Clear cart
    $_SESSION['pos_cart'] = [];
    $_SESSION['success'] = "Transaction completed successfully! Transaction #$transaction_number";
    
    header('Location: receipt.php?id=' . $transaction_id);
    exit();
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    $_SESSION['error'] = 'Transaction failed: ' . $e->getMessage();
    header('Location: index.php');
    exit();
}

closeDBConnection($conn);
?>

