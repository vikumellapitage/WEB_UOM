<?php
require 'db.php';

if(!isLoggedIn() || !isFarmer()) {
    redirect('login.php');
}

$error   = '';
$success = '';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND farmer_id = ?");
$stmt->execute([$product_id, $_SESSION['user_id']]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$product) {
    redirect('dashboard_farmer.php');
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name        = trim($_POST['name']);
    $price       = (float)$_POST['price'];
    $quantity    = (int)$_POST['quantity'];
    $description = trim($_POST['description']);

    if(empty($name) || $price <= 0 || $quantity <= 0) {
        $error = 'Please fill all fields with valid values.';
    } else {
        $image_name = $product['image'];

        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $file          = $_FILES['image'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            $max_size      = 2 * 1024 * 1024;

            if(!in_array($file['type'], $allowed_types)) {
                $error = 'Only JPG, PNG, or WEBP images are allowed.';
            } elseif($file['size'] > $max_size) {
                $error = 'Image must be less than 2MB.';
            } else {
                $ext        = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_image  = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $upload_dir = 'uploads/';

                if(!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if(move_uploaded_file($file['tmp_name'], $upload_dir . $new_image)) {
                    if(!empty($product['image']) && file_exists($upload_dir . $product['image'])) {
                        unlink($upload_dir . $product['image']);
                    }
                    $image_name = $new_image;
                } else {
                    $error = 'Failed to upload image. Please try again.';
                }
            }
        }

        if(isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if(!empty($product['image']) && file_exists('uploads/' . $product['image'])) {
                unlink('uploads/' . $product['image']);
            }
            $image_name = null;
        }

        if(empty($error)) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, price = ?, quantity = ?, description = ?, image = ? 
                WHERE id = ? AND farmer_id = ?
            ");
            $stmt->execute([
                $name,
                $price,
                $quantity,
                $description,
                $image_name,
                $product_id,
                $_SESSION['user_id']
            ]);

            $success = 'Product updated successfully!';

            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND farmer_id = ?");
            $stmt->execute([$product_id, $_SESSION['user_id']]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Edit Product - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <div class="edit-container">
        <form method="POST" enctype="multipart/form-data" id="productForm" onsubmit="return validateProduct()">

            <h2>Edit Product</h2>
            <p class="page-subtitle">Update your product information and image</p>

            <?php if($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <span class="img-section-title">📷 Current Product Image</span>

            <div class="current-image-box">
                <?php if(!empty($product['image']) && file_exists('uploads/' . $product['image'])): ?>
                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" id="currentImage">
                    <p>Current image for <strong><?= htmlspecialchars($product['name']) ?></strong></p>

                    <div class="remove-image-row">
                        <input type="checkbox" name="remove_image" id="remove_image" value="1" onchange="toggleRemoveImage(this)">
                        <label for="remove_image">Remove current image (product will show emoji instead)</label>
                    </div>
                <?php else: ?>
                    <div class="no-image">🖼️</div>
                    <p>No image uploaded yet. Add one below!</p>
                <?php endif; ?>
            </div>

            <span class="img-section-title"><?= !empty($product['image']) ? '🔄 Replace Image' : '📤 Upload Image' ?></span>
            <span class="img-section-sub">JPG or PNG only • Max 2MB</span>

            <div class="file-input-wrap">
                <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewImage(event)">
            </div>

            <div class="image-preview-wrap" id="previewWrap">
                <span class="image-preview-label">Preview of new image:</span>
                <img id="imagePreview" src="#" alt="Preview">
            </div>

            <hr style="border:none; border-top:1px solid var(--border-color); margin:1.5rem 0;">

            <label>Product Name</label>
            <input type="text" name="name" id="prod_name" value="<?= htmlspecialchars($product['name']) ?>" placeholder="e.g. Fresh Tomatoes" required>

            <label>Price per kg (LKR )</label>
            <input type="number" name="price" id="prod_price" step="0.01" min="1" value="<?= $product['price'] ?>" required>

            <label>Available Quantity (kg)</label>
            <input type="number" name="quantity" id="prod_qty" min="1" value="<?= $product['quantity'] ?>" required>

            <label>Description</label>
            <textarea name="description" id="prod_desc" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>

            <button type="submit" class="btn btn-save">Update Product</button>

            <p class="text-center">
                <a href="dashboard_farmer.php">← Cancel and go back</a>
            </p>
        </form>
    </div>
</div>

<script src="script.js"></script>
<script>
function previewImage(event) {
    const file    = event.target.files[0];
    const preview = document.getElementById('imagePreview');
    const wrap    = document.getElementById('previewWrap');

    if(file) {
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if(!validTypes.includes(file.type)) {
            alert('Please select a JPG, PNG, or WEBP image.');
            event.target.value = '';
            wrap.style.display = 'none';
            return;
        }

        if(file.size > 2 * 1024 * 1024) {
            alert('Image must be less than 2MB.');
            event.target.value = '';
            wrap.style.display = 'none';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src      = e.target.result;
            wrap.style.display = 'block';
        }
        reader.readAsDataURL(file);

        const removeCheckbox = document.getElementById('remove_image');
        if(removeCheckbox) {
            removeCheckbox.checked = false;
            toggleRemoveImage(removeCheckbox);
        }
    } else {
        wrap.style.display = 'none';
    }
}

function toggleRemoveImage(checkbox) {
    const currentImg = document.getElementById('currentImage');
    const fileInput  = document.getElementById('imageInput');
    const previewWrap = document.getElementById('previewWrap');

    if(checkbox.checked) {
        if(currentImg) {
            currentImg.style.opacity  = '0.3';
            currentImg.style.filter   = 'grayscale(100%)';
        }
        fileInput.disabled    = true;
        fileInput.value       = '';
        previewWrap.style.display = 'none';
    } else {
        if(currentImg) {
            currentImg.style.opacity = '1';
            currentImg.style.filter  = 'none';
        }
        fileInput.disabled = false;
    }
}
</script>
<script src="theme.js"></script>
</body>
</html>