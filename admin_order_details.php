<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$error = '';
$success = '';

$order_id = (int)($_GET['id'] ?? 0);

try {
    // Get order details
    $stmt = $conn->prepare("
        SELECT orders.*, users.username, users.email 
        FROM orders 
        JOIN users ON orders.user_id = users.id 
        WHERE orders.id = ?
    ");
    $stmt->execute([$order_id]);
    
    if ($stmt->rowCount() === 0) {
        redirect('admin_orders.php');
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
    redirect('admin_orders.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = sanitizeInput($_POST['status'] ?? '');
    $payment_status = sanitizeInput($_POST['payment_status'] ?? '');
    
    if (in_array($new_status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled']) &&
        in_array($payment_status, ['pending', 'paid', 'failed'])) {
        try {
            $stmt = $conn->prepare("UPDATE orders SET status = ?, payment_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $payment_status, $order_id]);
            
            $order['status'] = $new_status;
            $order['payment_status'] = $payment_status;
            $success = 'Order updated successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to update order. Please try again.';
        }
    } else {
        $error = 'Invalid status values';
    }
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Admin - Bookstore</title>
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
            <a href="admin_orders.php" class="btn btn-secondary">← Back to Orders</a>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="order-detail-layout">
            <div class="order-info-section">
                <div class="info-card">
                    <h3>Customer Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Order Date:</span>
                            <span class="info-value"><?php echo date('F j, Y - g:i A', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Payment Method:</span>
                            <span class="info-value"><?php echo strtoupper($order['payment_method']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Update Order Status</h3>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="status">Order Status</label>
                            <select id="status" name="status" required>
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_status">Payment Status</label>
                            <select id="payment_status" name="payment_status" required>
                                <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </form>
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