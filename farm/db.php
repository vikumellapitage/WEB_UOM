<?php
session_start();

$host = 'localhost';
$dbname = 'farm_marketplace';
$username = 'root';
$password = '1234';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isFarmer() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'farmer';
}

function redirect($url) {
    header("Location: $url");
    exit();
}
?>




