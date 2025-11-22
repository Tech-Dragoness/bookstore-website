<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (!isset($_SESSION['order_success'])) {
    redirect('orders.php');
}

$order_number = $_SESSION['order_success'];
unset($_SESSION['order_success']);

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="empty-state">
            <span class="empty-icon">✅</span>
            <h3>Order Placed Successfully!</h3>
            <p>Your order has been confirmed and is being processed.</p>
            
            <div class="info-card" style="max-width: 500px; margin: 30px auto;">
                <h3>Order Details</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Order Number:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order_number); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="status-badge status-pending">Pending</span>
                    </div>
                </div>
                
                <p style="margin-top: 20px; color: #6b7280; text-align: center;">
                    You will receive updates about your order via email.
                </p>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap; margin-top: 30px;">
                <a href="orders.php" class="btn btn-primary">View My Orders</a>
                <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
            </div>
        </div>
    </div>
</body>
</html>