<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$search = isset($_GET['search']) ? trim(sanitizeInput($_GET['search'])) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

try {
    if (!empty($search)) {
        $search_param = "%" . $search . "%";
        
        $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE title LIKE ? OR author LIKE ?");
        $count_stmt->execute([$search_param, $search_param]);
        $total_products = $count_stmt->fetch()['total'];
        
        $stmt = $conn->prepare("
            SELECT products.*, categories.name as category_name 
            FROM products 
            LEFT JOIN categories ON products.category_id = categories.id 
            WHERE products.title LIKE ? OR products.author LIKE ?
            ORDER BY products.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$search_param, $search_param, ITEMS_PER_PAGE, $offset]);
    } else {
        $count_stmt = $conn->query("SELECT COUNT(*) as total FROM products");
        $total_products = $count_stmt->fetch()['total'];
        
        $stmt = $conn->prepare("
            SELECT products.*, categories.name as category_name 
            FROM products 
            LEFT JOIN categories ON products.category_id = categories.id 
            ORDER BY products.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ITEMS_PER_PAGE, $offset]);
    }
    
    $products = $stmt->fetchAll();
    $total_pages = ceil($total_products / ITEMS_PER_PAGE);
} catch (PDOException $e) {
    $products = [];
    $total_products = 0;
    $total_pages = 0;
    error_log("Database error in admin_products.php: " . $e->getMessage());
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Manage Books</h1>
            <p>View and edit your inventory</p>
        </div>
        
        <div class="admin-nav">
            <a href="admin_dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
            <a href="product_create.php" class="btn btn-primary">Add New Book</a>
        </div>
        
        <div class="filter-section">
            <form method="GET" action="admin_products.php" class="filter-form">
                <div class="search-box">
                    <input 
                        type="text" 
                        name="search" 
                        class="search-input" 
                        placeholder="Search books by title or author..." 
                        value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-search">Search</button>
                </div>
                <?php if (!empty($search)): ?>
                    <a href="admin_products.php" class="btn btn-secondary">Clear Search</a>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if (!empty($search)): ?>
            <div class="filter-info">
                <span>Searching for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong></span>
                <span>Found <?php echo $total_products; ?> book(s)</span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($products)): ?>
            <div class="admin-section">
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($product['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($product['author']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo formatPrice($product['price']); ?></td>
                                    <td>
                                        <span class="stock-quantity <?php echo $product['stock_quantity'] == 0 ? 'out-of-stock' : ($product['stock_quantity'] <= 5 ? 'low-stock' : ''); ?>">
                                            <?php echo $product['stock_quantity']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $product['status'] === 'active' ? 'delivered' : 'cancelled'; ?>">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="product_edit.php?id=<?php echo $product['id']; ?>" class="btn-link">Edit</a>
                                        <a href="product_delete.php?id=<?php echo $product['id']; ?>" class="btn-link delete" 
                                           onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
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
                <span class="empty-icon">📚</span>
                <h3>No Books Found</h3>
                <p><?php echo !empty($search) ? 'Try a different search term' : 'Add your first book to get started'; ?></p>
                <?php if (empty($search)): ?>
                    <a href="product_create.php" class="btn btn-primary">Add New Book</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>