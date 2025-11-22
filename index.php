<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$search = isset($_GET['search']) ? trim(sanitizeInput($_GET['search'])) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sort = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Get categories for filter
try {
    $categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Build query
$where_conditions = ["products.status = 'active'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(products.title LIKE ? OR products.author LIKE ? OR products.description LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($category_id > 0) {
    $where_conditions[] = "products.category_id = ?";
    $params[] = $category_id;
}

$where_clause = implode(' AND ', $where_conditions);

// Determine sorting
switch($sort) {
    case 'price_low':
        $order_by = 'products.price ASC';
        break;
    case 'price_high':
        $order_by = 'products.price DESC';
        break;
    case 'title':
        $order_by = 'products.title ASC';
        break;
    case 'author':
        $order_by = 'products.author ASC';
        break;
    default:
        $order_by = 'products.created_at DESC';
}

try {
    // Count total products
    $count_query = "SELECT COUNT(*) as total FROM products WHERE $where_clause";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute($params);
    $total_products = $count_stmt->fetch()['total'];
    
    // Get products - add LIMIT and OFFSET to params array
    $query = "SELECT products.*, categories.name as category_name 
              FROM products 
              LEFT JOIN categories ON products.category_id = categories.id 
              WHERE $where_clause 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($query);
    // Merge existing params with limit/offset
    $exec_params = array_merge($params, [ITEMS_PER_PAGE, $offset]);
    $stmt->execute($exec_params);
    $products = $stmt->fetchAll();
    
    $total_pages = ceil($total_products / ITEMS_PER_PAGE);
} catch (PDOException $e) {
    $products = [];
    $total_products = 0;
    $total_pages = 0;
    // Log the actual error for debugging
    error_log("Database error in index.php: " . $e->getMessage());
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookstore - Browse Books</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Discover Amazing Books</h1>
            <p>Find your next favorite read</p>
        </div>
        
        <!-- Search and Filter Section -->
        <div class="filter-section">
            <form method="GET" action="index.php" class="filter-form">
                <div class="search-box">
                    <input 
                        type="text" 
                        name="search" 
                        class="search-input" 
                        placeholder="Search by title, author, or description..." 
                        value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-search">Search</button>
                </div>
                
                <div class="filter-row">
                    <select name="category" class="filter-select" onchange="this.form.submit()">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="sort" class="filter-select" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="title" <?php echo $sort === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
                        <option value="author" <?php echo $sort === 'author' ? 'selected' : ''; ?>>Author A-Z</option>
                    </select>
                    
                    <?php if (!empty($search) || $category_id > 0): ?>
                        <a href="index.php" class="btn btn-secondary">Clear Filters</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if (!empty($search) || $category_id > 0): ?>
            <div class="filter-info">
                <?php if (!empty($search)): ?>
                    <span>Searching for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong></span>
                <?php endif; ?>
                <?php if ($category_id > 0): ?>
                    <span>Category: <strong><?php 
                        $cat = array_filter($categories, function($c) use ($category_id) {
                            return $c['id'] == $category_id;
                        });
                        if (!empty($cat)) {
                            echo htmlspecialchars(reset($cat)['name']);
                        }
                    ?></strong></span>
                <?php endif; ?>
                <span>Found <?php echo $total_products; ?> book(s)</span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($products)): ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <div class="product-placeholder">
                                <span class="book-icon">📚</span>
                            </div>
                            <?php if ($product['stock_quantity'] == 0): ?>
                                <span class="badge badge-out-stock">Out of Stock</span>
                            <?php elseif ($product['stock_quantity'] <= 5): ?>
                                <span class="badge badge-low-stock">Only <?php echo $product['stock_quantity']; ?> left</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['title']); ?></h3>
                            <p class="product-author">by <?php echo htmlspecialchars($product['author']); ?></p>
                            
                            <?php if ($product['category_name']): ?>
                                <span class="category-badge"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <?php endif; ?>
                            
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...
                            </p>
                            
                            <div class="product-footer">
                                <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                                
                                <?php if ($product['stock_quantity'] > 0): ?>
                                    <form method="POST" action="cart.php" class="add-to-cart-form">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-sm btn-primary">Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-disabled" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isAdmin()): ?>
                                <div class="admin-actions">
                                    <a href="product_edit.php?id=<?php echo $product['id']; ?>" class="btn-link">Edit</a>
                                    <a href="product_delete.php?id=<?php echo $product['id']; ?>" class="btn-link delete" 
                                       onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <?php include 'pagination.php'; ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📖</span>
                <h3>No Books Found</h3>
                <p><?php echo !empty($search) || $category_id > 0 ? 'Try adjusting your filters' : 'Check back soon for new arrivals'; ?></p>
                <?php if (!empty($search) || $category_id > 0): ?>
                    <a href="index.php" class="btn btn-primary">View All Books</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>