<header class="main-header">
    <div class="header-container">
        <div class="header-left">
            <a href="index.php" class="logo">
                <span class="logo-icon">📚</span>
                <span class="logo-text">Bookstore</span>
            </a>
        </div>
        
        <nav class="main-nav">
            <a href="index.php" class="nav-link">Browse Books</a>
            <?php if (isAdmin()): ?>
                <a href="admin_dashboard.php" class="nav-link">Admin Panel</a>
            <?php endif; ?>
            <a href="orders.php" class="nav-link">My Orders</a>
        </nav>
        
        <div class="header-right">
            <div class="user-menu">
                <span class="user-name">Hello, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
                <?php if (isAdmin()): ?>
                    <span class="role-badge admin">Admin</span>
                <?php endif; ?>
            </div>
            
            <a href="cart.php" class="cart-link">
                <span class="cart-icon">🛒</span>
                <span class="cart-text">Cart</span>
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="profile.php" class="btn btn-sm btn-secondary">Profile</a>
            <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
    </div>
</header>