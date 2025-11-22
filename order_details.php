<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = (int)($_GET['id'] ?? 0);

try {
    // Get order details
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    
    if ($stmt->rowCount() === 0) {
        redirect('orders.php');
    }
    
    $order = $stmt->fetch();
    
    // Get order items
    $stmt = $conn->prepare("
        SELECT order_items.*, products.title, products.author 
        FROM order_items 
        JOIN products ON order_items.product_id = products.id 
        WHERE order_items.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
} catch (PDOException $e) {
    redirect('orders.php');
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Order Details</h1>
            <p>Order #<?php echo htmlspecialchars($order['order_number']); ?></p>
        </div>
        
        <div class="back-link">
            <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
        </div>
        
        <div class="order-detail-layout">
            <div class="order-info-section">
                <div class="info-card">
                    <h3>Order Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Order Date:</span>
                            <span class="info-value"><?php echo date('F j, Y - g:i A', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Payment Method:</span>
                            <span class="info-value"><?php echo strtoupper($order['payment_method']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Payment Status:</span>
                            <span class="payment-status payment-<?php echo $order['payment_status']; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Shipping Address</h3>
                    <div class="address-box">
                        <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                    </div>
                </div>
                
                <?php if (!empty($order['notes'])): ?>
                    <div class="info-card">
                        <h3>Order Notes</h3>
                        <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="order-items-section">
                <h3>Order Items</h3>
                <div class="items-list">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item-detail">
                            <div class="item-icon">📚</div>
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                <p class="item-author">by <?php echo htmlspecialchars($item['author']); ?></p>
                                <p class="item-meta">
                                    <?php echo formatPrice($item['price']); ?> × <?php echo $item['quantity']; ?>
                                </p>
                            </div>
                            <div class="item-subtotal">
                                <?php echo formatPrice($item['subtotal']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-summary-box">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($order['total_amount']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>FREE</span>
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span><?php echo formatPrice($order['total_amount']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>