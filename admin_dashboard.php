<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Get statistics
try {
    $stats = [];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM orders");
    $stats['total_orders'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $stats['total_customers'] = $stmt->fetch()['total'];
    
    $stmt = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
    $stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
    
    // Recent orders
    $stmt = $conn->query("
        SELECT orders.*, users.username, users.email 
        FROM orders 
        JOIN users ON orders.user_id = users.id 
        ORDER BY orders.created_at DESC 
        LIMIT 10
    ");
    $recent_orders = $stmt->fetchAll();
    
    // Low stock products
    $stmt = $conn->query("
        SELECT * FROM products 
        WHERE status = 'active' AND stock_quantity <= 5 
        ORDER BY stock_quantity ASC 
        LIMIT 10
    ");
    $low_stock = $stmt->fetchAll();
} catch (PDOException $e) {
    $stats = ['total_products' => 0, 'total_orders' => 0, 'total_customers' => 0, 'total_revenue' => 0];
    $recent_orders = [];
    $low_stock = [];
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Admin Dashboard</h1>
            <p>Manage your bookstore</p>
        </div>
        
        <div class="admin-nav">
            <a href="product_create.php" class="btn btn-primary">Add New Book</a>
            <a href="admin_products.php" class="btn btn-secondary">Manage Books</a>
            <a href="admin_orders.php" class="btn btn-secondary">Manage Orders</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_products']; ?></h3>
                    <p>Active Books</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_orders']; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_customers']; ?></h3>
                    <p>Customers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3><?php echo formatPrice($stats['total_revenue']); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>
        
        <div class="admin-grid">
            <div class="admin-section">
                <h2>Recent Orders</h2>
                <?php if (!empty($recent_orders)): ?>
                    <div class="admin-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo htmlspecialchars($order['username']); ?></td>
                                        <td><?php echo formatPrice($order['total_amount']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php echo ucfirst($order['status']); ?>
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
                <?php else: ?>
                    <p class="no-data">No orders yet</p>
                <?php endif; ?>
            </div>
            
            <div class="admin-section">
                <h2>Low Stock Alert</h2>
                <?php if (!empty($low_stock)): ?>
                    <div class="stock-list">
                        <?php foreach ($low_stock as $product): ?>
                            <div class="stock-item">
                                <div class="stock-info">
                                    <strong><?php echo htmlspecialchars($product['title']); ?></strong>
                                    <span class="stock-quantity <?php echo $product['stock_quantity'] == 0 ? 'out-of-stock' : 'low-stock'; ?>">
                                        <?php echo $product['stock_quantity']; ?> in stock
                                    </span>
                                </div>
                                <a href="product_edit.php?id=<?php echo $product['id']; ?>" class="btn-link">Update</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="no-data">All products have sufficient stock</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>