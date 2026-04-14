<?php require 'db.php'; ?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Farm To People - Fresh Vegetables Direct from Farmers</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <div class="hero">
        <div class="hero-content">
            <div class="hero-badge">
                Fresh from Local Farms
            </div>
            <h1>
                Natural Organic<br>
                <span class="highlight">Fresh Produce</span>
            </h1>
            <p>
                Connect directly with local farmers. No middlemen, fair prices, 
                100% fresh food delivered straight from the farm to your table.
            </p>
            <div class="btn-group">
                <a href="view_products.php" class="btn">Shop Now</a>
                <a href="register.php" class="btn btn-outline">Become a Farmer</a>
            </div>
        </div>

        <div class="hero-visual">
            <?php if(file_exists('images/vegetables.png')): ?>
                <img src="images/vegetables.png" alt="Fresh Produce" class="hero-image">
            <?php else: ?>
                <!-- Fallback emoji if image doesn't exist -->
                <div class="hero-emoji"></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> Farm To People. Connecting farmers and consumers. 🌱</p>
</footer>

<script src="theme.js"></script>
</body>
</html>