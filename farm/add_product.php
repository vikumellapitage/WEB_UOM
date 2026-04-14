<?php
require 'db.php';

if(!isLoggedIn() || !isFarmer()) {
    redirect('login.php');
}

$error   = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name        = trim($_POST['name']);
    $price       = (float)$_POST['price'];
    $quantity    = (int)$_POST['quantity'];
    $description = trim($_POST['description']);

    $image_name = null;

    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $file          = $_FILES['image'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $max_size      = 2 * 1024 * 1024;

        if(!in_array($file['type'], $allowed_types)) {
            $error = 'Only JPG, PNG, or WEBP images are allowed.';
        } elseif($file['size'] > $max_size) {
            $error = 'Image size must be less than 2MB.';
        } else {
            $upload_dir = __DIR__ . '/uploads/';
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $ext        = pathinfo($file['name'], PATHINFO_EXTENSION);
            $image_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $full_path  = $upload_dir . $image_name;

            if(!move_uploaded_file($file['tmp_name'], $full_path)) {
                $error      = 'Failed to upload image. Please try again.';
                $image_name = null;
            }
        }
    }

    if(empty($error)) {
        if(empty($name) || $price <= 0 || $quantity <= 0) {
            $error = 'Please fill all fields with valid values.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO products 
                (farmer_id, name, price, quantity, description, image) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $name,
                $price,
                $quantity,
                $description,
                $image_name
            ]);
            $success = 'Product added successfully!';
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Add Product - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <form method="POST" enctype="multipart/form-data" id="productForm" onsubmit="return validateProduct()">

        <h2>Add New Product</h2>
        <p class="page-subtitle">Fill in your product details below</p>

        <?php if($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert success">
                <?= htmlspecialchars($success) ?>
                <a href="dashboard_farmer.php">View Dashboard →</a>
            </div>
        <?php endif; ?>

        <label>Vegetable / Product Name</label>
        <input type="text" name="name" id="prod_name" placeholder="e.g. Fresh Tomatoes" required>

        <label>Price per kg (LKR  )</label>
        <input type="number" name="price" id="prod_price" step="0.01" min="1" placeholder="e.g. 40.00" required>

        <label>Available Quantity (kg)</label>
        <input type="number" name="quantity" id="prod_qty" min="1" placeholder="e.g. 100" required>

        <label>Description</label>
        <textarea name="description" id="prod_desc" rows="3" placeholder="Describe your product freshness, origin, etc..."></textarea>

        <label>📷 Product Image <small>(JPG or PNG • Max 2MB)</small></label>

        <div class="current-image-box" onclick="document.getElementById('imageInput').click()">
            <div class="no-image">📤</div>
            <p>Click here to select an image</p>
            <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewNewImage(event)" style="display:none;">
        </div>

        <div class="image-preview-wrap" id="previewBox">
            <span class="image-preview-label">Image Preview:</span>
            <img id="imagePreview" src="#" alt="Preview">
            <button type="button" class="btn btn-small btn-danger" onclick="removePreview()">Remove Selected Image</button>
        </div>

        <button type="submit" class="btn btn-save">Add Product</button>

        <p class="text-center">
            <a href="dashboard_farmer.php">← Back to Dashboard</a>
        </p>
    </form>
</div>

<script src="script.js"></script>
<script>
function previewNewImage(event) {
    const file    = event.target.files[0];
    const preview = document.getElementById('imagePreview');
    const box     = document.getElementById('previewBox');

    if(file) {
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if(!validTypes.includes(file.type)) {
            alert('Only JPG, PNG, or WEBP images are allowed.');
            event.target.value = '';
            box.style.display = 'none';
            return;
        }

        if(file.size > 2 * 1024 * 1024) {
            alert('Image must be less than 2MB.');
            event.target.value = '';
            box.style.display = 'none';
            return;
        }

        const reader  = new FileReader();
        reader.onload = function(e) {
            preview.src       = e.target.result;
            box.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

function removePreview() {
    document.getElementById('imageInput').value = '';
    document.getElementById('imagePreview').src = '#';
    document.getElementById('previewBox').style.display = 'none';
}
</script>

<script src="theme.js"></script>

</body>
</html>