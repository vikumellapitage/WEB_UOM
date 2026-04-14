<?php
require 'db.php';

if(!isLoggedIn() || isFarmer()) {
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE buyer_id = ? ORDER BY order_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_orders = count($orders);
$total_spent = 0;
foreach($orders as $o) {
    $total_spent += $o['total'];
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Buyer Dashboard - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <h1 class="page-title">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
    <p class="page-subtitle">Your shopping dashboard</p>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-icon">📦</span>
            <h3><?= $total_orders ?></h3>
            <p>Total Orders</p>
        </div>
        <div class="stat-card">
            <span class="stat-icon">💰</span>
            <h3>LKR <?= number_format($total_spent, 2) ?></h3>
            <p>Total Spent</p>
        </div>
        <div class="stat-card">
            <span class="stat-icon">🛒</span>
            <h3><?= count($_SESSION['cart'] ?? []) ?></h3>
            <p>Cart Items</p>
        </div>
    </div>

    <div class="btn-group">
        <a href="view_products.php" class="btn">Browse Products</a>
        <a href="cart.php" class="btn btn-outline">View Cart</a>
    </div>

    <h2 class="page-title" style="margin-top:3rem;">Order History</h2>

    <?php if(count($orders) > 0): ?>
        <?php foreach($orders as $order): ?>
            <div class="order-card">
                <div>
                    <strong>Order #<?= $order['id'] ?></strong>
                    <p class="farmer-name"><?= date('F j, Y - g:i A', strtotime($order['order_date'])) ?></p>
                </div>
                <div>
                    <span class="price">LKR <?= number_format($order['total'], 2) ?></span>
                    <span class="stock-badge">✓ Confirmed</span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <span>📭</span>
            <h3>No orders yet</h3>
            <p>Start shopping for fresh produce!</p>
        </div>
    <?php endif; ?>
</div>

<script src="theme.js"></script>

</body>
</html>