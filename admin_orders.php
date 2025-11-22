<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$status_filter = sanitizeInput($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * ORDERS_PER_PAGE;

try {
    $where_clause = '';
    $params = [];
    
    if (!empty($status_filter)) {
        $where_clause = 'WHERE orders.status = ?';
        $params[] = $status_filter;
    }
    
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders $where_clause");
    $count_stmt->execute($params);
    $total_orders = $count_stmt->fetch()['total'];
    
    $stmt = $conn->prepare("
        SELECT orders.*, users.username, users.email 
        FROM orders 
        JOIN users ON orders.user_id = users.id 
        $where_clause
        ORDER BY orders.created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([...$params, ORDERS_PER_PAGE, $offset]);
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
    <title>Manage Orders - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Manage Orders</h1>
            <p>View and update customer orders</p>
        </div>
        
        <div class="admin-nav">
            <a href="admin_dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="filter-row">
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="">All Orders</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    
                    <?php if (!empty($status_filter)): ?>
                        <a href="admin_orders.php" class="btn btn-secondary">Clear Filter</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if (!empty($orders)): ?>
            <div class="admin-section">
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($order['username']); ?><br>
                                        <small><?php echo htmlspecialchars($order['email']); ?></small>
                                    </td>
                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="payment-status payment-<?php echo $order['payment_status']; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="admin_order_details.php?id=<?php echo $order['id']; ?>" class="btn-link">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <?php include 'pagination.php'; ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📦</span>
                <h3>No Orders Found</h3>
                <p><?php echo !empty($status_filter) ? 'Try a different filter' : 'No orders have been placed yet'; ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>