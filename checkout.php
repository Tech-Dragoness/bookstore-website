<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Get cart items
try {
    $stmt = $conn->prepare("
        SELECT cart.*, products.title, products.price, products.stock_quantity 
        FROM cart 
        JOIN products ON cart.product_id = products.id 
        WHERE cart.user_id = ? AND products.status = 'active'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll();
    
    if (empty($cart_items)) {
        redirect('cart.php');
    }
    
    $total_amount = 0;
    foreach ($cart_items as $item) {
        $total_amount += $item['price'] * $item['quantity'];
    }
} catch (PDOException $e) {
    redirect('cart.php');
}

// Get user profile
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $payment_method = sanitizeInput($_POST['payment_method'] ?? 'cod');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Invalid phone number (10 digits required)';
    }
    
    if (empty($address)) {
        $errors[] = 'Shipping address is required';
    }
    
    if (!in_array($payment_method, ['cod', 'card', 'upi'])) {
        $errors[] = 'Invalid payment method';
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        try {
            $conn->beginTransaction();
            
            // Verify stock availability
            $stock_error = false;
            foreach ($cart_items as $item) {
                if (!checkProductAvailability($item['product_id'], $item['quantity'])) {
                    $stock_error = true;
                    break;
                }
            }
            
            if ($stock_error) {
                $conn->rollBack();
                $error = 'Some items are out of stock. Please update your cart.';
            } else {
                // Create order
                $order_number = generateOrderNumber();
                $shipping_address = "$full_name\nPhone: $phone\n$address";
                
                $stmt = $conn->prepare("
                    INSERT INTO orders (user_id, order_number, total_amount, shipping_address, payment_method, notes) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $order_number, $total_amount, $shipping_address, $payment_method, $notes]);
                $order_id = $conn->lastInsertId();
                
                // Create order items and update stock
                foreach ($cart_items as $item) {
                    $stmt = $conn->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $subtotal = $item['price'] * $item['quantity'];
                    $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal]);
                    
                    // Update stock
                    $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                // Clear cart
                $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                
                // Update user profile
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']]);
                
                $conn->commit();
                
                $_SESSION['order_success'] = $order_number;
                redirect('order_success.php');
            }
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = 'Order failed. Please try again.';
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
    <title>Checkout - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container">
        <div class="page-title">
            <h1>Checkout</h1>
            <p>Complete your order</p>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-layout">
            <div class="checkout-form">
                <h2>Shipping Information</h2>
                
                <form method="POST" action="" novalidate>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input 
                            type="text" 
                            id="full_name"
                            name="full_name" 
                            value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                            required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            id="phone"
                            name="phone" 
                            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                            pattern="[0-9]{10}"
                            placeholder="10-digit mobile number"
                            required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Shipping Address</label>
                        <textarea 
                            id="address"
                            name="address" 
                            rows="4"
                            required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="cod">Cash on Delivery</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="upi">UPI Payment</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Order Notes (Optional)</label>
                        <textarea 
                            id="notes"
                            name="notes" 
                            rows="3"
                            placeholder="Any special instructions..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Place Order</button>
                </form>
            </div>
            
            <div class="order-summary">
                <h2>Order Summary</h2>
                
                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                <span>Qty: <?php echo $item['quantity']; ?></span>
                            </div>
                            <span class="item-price"><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-divider"></div>
                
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
            </div>
        </div>
    </div>
</body>
</html>