<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * ORDERS_PER_PAGE;

try {
    // Get user's orders
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
    $count_stmt->execute([$_SESSION['user_id']]);
    $total_orders = $count_stmt->fetch()['total'];
    
    $stmt = $conn->prepare("
        SELECT * FROM orders 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$_SESSION['user_id'], ORDERS_PER_PAGE, $offset]);
    $orders = $stmt->fetchAll();
    
    $total_pages = ceil($total_orders / ORDERS_PER_PAGE);
} catch (PDOException $e) {
    $orders = [];
    $total_orders = 0;
    $total_pages = 0;
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>My Orders</h1>
            <p>Track your purchases</p>
        </div>
        
        <?php if (!empty($orders)): ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                                <p class="order-date">Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-details">
                                <div class="detail-row">
                                    <span class="detail-label">Total Amount:</span>
                                    <span class="detail-value"><?php echo formatPrice($order['total_amount']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Payment Method:</span>
                                    <span class="detail-value"><?php echo strtoupper($order['payment_method']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Payment Status:</span>
                                    <span class="payment-status payment-<?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="order-footer">
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <?php include 'pagination.php'; ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📦</span>
                <h3>No Orders Yet</h3>
                <p>Start shopping to see your orders here</p>
                <a href="index.php" class="btn btn-primary">Browse Books</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>