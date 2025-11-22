<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$error = '';
$success = '';

$product_id = (int)($_GET['id'] ?? 0);

if ($product_id <= 0) {
    redirect('admin_products.php');
}

// Get categories
try {
    $categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Get product
try {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    
    if ($stmt->rowCount() === 0) {
        redirect('admin_products.php');
    }
    
    $product = $stmt->fetch();
} catch (PDOException $e) {
    redirect('admin_products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $author = sanitizeInput($_POST['author'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
    $isbn = sanitizeInput($_POST['isbn'] ?? '');
    $publisher = sanitizeInput($_POST['publisher'] ?? '');
    $publication_year = (int)($_POST['publication_year'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'active');
    
    $errors = [];
    
    if (empty($title)) {
        $errors[] = 'Title is required';
    }
    
    if (empty($author)) {
        $errors[] = 'Author is required';
    }
    
    if ($price <= 0) {
        $errors[] = 'Price must be greater than 0';
    }
    
    if ($stock_quantity < 0) {
        $errors[] = 'Stock quantity cannot be negative';
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE products 
                SET title = ?, author = ?, description = ?, category_id = ?, price = ?, 
                    stock_quantity = ?, isbn = ?, publisher = ?, publication_year = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $title, $author, $description, 
                $category_id > 0 ? $category_id : null, 
                $price, $stock_quantity, $isbn, $publisher, 
                $publication_year > 0 ? $publication_year : null, 
                $status, $product_id
            ]);
            
            $success = 'Book updated successfully!';
            
            // Refresh product data
            $product['title'] = $title;
            $product['author'] = $author;
            $product['description'] = $description;
            $product['category_id'] = $category_id;
            $product['price'] = $price;
            $product['stock_quantity'] = $stock_quantity;
            $product['isbn'] = $isbn;
            $product['publisher'] = $publisher;
            $product['publication_year'] = $publication_year;
            $product['status'] = $status;
        } catch (PDOException $e) {
            $error = 'Failed to update book. Please try again.';
        }
    }
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Edit Book</h1>
            <p>Update book information</p>
        </div>
        
        <div class="back-link">
            <a href="admin_products.php" class="btn btn-secondary">← Back to Products</a>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="product-form" novalidate>
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Book Title *</label>
                    <input 
                        type="text" 
                        id="title"
                        name="title" 
                        value="<?php echo htmlspecialchars($product['title']); ?>"
                        maxlength="255"
                        required>
                </div>
                
                <div class="form-group">
                    <label for="author">Author *</label>
                    <input 
                        type="text" 
                        id="author"
                        name="author" 
                        value="<?php echo htmlspecialchars($product['author']); ?>"
                        maxlength="100"
                        required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea 
                    id="description"
                    name="description" 
                    rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id">
                        <option value="0">None</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="price">Price (₹) *</label>
                    <input 
                        type="number" 
                        id="price"
                        name="price" 
                        value="<?php echo $product['price']; ?>"
                        step="0.01"
                        min="0"
                        required>
                </div>
                
                <div class="form-group">
                    <label for="stock_quantity">Stock Quantity *</label>
                    <input 
                        type="number" 
                        id="stock_quantity"
                        name="stock_quantity" 
                        value="<?php echo $product['stock_quantity']; ?>"
                        min="0"
                        required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="isbn">ISBN</label>
                    <input 
                        type="text" 
                        id="isbn"
                        name="isbn" 
                        value="<?php echo htmlspecialchars($product['isbn']); ?>"
                        maxlength="20">
                </div>
                
                <div class="form-group">
                    <label for="publisher">Publisher</label>
                    <input 
                        type="text" 
                        id="publisher"
                        name="publisher" 
                        value="<?php echo htmlspecialchars($product['publisher']); ?>"
                        maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="publication_year">Publication Year</label>
                    <input 
                        type="number" 
                        id="publication_year"
                        name="publication_year" 
                        value="<?php echo $product['publication_year']; ?>"
                        min="1000"
                        max="<?php echo date('Y'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $product['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Book</button>
        </form>
    </div>
</body>
</html>