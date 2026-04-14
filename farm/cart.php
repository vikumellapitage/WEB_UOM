<?php
require 'db.php';

if(!isLoggedIn() || isFarmer()) {
    redirect('login.php');
}

if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if(isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
    redirect('cart.php');
}

if(isset($_GET['update']) && isset($_GET['qty'])) {
    $update_id = (int)$_GET['update'];
    $new_qty   = (int)$_GET['qty'];

    if($new_qty <= 0) {
        unset($_SESSION['cart'][$update_id]);
    } else {
        $_SESSION['cart'][$update_id] = $new_qty;
    }
    redirect('cart.php');
}

$cart_items = [];
$grand_total = 0;

if(!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT p.*, u.name as farmer_name 
        FROM products p 
        JOIN users u ON p.farmer_id = u.id 
        WHERE p.id IN ($placeholders)
    ");
    $stmt->execute($ids);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($cart_items as $item) {
        $qty = $_SESSION['cart'][$item['id']];
        $grand_total += $item['price'] * $qty;
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Cart - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <h1 class="page-title">Your Cart</h1>
    <p class="page-subtitle"><?= count($cart_items) ?> item(s) in your cart</p>

    <?php if(!empty($cart_items)): ?>

        <div class="cart-item" style="opacity:0.7; font-weight:bold;">
            <span>Product</span>
            <span>Price/kg</span>
            <span>Quantity</span>
            <span>Subtotal</span>
            <span>Action</span>
        </div>

        <?php foreach($cart_items as $item): ?>
            <?php 
                $qty = $_SESSION['cart'][$item['id']];
                $subtotal = $item['price'] * $qty;
            ?>
            <div class="cart-item">
                <div>
                    <strong><?= htmlspecialchars($item['name']) ?></strong>
                    <p class="farmer-name">by <?= htmlspecialchars($item['farmer_name']) ?></p>
                </div>
                <span>LKR <?= number_format($item['price'], 2) ?></span>
                <div class="qty-controls">
                    <a href="cart.php?update=<?= $item['id'] ?>&qty=<?= $qty - 1 ?>" class="qty-btn">−</a>
                    <strong><?= $qty ?> kg</strong>
                    <a href="cart.php?update=<?= $item['id'] ?>&qty=<?= $qty + 1 ?>" class="qty-btn">+</a>
                </div>
                <strong>LKR <?= number_format($subtotal, 2) ?></strong>
                <a href="cart.php?remove=<?= $item['id'] ?>" class="remove-btn" onclick="return confirm('Remove this item?')">Remove</a>
            </div>
        <?php endforeach; ?>

        <div class="cart-total">
            <h2>Grand Total: <span class="price">LKR <?= number_format($grand_total, 2) ?></span></h2>
            <p class="page-subtitle">Delivery charges may apply</p>
            <div class="btn-group" style="justify-content: flex-end;">
                <a href="place_order.php" class="btn">Place Order</a>
                <a href="view_products.php" class="btn btn-outline">Continue Shopping</a>
            </div>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <span>🛒</span>
            <h3>Your cart is empty</h3>
            <p>Add some fresh vegetables to get started!</p>
            <a href="view_products.php" class="btn">Browse Products</a>
        </div>
    <?php endif; ?>
</div>

<script src="theme.js"></script>

</body>
</html>