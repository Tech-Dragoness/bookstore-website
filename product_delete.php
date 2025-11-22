<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$product_id = (int)($_GET['id'] ?? 0);

if ($product_id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
    } catch (PDOException $e) {
        // Silently fail
    }
}

redirect('admin_products.php');
?>