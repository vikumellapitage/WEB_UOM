<?php
require 'db.php';

$stmt = $pdo->query("
    SELECT p.*, u.name as farmer_name 
    FROM products p 
    JOIN users u ON p.farmer_id = u.id 
    WHERE p.quantity > 0 
    ORDER BY p.created_at DESC
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if(isset($_POST['add_to_cart']) && isLoggedIn() && !isFarmer()) {
    $pid      = (int)$_POST['product_id'];
    $qty      = (int)$_POST['quantity'];
    $max_qty  = (int)$_POST['max_quantity'];

    if($qty < 1) $qty = 1;
    if($qty > $max_qty) $qty = $max_qty;

    if(!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if(isset($_SESSION['cart'][$pid])) {
        $new_qty = $_SESSION['cart'][$pid] + $qty;
        $_SESSION['cart'][$pid] = min($new_qty, $max_qty);
    } else {
        $_SESSION['cart'][$pid] = $qty;
    }

    redirect('view_products.php?added=1');
}

$added = isset($_GET['added']);
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Products - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Modal styles - keep these as they're specific to this page */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-box {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 2rem;
            width: 90%;
            max-width: 420px;
            box-shadow: var(--shadow-lg);
            animation: modalPop 0.3s ease;
            position: relative;
        }

        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.9) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .modal-close:hover {
            background: var(--bg-card-hover);
        }

        .modal-product-img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: 1rem;
        }

        .modal-product-emoji {
            width: 100%;
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 5rem;
            background: var(--bg-card);
            border-radius: 16px;
            margin-bottom: 1rem;
        }

        .modal-product-name {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.3rem;
        }

        .modal-product-price {
            font-size: 1rem;
            color: var(--text-secondary);
        }

        .modal-product-stock {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }

        .qty-selector {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1rem;
        }

        .qty-selector label {
            margin-bottom: 0.8rem;
        }

        .qty-row {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .qty-minus, .qty-plus {
            background: var(--bg-card-hover);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            font-size: 1.4rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .qty-minus:hover, .qty-plus:hover {
            background: var(--green-500);
            color: white;
            border-color: var(--green-500);
        }

        .qty-minus:disabled, .qty-plus:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .qty-input {
            flex: 1;
            text-align: center;
            font-size: 1.4rem;
            font-weight: 700;
            padding: 0.6rem;
            border-radius: 10px;
            margin: 0;
        }

        .modal-subtotal {
            background: var(--bg-card);
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .subtotal-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--green-500);
        }

        .modal-add-btn {
            width: 100%;
            padding: 1rem;
            background: var(--gradient-accent);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .modal-add-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-glow);
        }
    </style>
</head>
<body>

<?php include 'nav.php'; ?>

<!-- Quantity Modal -->
<div class="modal-overlay" id="cartModal" onclick="closeModalOutside(event)">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div id="modalImageWrap"></div>
        <div class="modal-product-name" id="modalName"></div>
        <div class="modal-product-price" id="modalPrice"></div>
        <div class="modal-product-stock" id="modalStock"></div>

        <form method="POST" id="addToCartForm">
            <input type="hidden" name="add_to_cart" value="1">
            <input type="hidden" name="product_id" id="modalProductId">
            <input type="hidden" name="max_quantity" id="modalMaxQty">
            <input type="hidden" name="quantity" id="modalHiddenQty" value="1">

            <div class="qty-selector">
                <label>Select Quantity (kg):</label>
                <div class="qty-row">
                    <button type="button" class="qty-minus" id="qtyMinus" onclick="changeQty(-1)">−</button>
                    <input type="number" class="qty-input" id="qtyDisplay" value="1" min="1" onchange="manualQtyChange(this)">
                    <button type="button" class="qty-plus" id="qtyPlus" onclick="changeQty(1)">+</button>
                </div>
            </div>

            <div class="modal-subtotal">
                <span>Subtotal:</span>
                <span class="subtotal-price" id="modalSubtotal">LKR 0.00</span>
            </div>

            <button type="submit" class="modal-add-btn">🛒 Add to Cart</button>
        </form>
    </div>
</div>

<div class="container">
    <h1 class="page-title">Fresh From The Farm</h1>
    <p class="page-subtitle">Browse fresh organic vegetables directly from local farmers</p>

    <?php if($added): ?>
        <div class="alert success" id="cartAlert">
            Product added to cart! <a href="cart.php">View Cart →</a>
        </div>
    <?php endif; ?>

    <input type="text" class="search-bar" id="searchInput" placeholder="🔍 Search vegetables..." onkeyup="searchProducts()">
    <span id="resultCount" class="page-subtitle"><?= count($products) ?> products found</span>

    <?php if(count($products) > 0): ?>
        <div class="card-grid" id="productGrid">
            <?php foreach($products as $product): ?>
                <div class="product-card" data-name="<?= strtolower(htmlspecialchars($product['name'])) ?>">
                    <?php if(!empty($product['image']) && file_exists('uploads/' . $product['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
                    <?php else: ?>
                        <div class="product-emoji">🥬</div>
                    <?php endif; ?>

                    <div class="product-card-body">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="farmer-name">by <?= htmlspecialchars($product['farmer_name']) ?></p>
                        <div class="price">LKR <?= number_format($product['price'], 2) ?>/kg</div>
                        <p class="page-subtitle"><?= htmlspecialchars(substr($product['description'], 0, 80)) ?><?= strlen($product['description']) > 80 ? '...' : '' ?></p>
                        <span class="stock-badge"><?= $product['quantity'] ?> kg available</span>
                    </div>

                    <div style="margin-top:1rem;">
                        <?php if(isLoggedIn() && !isFarmer()): ?>
                            <button class="btn btn-small" style="width:100%;" onclick="openCartModal(<?= $product['id'] ?>, '<?= addslashes(htmlspecialchars($product['name'])) ?>', <?= $product['price'] ?>, <?= $product['quantity'] ?>, '<?= !empty($product['image']) ? 'uploads/' . htmlspecialchars($product['image']) : '' ?>')">
                                Add to Cart
                            </button>
                        <?php elseif(!isLoggedIn()): ?>
                            <a href="login.php" class="btn btn-small" style="width:100%; text-align:center;">Login to Buy</a>
                        <?php else: ?>
                            <span class="page-subtitle">(Farmer account)</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="noResults" class="empty-state" style="display:none;">
            <span>🔍</span>
            <h3>No products found</h3>
            <p>Try searching with a different keyword</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span></span>
            <h3>No products available yet</h3>
            <p>Check back soon for fresh produce!</p>
        </div>
    <?php endif; ?>
</div>

<script src="script.js"></script>
<script>
let currentPrice = 0;
let currentMaxQty = 0;
let currentQty = 1;

function openCartModal(id, name, price, maxQty, imagePath) {
    currentPrice = parseFloat(price);
    currentMaxQty = parseInt(maxQty);
    currentQty = 1;

    document.getElementById('modalProductId').value = id;
    document.getElementById('modalMaxQty').value = maxQty;
    document.getElementById('modalHiddenQty').value = 1;
    document.getElementById('modalName').textContent = name;
    document.getElementById('modalPrice').textContent = 'LKR ' + price.toFixed(2) + ' per kg';
    document.getElementById('modalStock').textContent = maxQty + ' kg available';

    const imageWrap = document.getElementById('modalImageWrap');
    if(imagePath && imagePath !== '') {
        imageWrap.innerHTML = '<img src="' + imagePath + '" class="modal-product-img" alt="' + name + '">';
    } else {
        imageWrap.innerHTML = '<div class="modal-product-emoji">🥬</div>';
    }

    document.getElementById('qtyDisplay').value = 1;
    updateSubtotal();
    updateButtons();
    document.getElementById('cartModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('cartModal').classList.remove('active');
    document.body.style.overflow = 'auto';
}

function closeModalOutside(event) {
    if(event.target === document.getElementById('cartModal')) {
        closeModal();
    }
}

document.addEventListener('keydown', function(e) {
    if(e.key === 'Escape') closeModal();
});

function changeQty(amount) {
    currentQty += amount;
    if(currentQty < 1) currentQty = 1;
    if(currentQty > currentMaxQty) currentQty = currentMaxQty;

    document.getElementById('qtyDisplay').value = currentQty;
    document.getElementById('modalHiddenQty').value = currentQty;
    updateSubtotal();
    updateButtons();
}

function manualQtyChange(input) {
    let val = parseInt(input.value);
    if(isNaN(val) || val < 1) val = 1;
    if(val > currentMaxQty) val = currentMaxQty;

    currentQty = val;
    input.value = val;
    document.getElementById('modalHiddenQty').value = val;
    updateSubtotal();
    updateButtons();
}

function updateSubtotal() {
    const subtotal = currentPrice * currentQty;
    document.getElementById('modalSubtotal').textContent = 'LKR ' + subtotal.toFixed(2);
}

function updateButtons() {
    document.getElementById('qtyMinus').disabled = (currentQty <= 1);
    document.getElementById('qtyPlus').disabled = (currentQty >= currentMaxQty);
}

function searchProducts() {
    const term = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.product-card');
    const noResults = document.getElementById('noResults');
    let visible = 0;

    cards.forEach(function(card) {
        const name = card.getAttribute('data-name') || '';
        if(name.includes(term)) {
            card.style.display = 'flex';
            visible++;
        } else {
            card.style.display = 'none';
        }
    });

    document.getElementById('resultCount').textContent = visible + ' product' + (visible !== 1 ? 's' : '') + ' found';
    noResults.style.display = (visible === 0) ? 'block' : 'none';
}

window.onload = function() {
    const alert = document.getElementById('cartAlert');
    if(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.style.display = 'none'; }, 500);
        }, 3000);
    }
};
</script>
<script src="theme.js"></script>
</body>
</html>