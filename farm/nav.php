
<nav>
    <a href="index.php" class="logo">
        FARM TO <span class="logo-accent">PEOPLE</span>
    </a>
    <div class="nav-links">
        <a href="index.php" <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : '' ?>>Home</a>
        <a href="view_products.php" <?= basename($_SERVER['PHP_SELF']) == 'view_products.php' ? 'class="active"' : '' ?>>Products</a>

        <?php if(isLoggedIn()): ?>

            <?php if(isFarmer()): ?>
                <a href="dashboard_farmer.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard_farmer.php' ? 'class="active"' : '' ?>>Dashboard</a>
                <a href="add_product.php" <?= basename($_SERVER['PHP_SELF']) == 'add_product.php' ? 'class="active"' : '' ?>>+ Add Product</a>
            <?php else: ?>
                <a href="dashboard_buyer.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard_buyer.php' ? 'class="active"' : '' ?>>My Orders</a>
                <a href="cart.php" <?= basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'class="active"' : '' ?>>
                    🛒 Cart 
                    <span class="cart-badge">
                        <?= count($_SESSION['cart'] ?? []) ?>
                    </span>
                </a>
            <?php endif; ?>

            <a href="profile.php" class="nav-profile">
                👤 <?= htmlspecialchars($_SESSION['user_name']) ?>
            </a>
            <a href="logout.php">Logout</a>

        <?php else: ?>
            <a href="login.php" <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'class="active"' : '' ?>>Login</a>
            <a href="register.php" <?= basename($_SERVER['PHP_SELF']) == 'register.php' ? 'class="active"' : '' ?>>Register</a>
        <?php endif; ?>

        <button class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
            <span class="icon-sun">☀️</span>
            <span class="icon-moon">🌙</span>
        </button>
    </div>
</nav>




