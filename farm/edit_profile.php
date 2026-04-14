<?php
require 'db.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if($action == 'update_info') {
        $name  = trim($_POST['name']);
        $email = trim($_POST['email']);

        if(empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif(strlen($name) < 2) {
            $error = 'Name must be at least 2 characters.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);

            if($stmt->rowCount() > 0) {
                $error = 'This email is already used by another account.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $_SESSION['user_id']]);
                $_SESSION['user_name'] = $name;
                $success = 'Profile updated successfully!';

                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }

    if($action == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if(empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required.';
        } elseif(!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif(strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['user_id']]);
            $success = 'Password changed successfully!';
        }
    }

    if($action == 'delete_account') {
        $confirm_email = trim($_POST['confirm_email']);

        if($confirm_email !== $user['email']) {
            $error = 'Email does not match. Account not deleted.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            session_unset();
            session_destroy();
            redirect('index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html data-theme="dark">
<head>
    <title>Edit Profile - Farm To People</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="container">
    <div class="edit-container">

        <h1 class="page-title">Edit Profile</h1>
        <p class="page-subtitle">Update your account information</p>

        <?php if($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="edit-section">
            <h3><span class="section-icon">👤</span> Personal Information</h3>
            <form method="POST" onsubmit="return validateProfileInfo()">
                <input type="hidden" name="action" value="update_info">

                <label>Full Name</label>
                <input type="text" name="name" id="edit_name" value="<?= htmlspecialchars($user['name']) ?>" required>

                <label>Email Address</label>
                <input type="email" name="email" id="edit_email" value="<?= htmlspecialchars($user['email']) ?>" required>

                <label>Account Type</label>
                <input type="text" value="<?= ucfirst($user['role']) ?>" disabled>

                <button type="submit" class="btn btn-save">Save Changes</button>
            </form>
        </div>

        <div class="edit-section">
            <h3><span class="section-icon"></span> Change Password</h3>
            <form method="POST" onsubmit="return validatePasswordChange()">
                <input type="hidden" name="action" value="change_password">

                <label>Current Password</label>
                <input type="password" name="current_password" id="current_password" placeholder="Enter current password" required>

                <label>New Password</label>
                <input type="password" name="new_password" id="new_password" placeholder="Minimum 6 characters" required>

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_new_password" placeholder="Re-enter new password" required>

                <button type="submit" class="btn btn-save">Update Password</button>
            </form>
        </div>

        <div class="edit-section">
            <h3><span class="section-icon"></span> Danger Zone</h3>
            <div class="warning-text">
                <strong>Warning:</strong> Deleting your account is permanent. 
                All your data, products, and order history will be permanently removed.
                This action cannot be undone.
            </div>
            <form method="POST" onsubmit="return confirmDelete()">
                <input type="hidden" name="action" value="delete_account">

                <label>Type your email to confirm: <strong><?= htmlspecialchars($user['email']) ?></strong></label>
                <input type="email" name="confirm_email" id="confirm_delete_email" placeholder="Type your email to confirm deletion" required>

                <button type="submit" class="btn btn-danger">🗑️ Delete My Account Permanently</button>
            </form>
        </div>

        <p class="text-center">
            <a href="profile.php">← Back to Profile</a>
        </p>

    </div>
</div>

<script src="script.js"></script>
<script>
function validateProfileInfo() {
    const name  = document.getElementById('edit_name').value.trim();
    const email = document.getElementById('edit_email').value.trim();

    if(name.length < 2) {
        alert('Name must be at least 2 characters.');
        return false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if(!emailRegex.test(email)) {
        alert('Please enter a valid email address.');
        return false;
    }

    return true;
}

function validatePasswordChange() {
    const current = document.getElementById('current_password').value;
    const newPass = document.getElementById('new_password').value;
    const confirm = document.getElementById('confirm_new_password').value;

    if(!current || !newPass || !confirm) {
        alert('Please fill in all password fields.');
        return false;
    }

    if(newPass.length < 6) {
        alert('New password must be at least 6 characters.');
        return false;
    }

    if(newPass !== confirm) {
        alert('New passwords do not match.');
        return false;
    }

    return true;
}

function confirmDelete() {
    const email = document.getElementById('confirm_delete_email').value.trim();

    if(!email) {
        alert('Please type your email to confirm.');
        return false;
    }

    return confirm(
        'ARE YOU ABSOLUTELY SURE?\n\n' +
        'This will permanently delete:\n' +
        '• Your account\n' +
        '• All your products\n' +
        '• All your order history\n\n' +
        'This CANNOT be undone!'
    );
}
</script>
<script src="theme.js"></script>
</body>
</html>