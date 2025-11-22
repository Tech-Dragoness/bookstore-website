<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add') {
            $product_id = (int)($_POST['product_id'] ?? 0);
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            // Check product availability
            if (!checkProductAvailability($product_id, $quantity)) {
                $error = 'Product is out of stock or insufficient quantity available';
            } else {
                // Check if item exists in cart
                $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$_SESSION['user_id'], $product_id]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $new_quantity = $existing['quantity'] + $quantity;
                    if (!checkProductAvailability($product_id, $new_quantity)) {
                        $error = 'Cannot add more items. Insufficient stock.';
                    } else {
                        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                        $stmt->execute([$new_quantity, $existing['id']]);
                        $success = 'Cart updated successfully!';
                    }
                } else {
                    $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
                    $success = 'Item added to cart!';
                }
            }
        } elseif ($action === 'update') {
            $cart_id = (int)($_POST['cart_id'] ?? 0);
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            // Get product_id for availability check
            $stmt = $conn->prepare("SELECT product_id FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $_SESSION['user_id']]);
            $cart_item = $stmt->fetch();
            
            if ($cart_item && checkProductAvailability($cart_item['product_id'], $quantity)) {
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
                $success = 'Cart updated!';
            } else {
                $error = 'Insufficient stock available';
            }
        } elseif ($action === 'remove') {
            $cart_id = (int)($_POST['cart_id'] ?? 0);
            $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $_SESSION['user_id']]);
            $success = 'Item removed from cart';
        }
    } catch (PDOException $e) {
        $error = 'Operation failed. Please try again.';
    }
}

// Get cart items
try {
    $stmt = $conn->prepare("
        SELECT cart.*, products.title, products.author, products.price, products.stock_quantity 
        FROM cart 
        JOIN products ON cart.product_id = products.id 
        WHERE cart.user_id = ? AND products.status = 'active'
        ORDER BY cart.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll();
    
    $total_amount = 0;
    foreach ($cart_items as $item) {
        $total_amount += $item['price'] * $item['quantity'];
    }
} catch (PDOException $e) {
    $cart_items = [];
    $total_amount = 0;
}

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Shopping Cart</h1>
            <p>Review your items before checkout</p>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($cart_items)): ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-image">
                                <span class="book-icon">📚</span>
                            </div>
                            
                            <div class="item-details">
                                <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                                <p class="item-author">by <?php echo htmlspecialchars($item['author']); ?></p>
                                <p class="item-price"><?php echo formatPrice($item['price']); ?> each</p>
                                
                                <?php if ($item['stock_quantity'] < $item['quantity']): ?>
                                    <p class="stock-warning">Only <?php echo $item['stock_quantity']; ?> available in stock</p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-actions">
                                <form method="POST" action="" class="quantity-form">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <label for="qty_<?php echo $item['id']; ?>">Qty:</label>
                                    <input 
                                        type="number" 
                                        id="qty_<?php echo $item['id']; ?>"
                                        name="quantity" 
                                        value="<?php echo $item['quantity']; ?>" 
                                        min="1" 
                                        max="<?php echo $item['stock_quantity']; ?>"
                                        onchange="this.form.submit()">
                                </form>
                                
                                <div class="item-subtotal">
                                    <strong><?php echo formatPrice($item['price'] * $item['quantity']); ?></strong>
                                </div>
                                
                                <form method="POST" action="" class="remove-form">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn-remove" onclick="return confirm('Remove this item?')">Remove</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <h2>Order Summary</h2>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo formatPrice($total_amount); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>FREE</span>
                    </div>
                    
                    <div class="summary-divider"></div>
                    
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span><?php echo formatPrice($total_amount); ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-primary btn-block">Proceed to Checkout</a>
                    <a href="index.php" class="btn btn-secondary btn-block">Continue Shopping</a>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">🛒</span>
                <h3>Your Cart is Empty</h3>
                <p>Add some books to get started</p>
                <a href="index.php" class="btn btn-primary">Browse Books</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>