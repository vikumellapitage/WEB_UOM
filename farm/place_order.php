<?php
require 'db.php';

if(!isLoggedIn() || isFarmer()) {
    redirect('login.php');
}

if(empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$error = '';
$success = false;

try {
    $pdo->beginTransaction();

    $grand_total = 0;
    $order_details = [];

    foreach($_SESSION['cart'] as $product_id => $qty) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND quantity >= ?");
        $stmt->execute([$product_id, $qty]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$product) {
            throw new Exception("Product not available or insufficient stock.");
        }

        $subtotal = $product['price'] * $qty;
        $grand_total += $subtotal;

        $order_details[] = [
            'product_id' => $product_id,
            'quantity'   => $qty,
            'price'      => $product['price'],
            'name'       => $product['name']
        ];
    }

    $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, total) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $grand_total]);
    $order_id = $pdo->lastInsertId();

    foreach($order_details as $item) {
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);

        $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['product_id']]);
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    $success = true;

} catch(Exception $e) {
    $pdo->rollBack();
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Order Placed - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <?php if($success): ?>
        <div class="order-success">
            <span class="checkmark">✅</span>
            <h1>Order Placed Successfully!</h1>
            <p class="page-subtitle">Thank you for your purchase, <?= htmlspecialchars($_SESSION['user_name']) ?>!</p>

            <div class="order-details-box">
                <h3>Order #<?= $order_id ?></h3>
                <?php foreach($order_details as $item): ?>
                    <p>
                        <span><?= htmlspecialchars($item['name']) ?> — <?= $item['quantity'] ?> kg × LKR <?= number_format($item['price'], 2) ?></span>
                        <strong>LKR <?= number_format($item['price'] * $item['quantity'], 2) ?></strong>
                    </p>
                <?php endforeach; ?>
                <p>
                    <strong>Total:</strong>
                    <strong class="price">LKR <?= number_format($grand_total, 2) ?></strong>
                </p>
            </div>

            <div class="btn-group" style="justify-content: center;">
                <a href="view_products.php" class="btn">Continue Shopping</a>
                <a href="dashboard_buyer.php" class="btn btn-outline">View My Orders</a>
            </div>
        </div>
    <?php else: ?>
        <div class="order-success">
            <span class="checkmark"></span>
            <h1>Order Failed</h1>
            <p class="page-subtitle"><?= htmlspecialchars($error) ?></p>
            <a href="cart.php" class="btn">Back to Cart</a>
        </div>
    <?php endif; ?>
</div>
<script src="theme.js"></script>
</body>
</html>