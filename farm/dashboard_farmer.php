<?php
require 'db.php';

if(!isLoggedIn() || !isFarmer()) {
    redirect('login.php');
}

if(isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND farmer_id = ?");
    $stmt->execute([$product_id, $_SESSION['user_id']]);
    redirect('dashboard_farmer.php');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE farmer_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_products = count($products);

$stmt2 = $pdo->prepare("
    SELECT COUNT(DISTINCT oi.order_id) as total_orders 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE p.farmer_id = ?
");
$stmt2->execute([$_SESSION['user_id']]);
$total_orders = $stmt2->fetch(PDO::FETCH_ASSOC)['total_orders'];

$stmt3 = $pdo->prepare("
    SELECT COALESCE(SUM(oi.price * oi.quantity), 0) as earnings 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE p.farmer_id = ?
");
$stmt3->execute([$_SESSION['user_id']]);
$earnings = $stmt3->fetch(PDO::FETCH_ASSOC)['earnings'];
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Farmer Dashboard - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <h1 class="page-title">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?> </h1>
    <p class="page-subtitle">Manage your farm products from here</p>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-icon">📦</span>
            <h3><?= $total_products ?></h3>
            <p>Total Products</p>
        </div>
        <div class="stat-card">
            <span class="stat-icon">🛒</span>
            <h3><?= $total_orders ?></h3>
            <p>Orders Received</p>
        </div>
        <div class="stat-card">
            <span class="stat-icon">💰</span>
            <h3>LKR <?= number_format($earnings, 2) ?></h3>
            <p>Total Earnings</p>
        </div>
    </div>

    <a href="add_product.php" class="btn">+ Add New Product</a>

    <?php if(count($products) > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td>LKR <?= number_format($product['price'], 2) ?></td>
                        <td><?= $product['quantity'] ?> kg</td>
                        <td><?= htmlspecialchars(substr($product['description'], 0, 50)) ?>...</td>
                        <td class="actions">
                            <a href="edit_product.php?id=<?= $product['id'] ?>" class="edit-btn">Edit</a>
                            <a href="dashboard_farmer.php?delete=<?= $product['id'] ?>" 
                               class="delete-btn" 
                               onclick="return confirm('Are you sure you want to delete this product?')">
                               Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span>📦</span>
            <h3>No products yet</h3>
            <p>Start by adding your first product!</p>
            <a href="add_product.php" class="btn btn-small">Add Product</a>
        </div>
    <?php endif; ?>
</div>

<script src="theme.js"></script>
</body>
</html>