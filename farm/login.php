<?php
require 'db.php';

if(isLoggedIn()) {
    if(isFarmer()) redirect('dashboard_farmer.php');
    else redirect('dashboard_buyer.php');
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if(empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            if($user['role'] == 'buyer' && !isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            if($user['role'] == 'farmer') {
                redirect('dashboard_farmer.php');
            } else {
                redirect('dashboard_buyer.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Login - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <form method="POST" id="loginForm" onsubmit="return validateLogin()">
        <h2>Welcome Back </h2>

        <?php if($error): ?>
            <div class="alert error"><?= $error ?></div>
        <?php endif; ?>

        <label>Email Address</label>
        <input type="email" name="email" id="email" placeholder="Enter your email" required>

        <label>Password</label>
        <input type="password" name="password" id="password" placeholder="Enter your password" required>

        <button type="submit" class="btn btn-save">Login</button>

        <p class="text-center">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </form>
</div>

<script src="script.js"></script>
</body>
</html>