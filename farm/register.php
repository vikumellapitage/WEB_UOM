<?php
require 'db.php';

if(isLoggedIn()) {
    if(isFarmer()) redirect('dashboard_farmer.php');
    else redirect('dashboard_buyer.php');
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];

    if(empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = 'All fields are required.';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } elseif(strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if($stmt->rowCount() > 0) {
            $error = 'Email already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed, $role]);
            $success = 'Registration successful! You can now login.';
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Register - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <form method="POST" id="registerForm" onsubmit="return validateRegister()">
        <h2>Create Account</h2>

        <?php if($error): ?>
            <div class="alert error"><?= $error ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert success"><?= $success ?></div>
        <?php endif; ?>

        <label>Full Name</label>
        <input type="text" name="name" id="name" placeholder="Enter your full name" required>

        <label>Email Address</label>
        <input type="email" name="email" id="email" placeholder="Enter your email" required>

        <label>Password</label>
        <input type="password" name="password" id="password" placeholder="Minimum 6 characters" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required>

        <label>I am a:</label>
        <select name="role" id="role" required>
            <option value="">-- Select Role --</option>
            <option value="farmer">Farmer</option>
            <option value="buyer">Buyer</option>
        </select>

        <button type="submit" class="btn btn-save">Register</button>

        <p class="text-center">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </form>
</div>

<script src="script.js"></script>
</body>
</html>