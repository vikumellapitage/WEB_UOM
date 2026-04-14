<?php
require 'db.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if($user['role'] == 'farmer') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE farmer_id = ?");
    $stmt->execute([$user['id']]);
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT oi.order_id) as total 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.farmer_id = ?
    ");
    $stmt->execute([$user['id']]);
    $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(oi.price * oi.quantity), 0) as earnings 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.farmer_id = ?
    ");
    $stmt->execute([$user['id']]);
    $earnings = $stmt->fetch(PDO::FETCH_ASSOC)['earnings'];

} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE buyer_id = ?");
    $stmt->execute([$user['id']]);
    $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as spent FROM orders WHERE buyer_id = ?");
    $stmt->execute([$user['id']]);
    $total_spent = $stmt->fetch(PDO::FETCH_ASSOC)['spent'];
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>My Profile - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <div class="profile-container">

        <div class="profile-header">
            <div class="profile-avatar">
                <?= $user['role'] == 'farmer' ? '🌾' : '🛒' ?>
            </div>
            <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
            <span class="role-badge">
                <?= $user['role'] == 'farmer' ? '🌾 Farmer' : '🛒 Buyer' ?>
            </span>
        </div>

        <div class="profile-stats">
            <?php if($user['role'] == 'farmer'): ?>
                <div class="profile-stat-card">
                    <p>Products Listed</p>
                    <h3><?= $total_products ?></h3>
                </div>
                <div class="profile-stat-card">
                    <p>Orders Received</p>
                    <h3><?= $total_orders ?></h3>
                </div>
                <div class="profile-stat-card">
                    <p>Total Earnings</p>
                    <h3>LKR <?= number_format($earnings, 2) ?></h3>
                </div>
            <?php else: ?>
                <div class="profile-stat-card">
                    <p>Total Orders</p>
                    <h3><?= $total_orders ?></h3>
                </div>
                <div class="profile-stat-card">
                    <p>Total Spent</p>
                    <h3>LKR <?= number_format($total_spent, 2) ?></h3>
                </div>
                <div class="profile-stat-card">
                    <p>Cart Items</p>
                    <h3><?= count($_SESSION['cart'] ?? []) ?></h3>
                </div>
            <?php endif; ?>
        </div>

        <div class="profile-info">
            <h3>Account Details</h3>
            <div class="info-row">
                <span class="info-label">Full Name</span>
                <span class="info-value"><?= htmlspecialchars($user['name']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email Address</span>
                <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Account Type</span>
                <span class="info-value"><?= ucfirst($user['role']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Member Since</span>
                <span class="info-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></span>
            </div>
        </div>

        <div class="btn-group" style="justify-content: center;">
            <a href="edit_profile.php" class="btn">Edit Profile</a>
            <?php if(isFarmer()): ?>
                <a href="dashboard_farmer.php" class="btn btn-outline">Dashboard</a>
            <?php else: ?>
                <a href="view_products.php" class="btn btn-outline">Shop Now</a>
            <?php endif; ?>
        </div>

    </div>
</div>
<script src="theme.js"></script>
</body>
</html>